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

/**
 * Restore of an activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/guardvid/backup/moodle2/restore_guardvid_stepslib.php');

/**
 * Restore of an activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_guardvid_activity_task extends restore_activity_task {
    /**
     * There are no settings.
     */
    protected function define_my_settings() {
    }

    /**
     * One step, that reads guardvid.xml.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_guardvid_activity_structure_step('guardvid_structure', 'guardvid.xml'));
    }

    /**
     * Texts that can have links in them.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('guardvid', ['intro'], 'guardvid')];
    }

    /**
     * Turns the codes back into links.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('GUARDVIDVIEWBYID', '/mod/guardvid/view.php?id=$1', 'course_module'),
            new restore_decode_rule('GUARDVIDINDEX', '/mod/guardvid/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Old kinds of log entries. This module never had any.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [];
    }
}
