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
use mod_guardvid\local\pass;
use mod_guardvid\local\player;
use mod_guardvid\local\refusal;
use mod_guardvid\local\viewer;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Who gets a viewing pass, and what is in it.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\local\pass
 * @covers     \mod_guardvid\local\access
 * @covers     \mod_guardvid\local\viewer
 * @covers     \mod_guardvid\local\player
 */
#[CoversClass(\mod_guardvid\local\pass::class)]
#[CoversClass(\mod_guardvid\local\access::class)]
#[CoversClass(\mod_guardvid\local\viewer::class)]
#[CoversClass(\mod_guardvid\local\player::class)]
final class pass_test extends \advanced_testcase {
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
     * Asks for a pass as the current user, like pass.php does.
     *
     * @param \stdClass $guardvid
     * @param string $videoid
     * @param string|null $sesskey
     * @return array|int The answer, or the status of the refusal.
     */
    private function ask(\stdClass $guardvid, string $videoid = fake_api::VIDEO, ?string $sesskey = null) {
        global $PAGE;
        // Each request has its own page.
        $PAGE = new \moodle_page();
        try {
            return (new pass($guardvid->cmid, $videoid, $sesskey ?? sesskey()))->create();
        } catch (refusal $e) {
            $this->assertNotSame('', $e->getMessage());
            $this->assertStringNotContainsString('secretkey', $e->getMessage());
            return $e->status;
        }
    }

    /**
     * How many passes GuardVid was asked for.
     *
     * @return int
     */
    private function passes(): int {
        return count(array_filter($this->api->requests, function ($request) {
            return $request->method === 'POST';
        }));
    }

    /**
     * A student gets GuardVid's answer as it is. The username comes from Moodle.
     */
    public function test_student(): void {
        global $DB, $CFG;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'firstname' => 'سارة', 'lastname' => 'علي', 'email' => 'sara@example.com',
        ]);
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id, 'passlength' => 90 * MINSECS]);
        $this->setUser($student);
        $events = $this->redirectEvents();

        $answer = $this->ask($guardvid);
        $this->assertSame('pass-1', $answer['tokenId']);
        $this->assertArrayHasKey('playerUrl', $answer);
        $this->assertSame([
            'allowedDomain' => 'https://' . parse_url($CFG->wwwroot, PHP_URL_HOST),
            'expiresInMinutes' => 90,
            'viewerId' => viewer::id($student->id),
            'viewerName' => $student->username,
            'viewerEmail' => 'sara@example.com',
        ], $this->api->requests[0]->body);
        $this->assertSame((int) $student->id, viewer::user_id(viewer::id($student->id)));
        $this->assertInstanceOf(event\pass_created::class, $events->get_events()[0]);

        // From now on GuardVid is asked what this student watched.
        $row = $DB->get_record('guardvid_progress', ['guardvidid' => $guardvid->id, 'userid' => $student->id]);
        $this->assertGreaterThan(time() + 90 * MINSECS, $row->syncuntil);
        $this->ask($guardvid);
        $this->assertSame(1, $DB->count_records('guardvid_progress'));
    }

    /**
     * Visitors, guests, strangers and people whose enrolment ended get nothing.
     */
    public function test_not_enrolled(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $stranger = $this->getDataGenerator()->create_user();
        $suspended = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($suspended->id, $course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);

        $this->setUser(null);
        $this->assertSame(401, $this->ask($guardvid, fake_api::VIDEO, 'x'));
        foreach ([$stranger, $suspended] as $user) {
            $this->setUser($user);
            $this->assertSame(403, $this->ask($guardvid));
        }

        // Also when the course lets guests in to look around.
        $DB->set_field('enrol', 'status', ENROL_INSTANCE_ENABLED, ['courseid' => $course->id, 'enrol' => 'guest']);
        $this->setUser($stranger);
        $this->assertSame(403, $this->ask($guardvid));
        $this->setGuestUser();
        $this->assertSame(403, $this->ask($guardvid));
        $this->assertSame(0, $this->passes());
    }

    /**
     * The page, the session key and the video must be the right ones.
     */
    public function test_wrong_request(): void {
        $course = $this->getDataGenerator()->create_course();
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));

        $this->assertSame(403, $this->ask($guardvid, fake_api::VIDEO, 'wrong'));
        $this->assertSame(403, $this->ask($guardvid, fake_api::OTHER_VIDEO));
        $this->assertSame(403, $this->ask($guardvid, ''));
        $this->assertSame(404, $this->ask($page));
        $this->assertSame(404, $this->ask((object) ['cmid' => 0]));
        $this->assertSame(0, $this->passes());
        $this->assertIsArray($this->ask($guardvid));
    }

    /**
     * A hidden activity, a restriction, and a role without the capability.
     */
    public function test_activity_closed(): void {
        global $CFG, $DB;
        $CFG->enableavailability = true;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $hidden = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id, 'visible' => 0]);
        $tomorrow = json_encode([
            'op' => '&',
            'showc' => [true],
            'c' => [['type' => 'date', 'd' => '>=', 't' => time() + DAYSECS]],
        ]);
        $later = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id, 'availability' => $tomorrow]);
        $open = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);

        $this->setUser($student);
        $this->assertSame(403, $this->ask($hidden));
        $this->assertSame(403, $this->ask($later));
        $this->assertIsArray($this->ask($open));
        $this->setUser($teacher);
        $this->assertIsArray($this->ask($hidden));
        $this->assertIsArray($this->ask($later));

        $role = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/guardvid:view', CAP_PROHIBIT, $role, \context_module::instance($open->cmid)->id);
        $this->setUser($student);
        $this->assertSame(403, $this->ask($open));
    }

    /**
     * Teachers watch under their own name, and nobody follows what they watch.
     * The same for an administrator who is logged in as a student.
     */
    public function test_staff(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);

        $this->setUser($teacher);
        $this->assertIsArray($this->ask($guardvid));
        $this->setAdminUser();
        $this->assertIsArray($this->ask($guardvid));
        \core\session\manager::loginas($student->id, \context_system::instance());
        $this->assertIsArray($this->ask($guardvid));
        $this->assertSame(viewer::id(get_admin()->id), end($this->api->requests)->body['viewerId']);
        $followed = $DB->get_records_sql('SELECT u.id, u.username FROM {guardvid_progress} p JOIN {user} u ON u.id = p.userid');
        $this->assertEquals([], $followed);
    }

    /**
     * Staff read the reason, students a text that helps them.
     */
    public function test_guardvid_refuses(): void {
        $course = $this->getDataGenerator()->create_course();
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $this->api->answers['POST /videos/' . fake_api::VIDEO . '/embed-token'] = [403, ['message' => 'Plan ended']];
        foreach (['student' => false, 'editingteacher' => true] as $role => $sees) {
            $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
            try {
                (new pass($guardvid->cmid, fake_api::VIDEO, sesskey()))->create();
                $this->fail('There is no pass');
            } catch (refusal $e) {
                $this->assertSame(502, $e->status);
                $this->assertSame($sees, strpos($e->getMessage(), 'Plan ended') !== false);
            }
        }
        // Too many requests at once: the student is told to try again.
        foreach ([429, 503] as $status) {
            $this->api->answers['POST /videos/' . fake_api::VIDEO . '/embed-token'] = [$status, '<html>'];
            $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
            try {
                (new pass($guardvid->cmid, fake_api::VIDEO, sesskey()))->create();
                $this->fail('There is no pass');
            } catch (refusal $e) {
                $this->assertSame(get_string('refusal_toomany', 'mod_guardvid'), $e->getMessage());
            }
        }
    }

    /**
     * One student cannot ask without end.
     */
    public function test_too_many(): void {
        $course = $this->getDataGenerator()->create_course();
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $refused = false;
        // Twice the limit: a new minute can begin during the test.
        for ($i = 0; $i < 2 * pass::PER_MINUTE + 1 && !$refused; $i++) {
            $refused = $this->ask($guardvid) === 429;
        }
        $this->assertTrue($refused);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->assertIsArray($this->ask($guardvid));
    }

    /**
     * Ids of other sites and broken ones are nobody here. A strange email is left out.
     */
    public function test_viewer(): void {
        foreach ([null, 5, '5', 'moodle-000000000000:5', viewer::id(5) . 'x', viewer::id(0), ''] as $id) {
            $this->assertNull(viewer::user_id($id));
        }
        $user = $this->getDataGenerator()->create_user(['email' => 'admin@localhost', 'username' => str_repeat('u', 90)]);
        $fields = viewer::fields($user);
        $this->assertArrayNotHasKey('viewerEmail', $fields);
        $this->assertSame(50, \core_text::strlen($fields['viewerName']));
    }

    /**
     * What people can change in their own profile changes nothing on the picture.
     */
    public function test_viewer_keeps_the_username(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user(['username' => 'sara.ali', 'firstname' => 'Sara', 'lastname' => 'Ali']);
        $before = viewer::fields($user);
        $this->assertSame('sara.ali', $before['viewerName']);
        $DB->update_record('user', (object) [
            'id' => $user->id, 'firstname' => 'Someone', 'lastname' => 'Else', 'email' => 'else@example.com',
        ]);
        $after = viewer::fields($DB->get_record('user', ['id' => $user->id]));
        $this->assertSame($before['viewerName'], $after['viewerName']);
        $this->assertSame($before['viewerId'], $after['viewerId']);
    }

    /**
     * The page has no key in it, and the player speaks the language of the page.
     */
    public function test_player(): void {
        $course = $this->getDataGenerator()->create_course();
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $cm = get_fast_modinfo($course)->get_cm($guardvid->cmid);
        $html = player::render($guardvid, $cm);
        $this->assertStringNotContainsString('secretkey', $html);
        $this->assertStringContainsString('sesskey=' . sesskey() . '&video=', player::endpoint($cm));
        $this->assertSame('en', player::language());
        set_config('language', 'ar', 'mod_guardvid');
        $this->assertSame('ar', player::language());
        $this->assertStringContainsString('تسجيل الدخول', player::text('refusal_login'));
    }
}
