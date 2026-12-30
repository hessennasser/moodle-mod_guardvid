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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/guardvid/tests/fixtures/fake_api.php');

use mod_guardvid\local\address_setting;
use mod_guardvid\local\api;
use mod_guardvid\local\api_exception;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Calls to GuardVid.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\local\api
 * @covers     \mod_guardvid\local\api_exception
 */
#[CoversClass(\mod_guardvid\local\api::class)]
#[CoversClass(\mod_guardvid\local\api_exception::class)]
final class api_test extends \advanced_testcase {
    /** @var fake_api */
    private $api;

    /**
     * Starts with a fake API.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->api = fake_api::start();
    }

    /**
     * Puts the real client back.
     */
    protected function tearDown(): void {
        api::use_in_tests(null);
        parent::tearDown();
    }

    /**
     * Each refusal has its own text for staff, and never the key.
     */
    public function test_errors(): void {
        $cases = [
            [0, '', 'error_unreachable', true],
            [401, ['code' => 'BAD_KEY', 'message' => 'gv_test_secretkey is wrong'], 'error_badkey', true],
            [404, [], 'error_notfound', false],
            [429, [], 'error_toomany', true],
            [403, ['code' => 'SCOPE', 'message' => 'Needs <b>videos.read</b>'], 'error_refused', true],
            [403, ['code' => 'API_KEY_MODE', 'message' => 'x'], 'error_keymode', false],
            [400, ['code' => 'BAD', 'message' => ['one', 'two']], 'error_refused', false],
            [302, 'moved', 'error_refused', false],
            [200, 'not json', 'error_refused', false],
            [503, '<html>', 'error_toomany', true],
            [502, '<html>', 'error_refused', true],
        ];
        foreach ($cases as [$status, $answer, $string, $stops]) {
            $this->api->answers['GET /videos'] = [$status, $answer];
            try {
                $this->api->videos();
                $this->fail("$status was accepted");
            } catch (api_exception $e) {
                $this->assertSame($string, $e->errorcode, "for $status");
                $this->assertSame($status, $e->status);
                $this->assertSame($stops, $e->stops_everything(), "for $status");
                $this->assertSame(in_array($status, [429, 503]), $e->is_busy(), "for $status");
                $this->assertStringNotContainsString('secretkey', $e->getMessage() . $e->debuginfo);
                $this->assertStringNotContainsString('<b>', $e->getMessage());
            }
        }
    }

    /**
     * Without a key nothing is sent.
     */
    public function test_no_key(): void {
        set_config('apikey', ' ', 'mod_guardvid');
        $api = new fake_api();
        try {
            $api->videos();
            $this->fail('Sent without a key');
        } catch (api_exception $e) {
            $this->assertSame('error_nokey', $e->errorcode);
            $this->assertSame([], $api->requests);
        }
    }

    /**
     * The addresses for the server and for the browser.
     */
    public function test_addresses(): void {
        $this->assertSame('https://api.guardvid.com', api::browser_url());
        set_config('apiurl', 'http://localhost:58910/v1/', 'mod_guardvid');
        $this->assertSame('http://localhost:58910', api::browser_url());
        $this->assertTrue(api::is_video_id(fake_api::VIDEO));
        $this->assertFalse(api::is_video_id('../' . fake_api::VIDEO));
        $this->assertFalse(api::is_video_id(fake_api::VIDEO . "\n"));
    }

    /**
     * The key goes only to an address where nobody on the way can read it.
     */
    public function test_safe_address(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $setting = new address_setting('mod_guardvid/apiurl', '', '', '', PARAM_URL);
        $this->api->answers['GET /videos'] = [200, ['data' => []]];
        foreach (['', api::DEFAULT_URL, 'http://localhost:58910/v1', 'http://127.0.0.1:58910/v1'] as $safe) {
            set_config('apiurl', $safe, 'mod_guardvid');
            $this->assertSame(['data' => []], $this->api->videos());
            $this->assertTrue($setting->validate($safe));
        }
        $this->api->requests = [];
        foreach (
            [
                'http://api.guardvid.com/v1',
                'HTTP://API.GUARDVID.COM/v1',
                'http://host.docker.internal:58910/v1',
                'http://localhost.example.com/v1',
                'http://localhost@example.com/v1',
                'ftp://localhost/v1',
                'api.guardvid.com',
            ] as $unsafe
        ) {
            set_config('apiurl', $unsafe, 'mod_guardvid');
            try {
                $this->api->videos();
                $this->fail("Sent to $unsafe");
            } catch (api_exception $e) {
                $this->assertSame('error_address', $e->errorcode);
            }
            $this->assertNotTrue($setting->validate($unsafe));
        }
        $this->assertSame([], $this->api->requests);
    }

    /**
     * The check says which permission is missing.
     */
    public function test_check(): void {
        $this->api->answers['GET /videos'] = [200, ['data' => []]];
        $this->api->answers['GET /videos/embed-tokens/by-api-key'] = [200, []];
        $this->api->answers['GET /students'] = [403, ['message' => 'No']];
        $results = $this->api->check();
        $this->assertNull($results['videos.read']);
        $this->assertNull($results['videos.stream']);
        $this->assertSame(403, $results['students.read']->status);
    }

    /**
     * Connecting makes a webhook, and connecting again only a new secret.
     */
    public function test_connect_webhook(): void {
        $url = 'https://moodle.example.com/mod/guardvid/webhook.php';
        $this->api->answers['GET /webhooks'] = [200, [['id' => 'w1', 'url' => 'https://other.example.com']]];
        $this->api->answers['POST /webhooks'] = [201, ['id' => 'w2', 'secret' => 'whsec_1']];
        $this->assertSame('whsec_1', $this->api->connect_webhook($url, 'Academy'));
        $this->assertSame(
            ['url' => $url, 'name' => 'Academy', 'events' => ['lesson.completed']],
            end($this->api->requests)->body
        );

        $this->api->answers['GET /webhooks'] = [200, [['id' => 'w2', 'url' => $url]]];
        $this->api->answers['PATCH /webhooks/w2'] = [200, ['id' => 'w2']];
        $this->api->answers['POST /webhooks/w2/secret'] = [201, ['secret' => 'whsec_2']];
        $this->assertSame('whsec_2', $this->api->connect_webhook($url, 'Academy'));
    }
}
