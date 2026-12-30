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
 * Settings of the site.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $link = html_writer::link(new moodle_url('/mod/guardvid/check.php'), get_string('check', 'mod_guardvid'), [
        'class' => 'btn btn-secondary',
    ]);
    // An address that an older version saved, or that config.php sets.
    $problem = \mod_guardvid\local\api::has_safe_url() ? '' :
        html_writer::div(get_string('error_address', 'mod_guardvid'), 'alert alert-danger');
    $settings->add(new admin_setting_heading(
        'mod_guardvid/connection',
        get_string('settings_connection', 'mod_guardvid'),
        $problem . get_string('settings_connection_desc', 'mod_guardvid') . html_writer::div($link, 'my-2')
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_guardvid/apikey',
        get_string('apikey', 'mod_guardvid'),
        get_string('apikey_desc', 'mod_guardvid'),
        ''
    ));
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_guardvid/webhooksecret',
        get_string('webhooksecret', 'mod_guardvid'),
        get_string('webhooksecret_desc', 'mod_guardvid', s(\mod_guardvid\local\webhook::url())),
        ''
    ));
    $settings->add(new \mod_guardvid\local\address_setting(
        'mod_guardvid/apiurl',
        get_string('apiurl', 'mod_guardvid'),
        get_string('apiurl_desc', 'mod_guardvid'),
        \mod_guardvid\local\api::DEFAULT_URL,
        PARAM_URL
    ));

    $settings->add(new admin_setting_heading('mod_guardvid/player', get_string('settings_player', 'mod_guardvid'), ''));
    $settings->add(new admin_setting_configselect(
        'mod_guardvid/language',
        get_string('language', 'mod_guardvid'),
        get_string('language_desc', 'mod_guardvid'),
        'auto',
        [
            'auto' => get_string('language_auto', 'mod_guardvid'),
            'en' => 'English',
            'ar' => 'العربية',
        ]
    ));
    $settings->add(new admin_setting_configcolourpicker(
        'mod_guardvid/color',
        get_string('color', 'mod_guardvid'),
        get_string('color_desc', 'mod_guardvid'),
        ''
    ));
    $settings->add(new admin_setting_configduration(
        'mod_guardvid/passlength',
        get_string('passlength', 'mod_guardvid'),
        get_string('passlength_desc', 'mod_guardvid'),
        // In this form, because the page that shows new settings after an install cannot read seconds.
        ['v' => 4, 'u' => HOURSECS],
        HOURSECS
    ));
}
