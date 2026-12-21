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
 * The player on the page.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class player {
    /** @var string The version of the player in thirdparty/. Set by bin/fetch-player.sh's check. */
    const VERSION = '3.17.1';

    /**
     * The language of the player and of its messages. The player speaks
     * Arabic and English.
     *
     * @return string ar or en
     */
    public static function language(): string {
        $language = get_config('mod_guardvid', 'language');
        if ($language === 'ar' || $language === 'en') {
            return $language;
        }
        return strpos(current_language(), 'ar') === 0 ? 'ar' : 'en';
    }

    /**
     * A text in the language of the player.
     *
     * @param string $key A string of this plugin.
     * @return string
     */
    public static function text(string $key): string {
        $language = get_config('mod_guardvid', 'language');
        if ($language !== 'ar' && $language !== 'en') {
            return get_string($key, 'mod_guardvid');
        }
        if ($language === 'ar' && !get_string_manager()->translation_exists('ar')) {
            // Moodle reads a plugin's Arabic only when the site has the Arabic language pack.
            $string = [];
            include(__DIR__ . '/../../lang/ar/guardvid.php');
            return $string[$key];
        }
        return get_string_manager()->get_string($key, 'mod_guardvid', null, $language);
    }

    /**
     * The player of an activity. It starts by itself.
     *
     * @param \stdClass $guardvid The activity.
     * @param \cm_info $cm Its course module.
     * @return string HTML
     */
    public static function render(\stdClass $guardvid, \cm_info $cm): string {
        global $PAGE;
        $settings = [
            'script' => (new \moodle_url('/mod/guardvid/thirdparty/guardvideo-player.min.js', ['v' => self::VERSION]))->out(false),
            'video' => $guardvid->videoid,
            'endpoint' => self::endpoint($cm),
            'api' => api::browser_url(),
            'lang' => self::language(),
            'color' => (string) get_config('mod_guardvid', 'color'),
        ];
        $id = \html_writer::random_id('mod_guardvid');
        $PAGE->requires->js_call_amd('mod_guardvid/player', 'init', [$id]);
        $box = \html_writer::div('', 'mod_guardvid-player', [
            'id' => $id,
            'lang' => $settings['lang'],
            // Not data-guardvid: the player itself starts on that.
            'data-guardvid-options' => json_encode($settings),
        ]);
        $help = \html_writer::div(s(self::text('refusal_unavailable')), 'alert alert-warning mt-3', [
            'data-guardvid-help' => $id,
            'role' => 'alert',
            'hidden' => 'hidden',
        ]);
        $noscript = \html_writer::tag('noscript', s(self::text('noscript')));
        return \html_writer::div($box . $help . $noscript, 'mod_guardvid-box');
    }

    /**
     * The address the player asks for a pass. The player adds "/<video id>"
     * at its end, which becomes the end of the parameter "video".
     *
     * @param \cm_info $cm
     * @return string
     */
    public static function endpoint(\cm_info $cm): string {
        return (new \moodle_url('/mod/guardvid/pass.php', ['id' => $cm->id, 'sesskey' => sesskey()]))->out(false) . '&video=';
    }
}
