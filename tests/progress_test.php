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

use mod_guardvid\completion\custom_completion;
use mod_guardvid\local\api;
use mod_guardvid\local\api_exception;
use mod_guardvid\local\progress;
use mod_guardvid\local\report;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Completion, grades, the report and the reset, from what GuardVid says.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_guardvid\local\progress
 * @covers     \mod_guardvid\local\report
 * @covers     \mod_guardvid\completion\custom_completion
 * @covers     \mod_guardvid\task\sync_progress
 */
#[CoversClass(\mod_guardvid\local\progress::class)]
#[CoversClass(\mod_guardvid\local\report::class)]
#[CoversClass(\mod_guardvid\completion\custom_completion::class)]
#[CoversClass(\mod_guardvid\task\sync_progress::class)]
final class progress_test extends \advanced_testcase {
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

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $guardvid;

    /**
     * Makes a course with one student who opened the video.
     *
     * @param array $module
     */
    private function prepare(array $module = []): void {
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['lastname' => 'B']);
        $this->guardvid = $this->getDataGenerator()->create_module('guardvid', $module + [
            'course' => $this->course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionpercent' => 80,
            'grade' => 10,
        ]);
        $this->opens($this->student);
    }

    /**
     * A student opens the video.
     *
     * @param \stdClass $student
     */
    private function opens(\stdClass $student): void {
        $this->getDataGenerator()->get_plugin_generator('mod_guardvid')->create_progress($this->guardvid, $student->id);
    }

    /**
     * Makes everybody due again, and runs the task.
     */
    private function sync(): void {
        global $DB;
        $DB->set_field('guardvid_progress', 'timechecked', 0);
        ob_start();
        (new task\sync_progress())->execute();
        ob_end_clean();
    }

    /**
     * The completion state of a student.
     *
     * @param \stdClass $student
     * @return int
     */
    private function state(\stdClass $student): int {
        $cm = get_fast_modinfo($this->course)->get_cm($this->guardvid->cmid);
        return (int) (new \completion_info($this->course))->get_data($cm, false, $student->id)->completionstate;
    }

    /**
     * The grade of a student.
     *
     * @param \stdClass $student
     * @return float|null
     */
    private function grade(\stdClass $student): ?float {
        $grades = grade_get_grades($this->course->id, 'mod', 'guardvid', $this->guardvid->id, $student->id);
        $grade = $grades->items[0]->grades[$student->id]->grade ?? null;
        return $grade === null ? null : (float) $grade;
    }

    /**
     * The task brings the percent, the grade and the tick.
     */
    public function test_sync(): void {
        $this->prepare();
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->opens($other);

        $this->sync();
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($this->student));
        $this->assertNull($this->grade($this->student));

        $this->api->watched($this->student->id, 79);
        $this->sync();
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($this->student));
        $this->assertEqualsWithDelta(7.9, $this->grade($this->student), 0.001);

        $this->api->watched($this->student->id, 80);
        $this->sync();
        $this->assertSame(COMPLETION_COMPLETE, $this->state($this->student));
        $this->assertEqualsWithDelta(8, $this->grade($this->student), 0.001);
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state($other));
        $this->assertNull($this->grade($other));

        // What was earned stays.
        $this->api->watched($this->student->id, 10);
        $this->sync();
        $this->assertSame(COMPLETION_COMPLETE, $this->state($this->student));
        $this->assertEqualsWithDelta(8, $this->grade($this->student), 0.001);
    }

    /**
     * Only people who can still be watching are asked about, each once per run.
     */
    public function test_sync_asks_little(): void {
        global $DB;
        $this->prepare();
        $second = $this->getDataGenerator()->create_module('guardvid', [
            'course' => $this->course->id, 'videoid' => fake_api::OTHER_VIDEO,
        ]);
        $this->getDataGenerator()->get_plugin_generator('mod_guardvid')->create_progress($second, $this->student->id);
        $this->api->watched($this->student->id, 100);
        $this->assertSame(1, progress::sync());
        $this->assertCount(1, $this->api->requests);
        $this->assertEqualsCanonicalizing(
            [fake_api::VIDEO, fake_api::OTHER_VIDEO],
            explode(',', $this->api->requests[0]->query['videoIds'])
        );

        // The pass ended and the last figures were read. The finished one was not asked about again before that.
        $DB->set_field('guardvid_progress', 'syncuntil', time() - 1);
        $this->assertSame(0, progress::sync());
        $this->assertSame(0, progress::sync(0));
    }

    /**
     * A key that stopped working fails the task, so that the administrator
     * sees it. One student GuardVid does not like does not stop the others.
     */
    public function test_sync_errors(): void {
        $this->prepare();
        $this->api->answers['GET /students/progress'] = [400, ['message' => 'odd']];
        $this->sync();
        $this->api->answers['GET /students/progress'] = [401, []];
        $this->expectException(api_exception::class);
        try {
            $this->sync();
        } finally {
            ob_end_clean();
        }
    }

    /**
     * After a reset the old watching does not count, the new one does.
     */
    public function test_reset(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->prepare();
        $this->api->watched($this->student->id, 100, time() - 10);
        $this->sync();
        $this->assertEqualsWithDelta(10, $this->grade($this->student), 0.001);

        $this->setAdminUser();
        $status = reset_course_userdata((object) [
            'id' => $this->course->id,
            'courseid' => $this->course->id,
            'reset_guardvid_progress' => 1,
            'reset_completion' => 1,
            'reset_start_date_old' => 0,
        ]);
        $this->assertContains(get_string('reset_progress', 'mod_guardvid'), array_column($status, 'item'));
        $this->assertSame(0, $DB->count_records('guardvid_progress'));
        $this->assertNull($this->grade($this->student));

        $this->opens($this->student);
        $this->sync();
        $this->assertNull($this->grade($this->student));
        $this->api->watched($this->student->id, 100, time() + 5);
        $this->sync();
        $this->assertSame(COMPLETION_COMPLETE, $this->state($this->student));
    }

    /**
     * The rule as the course page shows it.
     */
    public function test_rule(): void {
        $this->prepare();
        $cm = get_fast_modinfo($this->course)->get_cm($this->guardvid->cmid);
        $custom = new custom_completion($cm, $this->student->id);
        $this->assertSame(['completionpercent'], $custom->get_available_custom_rules());
        $this->assertStringContainsString('80%', $custom->get_custom_rule_description('completionpercent'));
        $this->assertSame(COMPLETION_INCOMPLETE, $custom->get_state('completionpercent'));
    }

    /**
     * Changing or deleting the activity.
     */
    public function test_change_and_delete(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->prepare();
        $this->api->watched($this->student->id, 50);
        $this->sync();

        $data = $DB->get_record('guardvid', ['id' => $this->guardvid->id]);
        $data->instance = $data->id;
        $data->grade = 100;
        $this->assertTrue(guardvid_update_instance($data));
        $this->assertEqualsWithDelta(50, $this->grade($this->student), 0.001);

        // Moodle 5.2 has a new way, and complains about the old one.
        if (method_exists('\\core_courseformat\\local\\cmactions', 'delete')) {
            \core_courseformat\formatactions::cm($this->guardvid->course)->delete($this->guardvid->cmid);
        } else {
            course_delete_module($this->guardvid->cmid);
        }
        $this->assertSame(0, $DB->count_records('guardvid'));
        $this->assertSame(0, $DB->count_records('guardvid_progress'));
        $this->assertFalse($DB->record_exists('grade_items', ['itemmodule' => 'guardvid']));
    }

    /**
     * The report has the students of the course, with the newest figures, and
     * nobody else.
     */
    public function test_report(): void {
        $this->prepare();
        $first = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['lastname' => 'A', 'firstname' => 'A']);
        $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $stranger = $this->getDataGenerator()->create_user();
        $person = function ($viewerid, $percent) {
            return [
                'student' => ['viewerId' => $viewerid, 'viewerEmail' => null, 'name' => 'x'],
                'percent' => $percent,
                'watchedSeconds' => 60,
                'lastWatchedAt' => '2026-12-20T10:00:00.000Z',
            ];
        };
        $pages = [
            1 => [$person(local\viewer::id($stranger->id), 99), $person('localhost:' . $first->id, 98), $person(null, 97)],
            2 => [$person(local\viewer::id($this->student->id), 42)],
        ];
        $this->api->answers['GET /videos/' . fake_api::VIDEO . '/students'] = function ($query) use ($pages) {
            return [200, ['data' => $pages[$query['page']] ?? [], 'total' => 4]];
        };
        $context = \context_module::instance($this->guardvid->cmid);
        $guardvid = $this->guardvid;
        $guardvid->timereset = 0;
        $report = new report($guardvid, $context);
        $this->assertNull($report->problem);
        $figures = array_map(function ($student) {
            return $student->percent;
        }, $report->students);
        $this->assertEqualsCanonicalizing([$first->id => 0, $this->student->id => 42], $figures);
        $this->assertCount(2, $figures);

        // Only one group.
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group->id, $first->id);
        $this->assertEquals([$first->id], array_keys((new report($guardvid, $context, $group->id))->students));

        // GuardVid is down: what Moodle knows is shown, with a note.
        $this->api->answers = [];
        $this->api->watched($this->student->id, 30);
        $this->sync();
        $report = new report($guardvid, $context);
        $this->assertNotNull($report->problem);
        $this->assertSame(30, $report->students[$this->student->id]->percent);
    }
}
