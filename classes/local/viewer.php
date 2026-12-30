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
 * Turns a Moodle user into the viewer of a GuardVid pass, and back.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class viewer {
    /**
     * The viewer fields of a pass, from the Moodle account and never from the browser.
     *
     * The username is what moves on the picture: Moodle has no page where
     * people change their own. They can change their name, and their email.
     *
     * @param \stdClass $user A full user record.
     * @return array
     */
    public static function fields(\stdClass $user): array {
        $fields = [
            'viewerId' => self::id($user->id),
            'viewerName' => \core_text::substr($user->username, 0, 50),
        ];
        // GuardVid refuses the whole pass when the email is not a normal one.
        if (filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            $fields['viewerEmail'] = $user->email;
        }
        return $fields;
    }

    /**
     * An id that stays the same for the user. It says which Moodle the user is
     * from, because one GuardVid account can serve several sites and each has
     * its own user number 5.
     *
     * @param int $userid
     * @return string
     */
    public static function id(int $userid): string {
        return self::prefix() . $userid;
    }

    /**
     * The Moodle user behind a viewer id.
     *
     * @param mixed $viewerid
     * @return int|null Null when the id is not from this site.
     */
    public static function user_id($viewerid): ?int {
        $prefix = self::prefix();
        if (!is_string($viewerid) || strpos($viewerid, $prefix) !== 0) {
            return null;
        }
        $number = substr($viewerid, strlen($prefix));
        return preg_match('/^[1-9]\d{0,17}$/', $number) ? (int) $number : null;
    }

    /**
     * The part of the id that is the same for all users of this site. The
     * site identifier stays when the site moves to another address.
     *
     * @return string
     */
    private static function prefix(): string {
        return 'moodle-' . substr(sha1(get_site_identifier()), 0, 12) . ':';
    }
}
