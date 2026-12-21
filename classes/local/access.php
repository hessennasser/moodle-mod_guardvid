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
 * Who may watch a video.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /**
     * Why the current user may not watch, after require_login() has let them
     * into the activity. Asked when the page is shown and again for each pass.
     *
     * @param \context_module $context
     * @return string|null A string of this plugin, or null when they may watch.
     */
    public static function refusal(\context_module $context): ?string {
        global $USER;
        // A pass always names a person.
        if (!isloggedin() || isguestuser()) {
            return 'refusal_login';
        }
        // A course with guest access opens for people who are not in it.
        $course = $context->get_course_context();
        if (!is_enrolled($course, $USER, '', true) && !is_viewing($course)) {
            return 'refusal_notenrolled';
        }
        return has_capability('mod/guardvid:view', $context) ? null : 'refusal_denied';
    }
}
