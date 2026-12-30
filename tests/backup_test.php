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
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Backup, restore and duplicate.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_guardvid_activity_structure_step
 * @covers     \restore_guardvid_activity_structure_step
 */
#[CoversClass(\backup_guardvid_activity_structure_step::class)]
#[CoversClass(\restore_guardvid_activity_structure_step::class)]
final class backup_test extends \advanced_testcase {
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
     * Copies a course with its students.
     */
    public function test_backup_and_restore(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $first = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id, 'name' => 'First']);
        $this->getDataGenerator()->create_module('guardvid', [
            'course' => $course->id,
            'name' => 'Second',
            'intro' => "See $CFG->wwwroot/mod/guardvid/view.php?id=$first->cmid",
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionpercent' => 75,
            'grade' => 20,
            'passlength' => 7200,
        ]);
        $this->getDataGenerator()->get_plugin_generator('mod_guardvid')->create_progress($first, $student->id, 60);
        set_config('backup_general_users', 1, 'backup');

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $id = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $newid = \restore_dbops::create_new_course('Copy', 'copy', $course->category);
        $rc = new \restore_controller(
            $id,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $fields = 'name, id, videoid, videotitle, intro, completionpercent, grade, passlength';
        $copies = $DB->get_records('guardvid', ['course' => $newid], '', $fields);
        $this->assertCount(2, $copies);
        $this->assertSame(fake_api::VIDEO, $copies['First']->videoid);
        $this->assertSame('Lesson 1', $copies['First']->videotitle);
        $second = $copies['Second'];
        $this->assertEquals([75, 20, 7200], [$second->completionpercent, $second->grade, $second->passlength]);
        $cm = get_coursemodule_from_instance('guardvid', $copies['First']->id);
        $this->assertStringEndsWith("/mod/guardvid/view.php?id=$cm->id", $copies['Second']->intro);
        $progress = $DB->get_record('guardvid_progress', ['guardvidid' => $copies['First']->id]);
        $this->assertEquals([$student->id, 60], [$progress->userid, $progress->percent]);
    }

    /**
     * A duplicate has the video and no students.
     */
    public function test_duplicate(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $guardvid = $this->getDataGenerator()->create_module('guardvid', ['course' => $course->id]);
        $this->getDataGenerator()->get_plugin_generator('mod_guardvid')->create_progress($guardvid, $student->id, 60);
        // Moodle 5.2 has a new way, and complains about the old one.
        $copy = method_exists('\\core_courseformat\\local\\cmactions', 'duplicate')
            ? \core_courseformat\formatactions::cm($course->id)->duplicate($guardvid->cmid)
            : duplicate_module($course, get_fast_modinfo($course)->get_cm($guardvid->cmid));
        $this->assertSame(fake_api::VIDEO, $DB->get_field('guardvid', 'videoid', ['id' => $copy->instance]));
        $this->assertSame(1, $DB->count_records('guardvid_progress'));
    }
}
