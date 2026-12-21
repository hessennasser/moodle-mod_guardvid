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
 * Backup of an activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/guardvid/backup/moodle2/backup_guardvid_stepslib.php');

/**
 * Backup of an activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_guardvid_activity_task extends backup_activity_task {
    /**
     * There are no settings.
     */
    protected function define_my_settings() {
    }

    /**
     * One step, that writes guardvid.xml.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_guardvid_activity_structure_step('guardvid_structure', 'guardvid.xml'));
    }

    /**
     * Replaces links to the activity with codes that fit any site.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot . '/mod/guardvid', '/');
        $content = preg_replace('/(' . $base . '\/index\.php\?id=)([0-9]+)/', '$@GUARDVIDINDEX*$2@$', $content);
        return preg_replace('/(' . $base . '\/view\.php\?id=)([0-9]+)/', '$@GUARDVIDVIEWBYID*$2@$', $content);
    }
}
