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

namespace mod_guardvid\event;

/**
 * Someone got a viewing pass: the player started on their page.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pass_created extends \core\event\base {
    /**
     * Sets what the event is about.
     */
    protected function init() {
        $this->data['objecttable'] = 'guardvid';
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }

    /**
     * The name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_pass_created', 'mod_guardvid');
    }

    /**
     * What happened, for the log.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' got a viewing pass for " .
            "the GuardVid video activity with course module id '$this->contextinstanceid'.";
    }

    /**
     * Where it happened.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/guardvid/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * For restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'guardvid', 'restore' => 'guardvid'];
    }
}
