<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_guardvid\local;

/**
 * How much each student watched: kept here for completion and grades, and
 * taken from GuardVid by the webhook and by the scheduled task.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** @var int How long after a pass ends its last figures can still arrive. */
    const LATE = 15 * MINSECS;

    /** @var int The most videos GuardVid reports in one answer. */
    const VIDEOS_PER_CALL = 200;

    /**
     * A student got a pass: from now on GuardVid is asked what they watched.
     * Teachers and managers who look at the video are not followed.
     *
     * @param \stdClass $guardvid
     * @param \context_module $context
     * @param int $userid
     * @param int $passends
     */
    public static function expect(\stdClass $guardvid, \context_module $context, int $userid, int $passends): void {
        global $DB;
        if (!is_enrolled($context, $userid, 'moodle/course:isincompletionreports', true)) {
            return;
        }
        $until = $passends + self::LATE;
        $where = ['guardvidid' => $guardvid->id, 'userid' => $userid];
        if (!$DB->record_exists('guardvid_progress', $where)) {
            try {
                $now = time();
                $DB->insert_record('guardvid_progress', $where + [
                    'syncuntil' => $until,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                return;
            } catch (\dml_write_exception $e) {
                // Two tabs at the same moment: the other one made it.
                if (!$DB->record_exists('guardvid_progress', $where)) {
                    throw $e;
                }
            }
        }
        // An older pass can last longer than this one.
        $DB->set_field_select(
            'guardvid_progress',
            'syncuntil',
            $until,
            'guardvidid = :guardvidid AND userid = :userid AND syncuntil < :until',
            $where + ['until' => $until]
        );
    }

    /**
     * Keeps new figures of a student, then updates completion and the grade.
     * The percent never goes down, so what a student earned stays when the
     * teacher replaces the video.
     *
     * @param \stdClass $row A record of guardvid_progress.
     * @param int $percent
     * @param int $watchedseconds
     * @param int $lastwatched When the student watched last.
     */
    private static function save(\stdClass $row, int $percent, int $watchedseconds, int $lastwatched): void {
        global $DB;
        $guardvid = $DB->get_record('guardvid', ['id' => $row->guardvidid]);
        // Figures of last year's course do not count in this year's.
        if (!$guardvid || $lastwatched < $guardvid->timereset) {
            return;
        }
        $percent = max((int) $row->percent, min(100, max(0, $percent)));
        $more = $percent > $row->percent;
        $DB->update_record('guardvid_progress', [
            'id' => $row->id,
            'percent' => $percent,
            'watchedseconds' => max((int) $row->watchedseconds, $watchedseconds),
            'timelastwatched' => max((int) $row->timelastwatched, $lastwatched),
            'timemodified' => time(),
        ]);
        if ($more) {
            self::publish($guardvid, $row->userid, $percent);
        }
    }

    /**
     * Updates the grade and the completion of a student.
     *
     * @param \stdClass $guardvid
     * @param int $userid
     * @param int $percent
     */
    private static function publish(\stdClass $guardvid, int $userid, int $percent): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/guardvid/lib.php');
        require_once($CFG->libdir . '/completionlib.php');

        $cm = get_coursemodule_from_instance('guardvid', $guardvid->id, $guardvid->course);
        if (!$cm || $cm->deletioninprogress) {
            return;
        }
        guardvid_update_grades($guardvid, $userid);
        if ($guardvid->completionpercent && $percent >= $guardvid->completionpercent) {
            $completion = new \completion_info(get_course($guardvid->course));
            if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
                $completion->update_state($cm, COMPLETION_COMPLETE, $userid);
            }
        }
    }

    /**
     * GuardVid says that a student finished a video. Only activities the
     * student opened are touched. Handling the same event twice changes nothing.
     *
     * @param array $data The data of a lesson.completed event.
     */
    public static function lesson_completed(array $data): void {
        global $DB;
        $userid = viewer::user_id($data['student']['viewerId'] ?? null);
        $videoid = $data['video']['id'] ?? null;
        if (!$userid || !is_string($videoid)) {
            return;
        }
        $rows = $DB->get_records_sql(
            'SELECT p.*
               FROM {guardvid_progress} p
               JOIN {guardvid} g ON g.id = p.guardvidid
              WHERE g.videoid = :videoid AND p.userid = :userid',
            ['videoid' => $videoid, 'userid' => $userid]
        );
        foreach ($rows as $row) {
            self::save($row, (int) ($data['percent'] ?? 0), 0, self::time($data['completedAt'] ?? null));
        }
    }

    /**
     * Asks GuardVid about the students who have, or just had, a pass. The ones
     * not asked about for the longest time come first.
     *
     * @param int $seconds Starts no new question after this long.
     * @return int How many students were asked about.
     */
    public static function sync(int $seconds = 4 * MINSECS): int {
        global $DB;
        $api = api::instance();
        if (!$api->has_key()) {
            return 0;
        }
        $rows = $DB->get_records_sql(
            'SELECT p.*, g.videoid
               FROM {guardvid_progress} p
               JOIN {guardvid} g ON g.id = p.guardvidid
              WHERE p.percent < 100 AND p.timechecked < p.syncuntil
           ORDER BY p.timechecked, p.id',
            [],
            0,
            20000
        );
        $students = [];
        foreach ($rows as $row) {
            $students[$row->userid][] = $row;
        }

        $end = time() + $seconds;
        $asked = 0;
        foreach ($students as $userid => $all) {
            foreach (array_chunk($all, self::VIDEOS_PER_CALL) as $some) {
                if (time() >= $end) {
                    return $asked;
                }
                self::sync_student($api, $userid, $some);
                if (!PHPUNIT_TEST) {
                    // GuardVid refuses more than 10 requests in a second. The rest is for students who open a video.
                    usleep(150000);
                }
            }
            $asked++;
        }
        return $asked;
    }

    /**
     * Asks GuardVid about one student.
     *
     * @param api $api
     * @param int $userid
     * @param \stdClass[] $rows Records of guardvid_progress, with the videoid.
     */
    private static function sync_student(api $api, int $userid, array $rows): void {
        global $DB;
        $now = time();
        $figures = [];
        try {
            $answer = $api->student_progress(viewer::id($userid), array_values(array_unique(array_column($rows, 'videoid'))));
            $figures = array_column($answer['videos'] ?? [], null, 'id');
        } catch (api_exception $e) {
            if ($e->stops_everything()) {
                throw $e;
            }
            mtrace("User $userid: " . $e->getMessage());
        }
        foreach ($rows as $row) {
            $video = $figures[$row->videoid] ?? null;
            if ($video && !empty($video['lastWatchedAt'])) {
                self::save($row, (int) $video['percent'], (int) $video['watchedSeconds'], self::time($video['lastWatchedAt']));
            }
            $DB->set_field('guardvid_progress', 'timechecked', $now, ['id' => $row->id]);
        }
    }

    /**
     * Reads a time of GuardVid.
     *
     * @param mixed $text Like 2026-12-20T10:00:00.000Z
     * @return int
     */
    public static function time($text): int {
        return is_string($text) ? (int) strtotime($text) : 0;
    }
}
