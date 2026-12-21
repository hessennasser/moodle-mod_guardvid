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
 * Tells the administrator whether the connection to GuardVid works, and connects the webhook.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use mod_guardvid\local\api;
use mod_guardvid\local\api_exception;
use mod_guardvid\local\webhook;

$connect = optional_param('connect', false, PARAM_BOOL);

$context = context_system::instance();
$url = new moodle_url('/mod/guardvid/check.php');
$settings = new moodle_url('/admin/settings.php', ['section' => 'modsettingguardvid']);
$PAGE->set_context($context);
$PAGE->set_url($url);
require_login(null, false);
require_capability('moodle/site:config', $context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('check', 'mod_guardvid'));
$PAGE->set_heading(get_string('pluginname', 'mod_guardvid'));

if ($connect && data_submitted() && confirm_sesskey()) {
    try {
        $secret = api::instance()->connect_webhook(webhook::url(), format_string($SITE->fullname, true, ['context' => $context]));
        set_config('webhooksecret', $secret, 'mod_guardvid');
        redirect($url, get_string('webhook_connected', 'mod_guardvid'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (api_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('check', 'mod_guardvid'));

$api = api::instance();
if (!$api->has_key()) {
    echo $OUTPUT->notification(get_string('error_nokey', 'mod_guardvid'), 'warning', false);
} else {
    $results = $api->check();
    foreach ($results as $permission => $problem) {
        $what = get_string('check_' . str_replace('.', '_', $permission), 'mod_guardvid') . " ($permission): ";
        echo $problem
            ? $OUTPUT->notification(s($what . $problem->getMessage()), 'error', false)
            : $OUTPUT->notification(s($what . get_string('check_ok', 'mod_guardvid')), 'success', false);
    }

    echo $OUTPUT->heading(get_string('webhook', 'mod_guardvid'), 3);
    $connected = (string) get_config('mod_guardvid', 'webhooksecret') !== '';
    $text = $connected ? 'webhook_on' : 'webhook_off';
    echo html_writer::tag('p', get_string($text, 'mod_guardvid', s(webhook::url())));
    $button = get_string($connected ? 'webhook_again' : 'webhook_connect', 'mod_guardvid');
    echo $OUTPUT->single_button(new moodle_url($url, ['connect' => 1]), $button, 'post');
}
echo html_writer::tag('p', html_writer::link($settings, get_string('check_back', 'mod_guardvid')), ['class' => 'mt-3']);
echo $OUTPUT->footer();
