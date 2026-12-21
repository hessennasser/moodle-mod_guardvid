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
 * What is read from a backup.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * What is read from a backup.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_guardvid_activity_structure_step extends restore_activity_structure_step {
    /**
     * The elements of guardvid.xml.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [new restore_path_element('guardvid', '/activity/guardvid')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('guardvid_progress', '/activity/guardvid/progresses/progress');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Saves the activity.
     *
     * @param array $data
     */
    protected function process_guardvid($data) {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $this->apply_activity_instance($DB->insert_record('guardvid', $data));
    }

    /**
     * Saves what one student watched.
     *
     * @param array $data
     */
    protected function process_guardvid_progress($data) {
        global $DB;
        $data = (object) $data;
        $data->guardvidid = $this->get_new_parentid('guardvid');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if ($data->userid) {
            $DB->insert_record('guardvid_progress', $data);
        }
    }

    /**
     * Adds the files of the description.
     */
    protected function after_execute() {
        $this->add_related_files('mod_guardvid', 'intro', null);
    }
}
