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

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * What the plugin keeps about people, and what it sends to GuardVid.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('guardvid_progress', [
            'userid' => 'privacy:metadata:progress:userid',
            'percent' => 'privacy:metadata:progress:percent',
            'watchedseconds' => 'privacy:metadata:progress:watchedseconds',
            'timelastwatched' => 'privacy:metadata:progress:timelastwatched',
        ], 'privacy:metadata:progress');
        $collection->add_external_location_link('guardvid', [
            'userid' => 'privacy:metadata:guardvid:userid',
            'fullname' => 'privacy:metadata:guardvid:fullname',
            'email' => 'privacy:metadata:guardvid:email',
            'watching' => 'privacy:metadata:guardvid:watching',
            'device' => 'privacy:metadata:guardvid:device',
        ], 'privacy:metadata:guardvid');
        return $collection;
    }

    /**
     * The activities with data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql(
            "SELECT ctx.id
               FROM {guardvid_progress} p
               JOIN {course_modules} cm ON cm.instance = p.guardvidid
               JOIN {modules} m ON m.id = cm.module AND m.name = 'guardvid'
               JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :level
              WHERE p.userid = :userid",
            ['level' => CONTEXT_MODULE, 'userid' => $userid]
        );
        return $list;
    }

    /**
     * The users with data in an activity.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $guardvidid = self::instance_of($userlist->get_context());
        if ($guardvidid) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {guardvid_progress} WHERE guardvidid = ?', [$guardvidid]);
        }
    }

    /**
     * Exports the data of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            $row = $DB->get_record('guardvid_progress', [
                'guardvidid' => self::instance_of($context),
                'userid' => $user->id,
            ]);
            if (!$row) {
                continue;
            }
            helper::export_context_files($context, $user);
            $data = helper::get_context_data($context, $user);
            $data->percent = $row->percent;
            $data->watchedseconds = $row->watchedseconds;
            $data->timelastwatched = $row->timelastwatched ? transform::datetime($row->timelastwatched) : null;
            writer::with_context($context)->export_data([], $data);
        }
    }

    /**
     * Deletes the data of all users of an activity.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $guardvidid = self::instance_of($context);
        if ($guardvidid) {
            $DB->delete_records('guardvid_progress', ['guardvidid' => $guardvidid]);
        }
    }

    /**
     * Deletes the data of one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            self::delete($context, [$contextlist->get_user()->id]);
        }
    }

    /**
     * Deletes the data of some users of an activity.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Deletes the data of users in one activity.
     *
     * @param \context $context
     * @param int[] $userids
     */
    private static function delete(\context $context, array $userids): void {
        global $DB;
        $guardvidid = self::instance_of($context);
        if ($guardvidid && $userids) {
            [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $DB->delete_records_select('guardvid_progress', "guardvidid = :id AND userid $in", ['id' => $guardvidid] + $params);
        }
    }

    /**
     * The activity of a context.
     *
     * @param \context $context
     * @return int 0 when it is not one of ours.
     */
    private static function instance_of(\context $context): int {
        if ($context->contextlevel != CONTEXT_MODULE) {
            return 0;
        }
        $cm = get_coursemodule_from_id('guardvid', $context->instanceid);
        return $cm ? (int) $cm->instance : 0;
    }
}
