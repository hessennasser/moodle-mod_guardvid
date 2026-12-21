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
 * All GuardVid videos of a course.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_course_login($course);

$name = get_string('modulenameplural', 'mod_guardvid');
$PAGE->set_url('/mod/guardvid/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title($course->shortname . ': ' . $name);
$PAGE->set_heading(format_string($course->fullname));
\mod_guardvid\event\course_module_instance_list_viewed::create(['context' => context_course::instance($id)])->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading($name);
$table = new html_table();
$table->head = [get_string('section'), get_string('name')];
foreach (get_fast_modinfo($course)->get_instances_of('guardvid') as $cm) {
    if ($cm->uservisible) {
        $link = html_writer::link($cm->url, $cm->get_formatted_name(), $cm->visible ? [] : ['class' => 'dimmed']);
        $table->data[] = [get_section_name($course, $cm->sectionnum), $link];
    }
}
if ($table->data) {
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('thereareno', 'moodle', $name), 'info', false);
}
echo $OUTPUT->footer();
