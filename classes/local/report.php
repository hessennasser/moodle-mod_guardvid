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
 * Who watched, and how much.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report {
    /** @var int The most pages of 100 students read from GuardVid for one report. */
    const MAX_PAGES = 20;

    /** @var string|null Why the newest figures are missing, for staff. */
    public $problem = null;

    /** @var \stdClass[] The students of the course, by name, with displayname, percent, watchedseconds and timelastwatched. */
    public $students;

    /**
     * Makes the report. Students of the course only: the same video can have
     * students of other courses and other sites, and they are left out.
     *
     * @param \stdClass $guardvid
     * @param \context_module $context
     * @param int $groupid 0 for all.
     */
    public function __construct(\stdClass $guardvid, \context_module $context, int $groupid = 0) {
        global $DB;
        $names = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $this->students = get_enrolled_users(
            $context,
            'moodle/course:isincompletionreports',
            $groupid,
            "u.id, $names",
            null,
            0,
            0,
            true
        );
        $fields = 'userid, percent, watchedseconds, timelastwatched';
        $saved = $DB->get_records('guardvid_progress', ['guardvidid' => $guardvid->id], '', $fields);
        foreach ($this->students as $student) {
            $row = $saved[$student->id] ?? null;
            $student->percent = (int) ($row->percent ?? 0);
            $student->watchedseconds = (int) ($row->watchedseconds ?? 0);
            $student->timelastwatched = (int) ($row->timelastwatched ?? 0);
            $student->displayname = fullname($student);
        }
        \core_collator::asort_objects_by_property($this->students, 'displayname');
        try {
            $this->add_newest($guardvid);
        } catch (api_exception $e) {
            $this->problem = $e->getMessage();
        }
    }

    /**
     * Adds what GuardVid knows now. Completion and grades wait for the
     * scheduled task.
     *
     * @param \stdClass $guardvid
     */
    private function add_newest(\stdClass $guardvid): void {
        $read = 0;
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $answer = api::instance()->video_students($guardvid->videoid, $page);
            foreach ($answer['data'] ?? [] as $item) {
                $read++;
                $student = $this->students[viewer::user_id($item['student']['viewerId'] ?? null)] ?? null;
                $last = progress::time($item['lastWatchedAt'] ?? null);
                if ($student && $last >= $guardvid->timereset) {
                    $student->percent = max($student->percent, (int) ($item['percent'] ?? 0));
                    $student->watchedseconds = max($student->watchedseconds, (int) ($item['watchedSeconds'] ?? 0));
                    $student->timelastwatched = max($student->timelastwatched, $last);
                }
            }
            if (empty($answer['data']) || $read >= ($answer['total'] ?? 0)) {
                return;
            }
        }
    }
}
