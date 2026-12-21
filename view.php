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
 * The page with the video.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

use mod_guardvid\local\access;
use mod_guardvid\local\api;
use mod_guardvid\local\player;

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'guardvid');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
$guardvid = $DB->get_record('guardvid', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/guardvid/view.php', ['id' => $cm->id]);
$PAGE->set_title($course->shortname . ': ' . format_string($guardvid->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($guardvid);

$refusal = access::refusal($context);
if (!$refusal) {
    $event = \mod_guardvid\event\course_module_viewed::create(['objectid' => $guardvid->id, 'context' => $context]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('guardvid', $guardvid);
    $event->trigger();
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

echo $OUTPUT->header();
if ($refusal) {
    echo $OUTPUT->notification(get_string($refusal, 'mod_guardvid'), 'info', false);
} else if (!api::instance()->has_key()) {
    $staff = has_capability('mod/guardvid:addinstance', $context);
    echo $OUTPUT->notification(get_string($staff ? 'error_nokey' : 'refusal_unavailable', 'mod_guardvid'), 'warning', false);
} else {
    echo player::render($guardvid, $cm);
}
if (has_capability('mod/guardvid:viewreport', $context)) {
    $url = new moodle_url('/mod/guardvid/report.php', ['id' => $cm->id]);
    echo html_writer::div(html_writer::link($url, get_string('report', 'mod_guardvid')), 'mt-3');
}
echo $OUTPUT->footer();
