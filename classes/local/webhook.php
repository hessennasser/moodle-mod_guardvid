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
 * Messages that GuardVid sends to this site.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class webhook {
    /** @var int How far the time of a message can be from ours, in seconds. */
    const TOLERANCE = 300;

    /**
     * The address GuardVid sends to.
     *
     * @return string
     */
    public static function url(): string {
        return (new \moodle_url('/mod/guardvid/webhook.php'))->out(false);
    }

    /**
     * Handles a message.
     *
     * @param string $body The body exactly as it arrived.
     * @param string $signature The header GuardVid-Signature.
     * @return int The HTTP status to answer with.
     */
    public static function handle(string $body, string $signature): int {
        $secret = trim((string) get_config('mod_guardvid', 'webhooksecret'));
        if ($secret === '' || !self::is_signed($body, $signature, $secret, time())) {
            return 403;
        }
        $event = json_decode($body, true);
        if (!is_array($event)) {
            return 400;
        }
        // Other events are fine, there is just nothing to do for them.
        if (($event['type'] ?? '') === 'lesson.completed' && is_array($event['data'] ?? null)) {
            progress::lesson_completed($event['data']);
        }
        return 200;
    }

    /**
     * Whether GuardVid signed this body, not long ago.
     *
     * The header can carry several v1 signatures, and one that matches is enough. Parts with
     * other names are left alone, so that GuardVid can add to the header later.
     *
     * @param string $body
     * @param string $signature Like t=1766224800,v1=5257a8...
     * @param string $secret
     * @param int $now
     * @return bool
     */
    public static function is_signed(string $body, string $signature, string $secret, int $now): bool {
        $time = null;
        $signatures = [];
        foreach (explode(',', $signature) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($name === 't' && ctype_digit($value) && strlen($value) < 16) {
                $time = $value;
            } else if ($name === 'v1') {
                $signatures[] = $value;
            }
        }
        if ($time === null || abs($now - (int) $time) > self::TOLERANCE) {
            return false;
        }
        $expected = hash_hmac('sha256', $time . '.' . $body, $secret);
        $valid = false;
        foreach ($signatures as $one) {
            $valid = hash_equals($expected, $one) || $valid;
        }
        return $valid;
    }
}
