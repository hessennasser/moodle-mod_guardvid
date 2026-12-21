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

use mod_guardvid\local\progress;

/**
 * Makes activities for tests.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_guardvid_generator extends testing_module_generator {
    /**
     * Makes an activity.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        return parent::create_instance((object) ((array) $record + [
            'videoid' => '123e4567-e89b-12d3-a456-426614174000',
            'videotitle' => 'Lesson 1',
            'passlength' => 4 * HOURSECS,
            'completionpercent' => 0,
            'grade' => 0,
        ]), $options);
    }

    /**
     * Makes a student who opened the video, and maybe watched some of it.
     *
     * @param stdClass $guardvid
     * @param int $userid
     * @param int $percent
     */
    public function create_progress(stdClass $guardvid, int $userid, int $percent = 0): void {
        global $DB;
        progress::expect($guardvid, context_module::instance($guardvid->cmid), $userid, time() + HOURSECS);
        if ($percent) {
            $DB->set_field('guardvid_progress', 'percent', $percent, ['guardvidid' => $guardvid->id, 'userid' => $userid]);
            $DB->set_field('guardvid_progress', 'timelastwatched', time(), ['guardvidid' => $guardvid->id, 'userid' => $userid]);
        }
    }
}
