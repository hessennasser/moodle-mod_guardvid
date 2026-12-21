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

namespace mod_guardvid\privacy;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/guardvid/tests/fixtures/fake_api.php');

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_guardvid\fake_api;
use mod_guardvid\local\api;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * What the plugin knows about people.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\privacy\provider
 */
#[CoversClass(\mod_guardvid\privacy\provider::class)]
final class provider_test extends \advanced_testcase {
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
     * Two students who watched one video, and one of them another.
     *
     * @return array The two contexts and the two students.
     */
    private function prepare(): array {
        $course = $this->getDataGenerator()->create_course();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_guardvid');
        $students = [
            $this->getDataGenerator()->create_and_enrol($course, 'student'),
            $this->getDataGenerator()->create_and_enrol($course, 'student'),
        ];
        $first = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $second = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $generator->create_progress($first, $students[0]->id, 60);
        $generator->create_progress($first, $students[1]->id, 70);
        $generator->create_progress($second, $students[0]->id, 80);
        return [\context_module::instance($first->cmid), \context_module::instance($second->cmid), ...$students];
    }

    /**
     * Says what is kept and what is sent to GuardVid, with texts that exist.
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('mod_guardvid'))->get_collection();
        $this->assertCount(2, $items);
        foreach ($items as $item) {
            foreach (array_merge([$item->get_summary()], $item->get_privacy_fields()) as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'mod_guardvid'), $string);
            }
        }
    }

    /**
     * Finds and exports the data of one person.
     */
    public function test_export(): void {
        [$first, $second, $sara, $omar] = $this->prepare();
        $contexts = provider::get_contexts_for_userid($sara->id)->get_contextids();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $contexts);
        $this->assertEquals([$first->id], provider::get_contexts_for_userid($omar->id)->get_contextids());
        $userlist = new userlist($first, 'mod_guardvid');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$sara->id, $omar->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($sara, 'mod_guardvid', [$first->id]));
        $this->assertEquals(60, writer::with_context($first)->get_data([])->percent);
    }

    /**
     * Deletes one person, some people, or everybody.
     */
    public function test_delete(): void {
        global $DB;
        [$first, $second, $sara, $omar] = $this->prepare();
        provider::delete_data_for_user(new approved_contextlist($sara, 'mod_guardvid', [$first->id]));
        $this->assertEqualsCanonicalizing([70, 80], $DB->get_fieldset_select('guardvid_progress', 'percent', ''));
        provider::delete_data_for_users(new approved_userlist($first, 'mod_guardvid', [$sara->id, $omar->id]));
        $this->assertEquals([80], $DB->get_fieldset_select('guardvid_progress', 'percent', ''));
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame(1, $DB->count_records('guardvid_progress'));
        provider::delete_data_for_all_users_in_context($second);
        $this->assertSame(0, $DB->count_records('guardvid_progress'));
    }
}
