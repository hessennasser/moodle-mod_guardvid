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
 * Who watched the video, and how much. For teachers.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/grouplib.php');

$id = required_param('id', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;

[$course, $cm] = get_course_and_cm_from_cmid($id, 'guardvid');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/guardvid:viewreport', $context);
$guardvid = $DB->get_record('guardvid', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/guardvid/report.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title($course->shortname . ': ' . format_string($guardvid->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($guardvid);
\mod_guardvid\event\report_viewed::create(['objectid' => $guardvid->id, 'context' => $context])->trigger();

$group = groups_get_activity_group($cm, true);
$separate = groups_get_activity_groupmode($cm) == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'mod_guardvid'), 3);
groups_print_activity_menu($cm, $url);

if ($separate && !$group) {
    echo $OUTPUT->notification(get_string('notingroup'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

$report = new \mod_guardvid\local\report($guardvid, $context, (int) $group);
if ($report->problem !== null) {
    echo $OUTPUT->notification(get_string('report_old', 'mod_guardvid', $report->problem), 'warning', false);
}
if (!$report->students) {
    echo $OUTPUT->notification(get_string('report_empty', 'mod_guardvid'), 'info', false);
    echo $OUTPUT->footer();
    die();
}

$table = new html_table();
$table->head = [
    get_string('fullname'),
    get_string('report_watched', 'mod_guardvid'),
    get_string('report_time', 'mod_guardvid'),
    get_string('report_last', 'mod_guardvid'),
];
foreach (array_slice($report->students, $page * $perpage, $perpage) as $student) {
    $profile = new moodle_url('/user/view.php', ['id' => $student->id, 'course' => $course->id]);
    $table->data[] = [
        html_writer::link($profile, s($student->displayname)),
        $student->percent . '%',
        $student->watchedseconds ? format_time($student->watchedseconds) : '-',
        $student->timelastwatched ? userdate($student->timelastwatched) : get_string('never'),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->paging_bar(count($report->students), $page, $perpage, $url);
echo html_writer::tag('p', get_string('report_note', 'mod_guardvid'), ['class' => 'text-muted']);
echo $OUTPUT->footer();
