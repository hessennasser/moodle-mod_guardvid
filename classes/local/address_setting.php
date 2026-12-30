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
 * The address of the API in the settings. One that would show the API key to
 * others on the way is not saved.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class address_setting extends \admin_setting_configtext {
    /**
     * Checks the address. An empty one means the usual address.
     *
     * @param string $data
     * @return bool|string True, or what is wrong.
     */
    public function validate($data) {
        $valid = parent::validate($data);
        if ($valid !== true || trim($data) === '' || api::is_safe_url(trim($data))) {
            return $valid;
        }
        return get_string('error_address', 'mod_guardvid');
    }
}
