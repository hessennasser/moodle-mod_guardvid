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
 * What is saved in a backup.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * What is saved in a backup. The video itself stays in GuardVid.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_guardvid_activity_structure_step extends backup_activity_structure_step {
    /**
     * The structure of guardvid.xml.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $guardvid = new backup_nested_element('guardvid', ['id'], [
            'name', 'intro', 'introformat', 'videoid', 'videotitle', 'passlength', 'completionpercent', 'grade',
            'timereset', 'timecreated', 'timemodified',
        ]);
        $all = new backup_nested_element('progresses');
        $progress = new backup_nested_element('progress', ['id'], [
            'userid', 'percent', 'watchedseconds', 'timelastwatched', 'timecreated', 'timemodified',
        ]);
        $guardvid->add_child($all);
        $all->add_child($progress);

        $guardvid->set_source_table('guardvid', ['id' => backup::VAR_ACTIVITYID]);
        if ($this->get_setting_value('userinfo')) {
            $progress->set_source_table('guardvid_progress', ['guardvidid' => backup::VAR_PARENTID]);
        }
        $progress->annotate_ids('user', 'userid');
        $guardvid->annotate_files('mod_guardvid', 'intro', null);
        return $this->prepare_activity_structure($guardvid);
    }
}
