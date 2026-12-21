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

global $CFG;
require_once($CFG->dirroot . '/mod/guardvid/tests/fixtures/fake_api.php');

use mod_guardvid\fake_api;
use mod_guardvid\local\api;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * The search of the activity form.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\external\search_videos
 */
#[CoversClass(\mod_guardvid\external\search_videos::class)]
final class search_videos_test extends \advanced_testcase {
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
     * A teacher finds videos. Titles are only text.
     */
    public function test_search(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $this->api->answers['GET /videos'] = [200, ['data' => [
            ['id' => fake_api::VIDEO, 'title' => 'Lesson <script>1</script>', 'status' => 'ready', 'duration' => 3725],
            ['id' => fake_api::OTHER_VIDEO, 'title' => 'New', 'status' => 'processing', 'duration' => null],
            ['id' => '123e4567-e89b-12d3-a456-426614174002', 'title' => 'Broken', 'status' => 'failed'],
            ['id' => 'odd', 'title' => 'Odd', 'status' => 'ready'],
        ]]];
        $found = search_videos::execute($course->id, ' les & 1 ');
        $found = search_videos::clean_returnvalue(search_videos::execute_returns(), $found);
        $this->assertSame([
            ['id' => fake_api::VIDEO, 'title' => 'Lesson 1', 'ready' => true, 'duration' => '1:02:05'],
            ['id' => fake_api::OTHER_VIDEO, 'title' => 'New', 'ready' => false, 'duration' => ''],
        ], $found);
        $this->assertSame('les & 1', $this->api->requests[0]->query['search']);
    }

    /**
     * Nobody else sees the videos of the account.
     */
    public function test_not_for_others(): void {
        $course = $this->getDataGenerator()->create_course();
        $theirs = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $helper = $this->getDataGenerator()->create_and_enrol($course, 'teacher');
        $teacher = $this->getDataGenerator()->create_and_enrol($theirs, 'editingteacher');
        foreach ([$student, $helper, $teacher] as $user) {
            $this->setUser($user);
            try {
                search_videos::execute($course->id);
                $this->fail('The list was open');
            } catch (\moodle_exception $e) {
                $this->assertSame([], $this->api->requests);
            }
        }
    }
}
