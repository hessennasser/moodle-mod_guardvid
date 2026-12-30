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
 * Calls to the GuardVid API. The only place that uses the API key.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /** @var string Where the API is, unless the settings say otherwise. */
    const DEFAULT_URL = 'https://api.guardvid.com/v1';

    /** @var string[] This computer: nobody is on the way to read the key. */
    const LOOPBACK = ['localhost', '127.0.0.1', '[::1]'];

    /** @var self|null Used instead of the real one, in tests. */
    private static $fake = null;

    /** @var string The API key. */
    private $key;

    /**
     * Makes a client with the key of the settings.
     */
    public function __construct() {
        $this->key = trim((string) get_config('mod_guardvid', 'apikey'));
    }

    /**
     * The client to use.
     *
     * @return self
     */
    public static function instance(): self {
        return self::$fake ?? new self();
    }

    /**
     * Makes instance() answer with this client, or with the real one again.
     *
     * @param self|null $fake
     */
    public static function use_in_tests(?self $fake): void {
        if (!PHPUNIT_TEST) {
            throw new \coding_exception('Only for tests');
        }
        self::$fake = $fake;
    }

    /**
     * Whether the site has an API key.
     *
     * @return bool
     */
    public function has_key(): bool {
        return $this->key !== '';
    }

    /**
     * Whether the text has the shape of a video id (a UUID).
     *
     * @param string $id
     * @return bool
     */
    public static function is_video_id(string $id): bool {
        return (bool) preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D', $id);
    }

    /**
     * The address of the API that the player in the browser uses: it adds
     * the version by itself.
     *
     * @return string
     */
    public static function browser_url(): string {
        return preg_replace('~/v\d+$~', '', self::url());
    }

    /**
     * The address of the API, without a slash at its end.
     *
     * @return string
     */
    private static function url(): string {
        $url = trim((string) get_config('mod_guardvid', 'apiurl'));
        return rtrim($url === '' ? self::DEFAULT_URL : $url, '/');
    }

    /**
     * Whether the API key may be sent to this address: with https, or on this
     * computer. Anyone on the way could read it otherwise.
     *
     * @param string $url
     * @return bool
     */
    public static function is_safe_url(string $url): bool {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || isset($parts['user']) || strpbrk($url, "?# \t\r\n") !== false) {
            return false;
        }
        return $scheme === 'https' || ($scheme === 'http' && in_array($host, self::LOOPBACK, true));
    }

    /**
     * Whether the address in the settings is one that gets the API key.
     *
     * @return bool
     */
    public static function has_safe_url(): bool {
        return self::is_safe_url(self::url());
    }

    /**
     * Makes a viewing pass.
     *
     * @param string $videoid
     * @param array $fields Fields of the request: allowedDomain, viewerId and so on.
     * @return array The answer, which the player expects as it is.
     */
    public function create_pass(string $videoid, array $fields): array {
        return $this->request('POST', '/videos/' . rawurlencode($videoid) . '/embed-token', [], $fields);
    }

    /**
     * One video.
     *
     * @param string $videoid
     * @return array
     */
    public function video(string $videoid): array {
        return $this->request('GET', '/videos/' . rawurlencode($videoid));
    }

    /**
     * Videos of the account, newest first.
     *
     * @param string $search Part of a title.
     * @param int $limit
     * @return array With data and pagination.
     */
    public function videos(string $search = '', int $limit = 30): array {
        $query = ['page' => 1, 'limit' => $limit];
        if ($search !== '') {
            $query['search'] = $search;
        }
        return $this->request('GET', '/videos', $query);
    }

    /**
     * What one student watched of some videos.
     *
     * @param string $viewerid
     * @param string[] $videoids At most 200.
     * @return array
     */
    public function student_progress(string $viewerid, array $videoids): array {
        return $this->request('GET', '/students/progress', ['viewerId' => $viewerid, 'videoIds' => implode(',', $videoids)]);
    }

    /**
     * Who watched a video, the one who watched last first.
     *
     * @param string $videoid
     * @param int $page From 1.
     * @param int $limit At most 100.
     * @return array With data and total.
     */
    public function video_students(string $videoid, int $page = 1, int $limit = 100): array {
        return $this->request('GET', '/videos/' . rawurlencode($videoid) . '/students', ['page' => $page, 'limit' => $limit]);
    }

    /**
     * Tries each permission the plugin needs. Changes nothing.
     *
     * @return array Permission => null when it works, or the api_exception.
     */
    public function check(): array {
        $results = [];
        foreach (
            [
                'videos.read' => ['/videos', ['page' => 1, 'limit' => 1]],
                'videos.stream' => ['/videos/embed-tokens/by-api-key', []],
                'students.read' => ['/students', ['page' => 1, 'limit' => 1]],
            ] as $permission => [$path, $query]
        ) {
            try {
                $this->request('GET', $path, $query);
                $results[$permission] = null;
            } catch (api_exception $e) {
                $results[$permission] = $e;
            }
        }
        return $results;
    }

    /**
     * Asks GuardVid to tell this address when a student finishes a video.
     *
     * @param string $url
     * @param string $name Shown in the GuardVid account.
     * @return string The secret that signs the messages.
     */
    public function connect_webhook(string $url, string $name): string {
        foreach ($this->request('GET', '/webhooks') as $webhook) {
            if (is_array($webhook) && ($webhook['url'] ?? '') === $url) {
                // The secret of an existing one is never shown again: ask for a new one.
                $path = '/webhooks/' . rawurlencode($webhook['id']);
                $this->request('PATCH', $path, [], ['events' => ['lesson.completed'], 'active' => true]);
                return (string) ($this->request('POST', "$path/secret", [], [])['secret'] ?? '');
            }
        }
        $made = $this->request('POST', '/webhooks', [], [
            'url' => $url,
            'name' => \core_text::substr($name, 0, 120),
            'events' => ['lesson.completed'],
        ]);
        return (string) ($made['secret'] ?? '');
    }

    /**
     * Sends a request and reads the answer.
     *
     * @param string $method GET, POST or PATCH.
     * @param string $path
     * @param array $query
     * @param array|null $body Sent as JSON.
     * @return array
     */
    private function request(string $method, string $path, array $query = [], ?array $body = null): array {
        if (!$this->has_key()) {
            throw new api_exception('error_nokey');
        }
        if (!self::has_safe_url()) {
            throw new api_exception('error_address');
        }
        $url = self::url() . $path;
        if ($query) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }
        [$status, $text] = $this->send($method, $url, $body === null ? null : json_encode((object) $body));

        $reply = json_decode($text, true);
        if ($status >= 200 && $status < 300 && is_array($reply)) {
            return $reply;
        }
        $code = is_array($reply) && is_string($reply['code'] ?? null) ? clean_param($reply['code'], PARAM_ALPHANUMEXT) : '';
        if ($code === 'API_KEY_MODE') {
            throw new api_exception('error_keymode', $status, $code);
        }
        switch ($status) {
            case 0:
                throw new api_exception('error_unreachable');
            case 401:
                throw new api_exception('error_badkey', $status, $code);
            case 404:
                throw new api_exception('error_notfound', $status, $code);
            case 429:
            case 503:
                // GuardVid's web server answers 503 to more than 10 requests in a second.
                throw new api_exception('error_toomany', $status, $code);
        }
        $message = is_array($reply) ? ($reply['message'] ?? '') : '';
        $message = is_array($message) ? implode(' ', array_filter($message, 'is_string')) : (string) $message;
        $message = trim(clean_param($message, PARAM_TEXT));
        throw new api_exception('error_refused', $status, $code, $message === '' ? "HTTP $status" : "$message ($status)");
    }

    /**
     * Sends one request over the network.
     *
     * @param string $method
     * @param string $url
     * @param string|null $body
     * @return array The HTTP status, 0 when there was no answer, and the text.
     */
    protected function send(string $method, string $url, ?string $body): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        // Moodle's curl follows the site's proxy and its list of blocked addresses.
        $curl = new \curl();
        $curl->setHeader(['X-API-Key: ' . $this->key, 'Accept: application/json']);
        $options = [
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_TIMEOUT' => 10,
            // A redirect would carry the key to another address.
            'CURLOPT_FOLLOWLOCATION' => false,
        ];
        if ($method === 'GET') {
            $text = $curl->get($url, [], $options);
        } else {
            $curl->setHeader('Content-Type: application/json');
            $options['CURLOPT_CUSTOMREQUEST'] = $method;
            $text = $curl->post($url, (string) $body, $options);
        }
        if ($curl->get_errno()) {
            return [0, ''];
        }
        return [(int) ($curl->get_info()['http_code'] ?? 0), (string) $text];
    }
}
