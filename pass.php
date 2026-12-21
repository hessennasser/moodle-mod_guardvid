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
 * Gives the player a viewing pass. The player sends POST to player::endpoint().
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

// The class pass calls require_login(), so that the player gets every refusal in words.
require(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing

use mod_guardvid\local\pass;
use mod_guardvid\local\player;
use mod_guardvid\local\refusal;

// The body is not read: the student controls it.
$cmid = optional_param('id', 0, PARAM_INT);
$sesskey = optional_param('sesskey', '', PARAM_ALPHANUM);
$videoid = trim(optional_param('video', '', PARAM_PATH), '/');

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new refusal(player::text('refusal_reload'), 405);
    }
    $pass = new pass($cmid, $videoid, $sesskey);
    // Other pages of this student need not wait for GuardVid's answer.
    \core\session\manager::write_close();
    $answer = $pass->create();
} catch (refusal $e) {
    http_response_code($e->status);
    // The player shows the field "error".
    $answer = ['error' => $e->getMessage()];
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($answer);
