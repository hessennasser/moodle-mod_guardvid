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

namespace mod_guardvid;

use mod_guardvid\local\api;

/**
 * GuardVid's API without the network: it answers what the test says and keeps
 * what it was asked.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_api extends api {
    /** @var string A video that exists. */
    const VIDEO = '123e4567-e89b-12d3-a456-426614174000';

    /** @var string Another one. */
    const OTHER_VIDEO = '123e4567-e89b-12d3-a456-426614174001';

    /** @var array "METHOD /path" => [status, answer]. */
    public $answers = [];

    /** @var \stdClass[] What was asked: method, path, query and body. */
    public $requests = [];

    /**
     * Puts a fake in place of the real client. Call use_in_tests(null) after the test.
     *
     * @return self
     */
    public static function start(): self {
        set_config('apikey', 'gv_test_secretkey', 'mod_guardvid');
        $fake = new self();
        $fake->answers['POST /videos/' . self::VIDEO . '/embed-token'] = [201, [
            'tokenId' => 'pass-1',
            'videoId' => self::VIDEO,
            'playerUrl' => 'https://api.example.com/videos/stream/x?token=pass-1',
        ]];
        self::use_in_tests($fake);
        return $fake;
    }

    /**
     * Answers.
     *
     * @param string $method
     * @param string $url
     * @param string|null $body
     * @return array
     */
    protected function send(string $method, string $url, ?string $body): array {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $path = preg_replace('~^/v1~', '', $parts['path']);
        $this->requests[] = (object) [
            'method' => $method,
            'path' => $path,
            'query' => $query,
            'body' => $body === null ? null : json_decode($body, true),
        ];
        $answer = $this->answers["$method $path"] ?? [404, ['code' => 'NOT_FOUND', 'message' => 'Not found']];
        if ($answer instanceof \Closure) {
            $answer = $answer($query);
        }
        return [$answer[0], is_string($answer[1]) ? $answer[1] : json_encode($answer[1])];
    }

    /**
     * Makes GuardVid say how much a student watched.
     *
     * @param int $userid
     * @param int $percent
     * @param int|null $time When they watched last.
     * @param string $video
     */
    public function watched(int $userid, int $percent, ?int $time = null, string $video = self::VIDEO): void {
        $time = gmdate('Y-m-d\TH:i:s.000\Z', $time ?? time());
        $viewerid = local\viewer::id($userid);
        $before = $this->answers['GET /students/progress'] ?? null;
        $this->answers['GET /students/progress'] = function ($query) use ($before, $viewerid, $percent, $time, $video) {
            if ($query['viewerId'] === $viewerid) {
                return [200, ['videos' => [[
                    'id' => $video,
                    'percent' => $percent,
                    'completed' => $percent >= 90,
                    'watchedSeconds' => $percent * 2,
                    'lastWatchedAt' => $time,
                ]]]];
            }
            return $before ? $before($query) : [200, ['videos' => []]];
        };
    }
}
