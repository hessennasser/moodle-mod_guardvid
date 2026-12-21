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

use mod_guardvid\local\api;
use mod_guardvid\local\viewer;
use mod_guardvid\local\webhook;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Messages from GuardVid.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\local\webhook
 */
#[CoversClass(\mod_guardvid\local\webhook::class)]
final class webhook_test extends \advanced_testcase {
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
     * Signs a body like GuardVid does.
     *
     * @param string $body
     * @param int|null $time
     * @return string
     */
    private function sign(string $body, ?int $time = null): string {
        $time = $time ?? time();
        return "t=$time,v1=" . hash_hmac('sha256', "$time.$body", 'whsec_test');
    }

    /**
     * A message made with another tool (openssl), and ways to break it.
     */
    public function test_signature(): void {
        $time = 1766224800;
        $body = '{"id":"evt_1"}';
        $good = "t=$time,v1=d1e7d53fc76be8934c351cd679e2ea15bf877b684acbf8cc23db157c623b8986";
        $this->assertTrue(webhook::is_signed($body, $good, 'whsec_test', $time));
        $this->assertTrue(webhook::is_signed($body, $good, 'whsec_test', $time + 300));
        $this->assertFalse(webhook::is_signed($body, $good, 'whsec_test', $time + 301));
        $this->assertFalse(webhook::is_signed($body, $good, 'whsec_test', $time - 301));
        $this->assertFalse(webhook::is_signed($body . ' ', $good, 'whsec_test', $time));
        $this->assertFalse(webhook::is_signed($body, $good, 'whsec_other', $time));
        $this->assertFalse(webhook::is_signed($body, str_replace($time, $time + 1, $good), 'whsec_test', $time));
        foreach (['', 'v1=abc', "t=$time", "t=$time,v1=", "t=$time,v1=" . str_repeat('0', 64)] as $bad) {
            $this->assertFalse(webhook::is_signed($body, $bad, 'whsec_test', $time));
        }
    }

    /**
     * Several signatures, as when a secret is being changed, and parts this plugin does not know.
     */
    public function test_several_signatures(): void {
        $time = 1766224800;
        $body = '{"id":"evt_1"}';
        $good = 'v1=d1e7d53fc76be8934c351cd679e2ea15bf877b684acbf8cc23db157c623b8986';
        $other = 'v1=' . str_repeat('0', 64);
        foreach (["$good,$other", "$other,$good", " $other, $good", "v2=abc,$good,later", "$good,v0=abc"] as $several) {
            $this->assertTrue(webhook::is_signed($body, "t=$time,$several", 'whsec_test', $time), $several);
            $this->assertFalse(webhook::is_signed($body, "t=$time,$several", 'whsec_test', $time + 301), $several);
        }
        foreach (["$other,$other", str_replace('v1=', 'v2=', $good), "$other," . str_replace('v1=', 'v0=', $good)] as $bad) {
            $this->assertFalse(webhook::is_signed($body, "t=$time,$bad", 'whsec_test', $time), $bad);
        }
        $this->assertFalse(webhook::is_signed($body, $good, 'whsec_test', $time));
        $this->assertFalse(webhook::is_signed($body, "t=x,$good", 'whsec_test', $time));
    }

    /**
     * What the endpoint answers.
     */
    public function test_answers(): void {
        $body = '{"id":"evt_1","type":"webhook.test","data":{}}';
        // Without a secret nothing is believed, not even a message signed with nothing.
        $this->assertSame(403, webhook::handle($body, 't=' . time() . ',v1=' . hash_hmac('sha256', time() . ".$body", '')));
        set_config('webhooksecret', 'whsec_test', 'mod_guardvid');
        $this->assertSame(200, webhook::handle($body, $this->sign($body)));
        $this->assertSame(403, webhook::handle($body, $this->sign($body, time() - 1000)));
        $this->assertSame(403, webhook::handle($body, ''));
        $this->assertSame(400, webhook::handle('no', $this->sign('no')));
        foreach (['{"type":"lesson.completed"}', '{"type":"lesson.completed","data":{"student":{}}}'] as $odd) {
            $this->assertSame(200, webhook::handle($odd, $this->sign($odd)));
        }
    }

    /**
     * A finished video completes the activities the student opened, and no others.
     */
    public function test_lesson_completed(): void {
        global $DB;
        set_config('webhooksecret', 'whsec_test', 'mod_guardvid');
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $other = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $module = ['course' => $course->id, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionpercent' => 90];
        $opened = $this->getDataGenerator()->create_module('guardvid', $module);
        $notopened = $this->getDataGenerator()->create_module('guardvid', $module);
        $othervideo = $this->getDataGenerator()->create_module('guardvid', $module + ['videoid' => fake_api::OTHER_VIDEO]);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_guardvid');
        $generator->create_progress($opened, $student->id);
        $generator->create_progress($opened, $other->id);
        $generator->create_progress($othervideo, $student->id);

        $body = json_encode(['id' => 'evt_1', 'type' => 'lesson.completed', 'test' => false, 'data' => [
            'student' => ['viewerId' => viewer::id($student->id), 'viewerEmail' => null, 'name' => 'x'],
            'video' => ['id' => fake_api::VIDEO],
            'percent' => 91,
            'completedAt' => gmdate('Y-m-d\TH:i:s.000\Z'),
        ]]);
        // GuardVid can send the same event again.
        $this->assertSame(200, webhook::handle($body, $this->sign($body)));
        $this->assertSame(200, webhook::handle($body, $this->sign($body)));

        $completion = new \completion_info($course);
        $state = function ($guardvid, $user) use ($completion, $course) {
            $cm = get_fast_modinfo($course)->get_cm($guardvid->cmid);
            return (int) $completion->get_data($cm, false, $user->id)->completionstate;
        };
        $this->assertSame(COMPLETION_COMPLETE, $state($opened, $student));
        $this->assertSame(COMPLETION_INCOMPLETE, $state($opened, $other));
        $this->assertSame(COMPLETION_INCOMPLETE, $state($notopened, $student));
        $this->assertSame(COMPLETION_INCOMPLETE, $state($othervideo, $student));
        $this->assertSame(1, $DB->count_records('guardvid_progress', ['percent' => 91]));
    }
}
