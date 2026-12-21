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
 * The form of the activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

use mod_guardvid\local\api;
use mod_guardvid\local\api_exception;
use mod_guardvid\local\pass;

/**
 * The form of the activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_guardvid_mod_form extends moodleform_mod {
    /** @var string|null The title of the chosen video, once GuardVid told it. */
    private $videotitle = null;

    /**
     * The fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        if (!api::instance()->has_key()) {
            $note = html_writer::div(get_string('error_nokey', 'mod_guardvid'), 'alert alert-warning');
            $mform->addElement('static', 'nokey', '', $note);
        }
        $current = $this->current->videoid ?? '';
        $title = ($this->current->videotitle ?? '') === '' ? $current : $this->current->videotitle;
        $mform->addElement(
            'autocomplete',
            'videoid',
            get_string('video', 'mod_guardvid'),
            ['' => ''] + ($current === '' ? [] : [$current => $title]),
            [
                'ajax' => 'mod_guardvid/video_selector',
                'data-courseid' => $this->get_course()->id,
                'placeholder' => get_string('video_search', 'mod_guardvid'),
                'noselectionstring' => get_string('video_none', 'mod_guardvid'),
                'valuehtmlcallback' => function ($id) use ($current, $title) {
                    return s($id === $current ? $title : $this->title_of((string) $id));
                },
            ]
        );
        $mform->setType('videoid', PARAM_ALPHANUMEXT);
        $mform->addRule('videoid', null, 'required', null, 'client');
        $mform->addHelpButton('videoid', 'video', 'mod_guardvid');

        $this->standard_intro_elements();

        $mform->addElement('duration', 'passlength', get_string('passlength', 'mod_guardvid'), ['defaultunit' => HOURSECS]);
        $mform->addHelpButton('passlength', 'passlength', 'mod_guardvid');
        $mform->setDefault('passlength', get_config('mod_guardvid', 'passlength') ?: 4 * HOURSECS);

        $this->standard_grading_coursemodule_elements();
        $mform->setDefault('grade', 0);
        $mform->addHelpButton('grade', 'grade', 'mod_guardvid');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * The end of a completion field's name. Moodle 4.3 and newer show these
     * fields on other pages too, where the name must be different.
     *
     * @return string
     */
    private function suffix(): string {
        return method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
    }

    /**
     * Adds "the student must watch N%".
     *
     * @return string[] Names of the added elements.
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $suffix = $this->suffix();
        $checkbox = "completionpercentenabled$suffix";
        $percent = "completionpercent$suffix";
        $group = "completionpercentgroup$suffix";
        $elements = [
            $mform->createElement('checkbox', $checkbox, '', get_string('completionpercent', 'mod_guardvid')),
            $mform->createElement('text', $percent, get_string('completionpercent_value', 'mod_guardvid'), ['size' => 3]),
            $mform->createElement('static', "completionpercentsign$suffix", '', '%'),
        ];
        $mform->setType($percent, PARAM_INT);
        $mform->addGroup($elements, $group, '', ' ', false);
        $mform->addHelpButton($group, 'completionpercent', 'mod_guardvid');
        $mform->hideIf($percent, $checkbox, 'notchecked');
        return [$group];
    }

    /**
     * Whether the rule is on.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        $suffix = $this->suffix();
        return !empty($data["completionpercentenabled$suffix"]) && !empty($data["completionpercent$suffix"]);
    }

    /**
     * Fills the fields from the saved activity.
     *
     * @param array $values
     */
    public function data_preprocessing(&$values) {
        parent::data_preprocessing($values);
        $suffix = $this->suffix();
        $values["completionpercentenabled$suffix"] = empty($values["completionpercent$suffix"]) ? 0 : 1;
        if (empty($values["completionpercent$suffix"])) {
            // From here GuardVid itself calls a video finished.
            $values["completionpercent$suffix"] = 90;
        }
    }

    /**
     * Cleans what was sent, before it is saved.
     *
     * @param stdClass $data
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        $suffix = $this->suffix();
        // When completion is locked, its fields are not sent and stay as they were.
        if (!empty($data->completionunlocked)) {
            $automatic = ($data->{"completion$suffix"} ?? 0) == COMPLETION_TRACKING_AUTOMATIC;
            if (!$automatic || empty($data->{"completionpercentenabled$suffix"})) {
                $data->{"completionpercent$suffix"} = 0;
            }
        }
        if ($this->videotitle !== null) {
            $data->videotitle = $this->videotitle;
        }
    }

    /**
     * Checks the form.
     *
     * @param array $data
     * @param array $files
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $videoid = (string) ($data['videoid'] ?? '');
        if (!api::is_video_id($videoid)) {
            $errors['videoid'] = get_string('required');
        } else if ($videoid !== ($this->current->videoid ?? '')) {
            try {
                $video = api::instance()->video($videoid);
                $this->videotitle = core_text::substr(clean_param((string) ($video['title'] ?? ''), PARAM_TEXT), 0, 255);
            } catch (api_exception $e) {
                $errors['videoid'] = $e->getMessage();
            }
        }

        if ($data['passlength'] < MINSECS || $data['passlength'] > pass::MAX_LENGTH) {
            $errors['passlength'] = get_string('passlength_wrong', 'mod_guardvid');
        }
        if (($data['grade'] ?? 0) < 0) {
            $errors['grade'] = get_string('grade_noscale', 'mod_guardvid');
        }

        $suffix = $this->suffix();
        $percent = $data["completionpercent$suffix"] ?? null;
        if (!empty($data["completionpercentenabled$suffix"]) && ($percent < 1 || $percent > 100)) {
            $errors["completionpercentgroup$suffix"] = get_string('completionpercent_wrong', 'mod_guardvid');
        }
        return $errors;
    }

    /**
     * The title of a video that was just chosen, for showing the form again.
     *
     * @param string $videoid
     * @return string
     */
    private function title_of(string $videoid): string {
        if (!api::is_video_id($videoid)) {
            return '';
        }
        try {
            return (string) (api::instance()->video($videoid)['title'] ?? $videoid);
        } catch (api_exception $e) {
            return $videoid;
        }
    }
}
