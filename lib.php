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
 * What Moodle calls in every activity module.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Which features of Moodle the module uses.
 *
 * @param string $feature A FEATURE_ constant.
 * @return mixed
 */
function guardvid_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Adds an activity.
 *
 * @param stdClass $data From the form.
 * @param mod_guardvid_mod_form|null $mform
 * @return int Its id.
 */
function guardvid_add_instance($data, $mform = null) {
    global $DB;
    $data->timecreated = $data->timemodified = time();
    $data->id = $DB->insert_record('guardvid', $data);
    guardvid_grade_item_update($data);
    guardvid_update_expected_date($data);
    return $data->id;
}

/**
 * Changes an activity.
 *
 * @param stdClass $data From the form.
 * @param mod_guardvid_mod_form|null $mform
 * @return bool
 */
function guardvid_update_instance($data, $mform = null) {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    $DB->update_record('guardvid', $data);
    $guardvid = $DB->get_record('guardvid', ['id' => $data->id], '*', MUST_EXIST);
    $guardvid->cmidnumber = $data->cmidnumber ?? '';
    // Also brings grades in line with a new maximum.
    guardvid_update_grades($guardvid);
    guardvid_update_expected_date($data);
    return true;
}

/**
 * Keeps the "expect completed on" date in the calendar.
 *
 * @param stdClass $data From the form.
 */
function guardvid_update_expected_date($data) {
    if (!empty($data->coursemodule)) {
        \core_completion\api::update_completion_date_event(
            $data->coursemodule,
            'guardvid',
            $data->id,
            $data->completionexpected ?? null
        );
    }
}

/**
 * Deletes an activity.
 *
 * @param int $id
 * @return bool
 */
function guardvid_delete_instance($id) {
    global $DB;
    $guardvid = $DB->get_record('guardvid', ['id' => $id]);
    if (!$guardvid) {
        return false;
    }
    $cm = get_coursemodule_from_instance('guardvid', $id);
    if ($cm) {
        \core_completion\api::update_completion_date_event($cm->id, 'guardvid', $id, null);
    }
    $DB->delete_records('guardvid_progress', ['guardvidid' => $id]);
    guardvid_grade_item_delete($guardvid);
    $DB->delete_records('guardvid', ['id' => $id]);
    return true;
}

/**
 * What the course page needs to know, kept in its cache.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function guardvid_get_coursemodule_info($coursemodule) {
    global $DB;
    $fields = 'id, name, intro, introformat, completionpercent';
    $guardvid = $DB->get_record('guardvid', ['id' => $coursemodule->instance], $fields);
    if (!$guardvid) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $guardvid->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('guardvid', $guardvid, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionpercent'] = $guardvid->completionpercent;
    }
    return $info;
}

/**
 * Makes or changes the column of the gradebook.
 *
 * @param stdClass $guardvid With course, name and grade; cmidnumber is optional.
 * @param stdClass[]|stdClass|string|null $grades The grades to write, or 'reset'.
 * @return int A GRADE_UPDATE_ constant.
 */
function guardvid_grade_item_update($guardvid, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $item = ['itemname' => $guardvid->name];
    if (isset($guardvid->cmidnumber)) {
        $item['idnumber'] = $guardvid->cmidnumber;
    }
    if ($guardvid->grade > 0) {
        $item += ['gradetype' => GRADE_TYPE_VALUE, 'grademax' => $guardvid->grade, 'grademin' => 0];
    } else {
        $item['gradetype'] = GRADE_TYPE_NONE;
        $grades = null;
    }
    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/guardvid', $guardvid->course, 'mod', 'guardvid', $guardvid->id, 0, $grades, $item);
}

/**
 * Removes the column of the gradebook.
 *
 * @param stdClass $guardvid
 * @return int A GRADE_UPDATE_ constant.
 */
function guardvid_grade_item_delete($guardvid) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/guardvid', $guardvid->course, 'mod', 'guardvid', $guardvid->id, 0, null, ['deleted' => 1]);
}

/**
 * The grades: the percent each student watched, of the maximum grade.
 *
 * @param stdClass $guardvid
 * @param int $userid One student, or 0 for all.
 * @return stdClass[] By user id.
 */
function guardvid_get_user_grades($guardvid, $userid = 0) {
    global $DB;
    $where = ['guardvidid' => $guardvid->id] + ($userid ? ['userid' => $userid] : []);
    $grades = [];
    foreach ($DB->get_records('guardvid_progress', $where, '', 'userid, percent, timelastwatched') as $row) {
        // Opening the page is not watching yet.
        if ($row->timelastwatched) {
            $grades[$row->userid] = (object) [
                'userid' => $row->userid,
                'rawgrade' => $row->percent * $guardvid->grade / 100,
                'dategraded' => $row->timelastwatched,
            ];
        }
    }
    return $grades;
}

/**
 * Sends grades to the gradebook.
 *
 * @param stdClass $guardvid
 * @param int $userid One student, or 0 for all.
 * @param bool $nullifnone Not used: a student who watched nothing has no grade.
 */
function guardvid_update_grades($guardvid, $userid = 0, $nullifnone = true) {
    $grades = $guardvid->grade > 0 ? guardvid_get_user_grades($guardvid, $userid) : [];
    guardvid_grade_item_update($guardvid, $grades ?: null);
}

/**
 * Adds the module's part of the page "Reset course".
 *
 * @param MoodleQuickForm $mform
 */
function guardvid_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'guardvidheader', get_string('modulenameplural', 'mod_guardvid'));
    $mform->addElement('advcheckbox', 'reset_guardvid_progress', get_string('reset_progress', 'mod_guardvid'));
}

/**
 * The defaults of that part.
 *
 * @param stdClass $course
 * @return array
 */
function guardvid_reset_course_form_defaults($course) {
    return ['reset_guardvid_progress' => 1];
}

/**
 * Removes the grades of a course.
 *
 * @param int $courseid
 * @param string $type Not used.
 */
function guardvid_reset_gradebook($courseid, $type = '') {
    global $DB;
    foreach ($DB->get_records('guardvid', ['course' => $courseid]) as $guardvid) {
        guardvid_grade_item_update($guardvid, 'reset');
    }
}

/**
 * Resets the activities of a course.
 *
 * @param stdClass $data From the reset form.
 * @return array What was done.
 */
function guardvid_reset_userdata($data) {
    global $DB;
    if (empty($data->reset_guardvid_progress)) {
        return [];
    }
    $in = 'guardvidid IN (SELECT id FROM {guardvid} WHERE course = ?)';
    $DB->delete_records_select('guardvid_progress', $in, [$data->courseid]);
    $DB->set_field('guardvid', 'timereset', time(), ['course' => $data->courseid]);
    if (empty($data->reset_gradebook_grades)) {
        guardvid_reset_gradebook($data->courseid);
    }
    return [[
        'component' => get_string('modulenameplural', 'mod_guardvid'),
        'item' => get_string('reset_progress', 'mod_guardvid'),
        'error' => false,
    ]];
}

/**
 * Adds the report to the menu of the activity.
 *
 * @param settings_navigation $settings
 * @param navigation_node $node
 */
function guardvid_extend_settings_navigation($settings, $node) {
    $cm = $settings->get_page()->cm;
    if ($cm && has_capability('mod/guardvid:viewreport', $cm->context)) {
        $url = new moodle_url('/mod/guardvid/report.php', ['id' => $cm->id]);
        $node->add(get_string('report', 'mod_guardvid'), $url, navigation_node::TYPE_SETTING, null, 'guardvidreport');
    }
}
