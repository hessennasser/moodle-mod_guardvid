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

namespace mod_guardvid\external;

defined('MOODLE_INTERNAL') || die();

// Moodle 4.1 has only the old names of these classes.
if (!class_exists('\\core_external\\external_api')) {
    require_once($CFG->libdir . '/externallib.php');
    foreach (['api', 'function_parameters', 'multiple_structure', 'single_structure', 'value'] as $name) {
        class_alias("\\external_$name", "\\core_external\\external_$name");
    }
}

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_guardvid\local\api;

/**
 * Searches the videos of the GuardVid account, for the activity form.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search_videos extends external_api {
    /**
     * What the function takes.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'The course the activity is in'),
            'search' => new external_value(PARAM_TEXT, 'Part of a title', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Searches.
     *
     * @param int $courseid
     * @param string $search
     * @return array
     */
    public static function execute(int $courseid, string $search = ''): array {
        ['courseid' => $courseid, 'search' => $search] = self::validate_parameters(
            self::execute_parameters(),
            ['courseid' => $courseid, 'search' => $search]
        );
        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('mod/guardvid:addinstance', $context);

        $videos = [];
        foreach (api::instance()->videos(trim($search))['data'] ?? [] as $video) {
            $id = $video['id'] ?? '';
            if (!is_string($id) || !api::is_video_id($id) || ($video['status'] ?? '') === 'failed') {
                continue;
            }
            $videos[] = [
                'id' => $id,
                'title' => clean_param((string) ($video['title'] ?? ''), PARAM_TEXT),
                'ready' => ($video['status'] ?? '') === 'ready',
                'duration' => self::duration((int) ($video['duration'] ?? 0)),
            ];
        }
        return $videos;
    }

    /**
     * What the function returns.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns() {
        return new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_ALPHANUMEXT, 'The id of the video'),
            'title' => new external_value(PARAM_TEXT, 'Its title'),
            'ready' => new external_value(PARAM_BOOL, 'Whether students can watch it already'),
            'duration' => new external_value(PARAM_TEXT, 'Like 1:02:30, empty when it is not known yet'),
        ]));
    }

    /**
     * Seconds as people write them.
     *
     * @param int $seconds
     * @return string
     */
    private static function duration(int $seconds): string {
        if ($seconds <= 0) {
            return '';
        }
        return $seconds >= HOURSECS
            ? sprintf('%d:%02d:%02d', intdiv($seconds, HOURSECS), intdiv($seconds % HOURSECS, MINSECS), $seconds % MINSECS)
            : sprintf('%d:%02d', intdiv($seconds, MINSECS), $seconds % MINSECS);
    }
}
