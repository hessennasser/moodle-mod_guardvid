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
 * Makes the viewing pass of the person who opened the activity.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pass {
    /** @var int Passes one user can ask for in a minute. */
    const PER_MINUTE = 30;

    /** @var int The longest a pass can last, in seconds: 30 days. */
    const MAX_LENGTH = 30 * DAYSECS;

    /** @var \stdClass The activity. */
    private $guardvid;

    /** @var \cm_info The course module. */
    private $cm;

    /** @var \context_module */
    private $context;

    /**
     * Checks that the current user may have a pass, all over again: the page
     * can be open since before they lost access.
     *
     * @param int $cmid The course module.
     * @param string $videoid The video the player asks for.
     * @param string $sesskey
     */
    public function __construct(int $cmid, string $videoid, string $sesskey) {
        global $DB;
        if (!isloggedin()) {
            throw new refusal(player::text('refusal_login'), 401);
        }
        if (!confirm_sesskey($sesskey)) {
            throw new refusal(player::text('refusal_reload'), 403);
        }
        try {
            [$course, $this->cm] = get_course_and_cm_from_cmid($cmid, 'guardvid');
        } catch (\moodle_exception $e) {
            throw new refusal(player::text('refusal_unavailable'), 404);
        }
        try {
            // Login, enrolment, visibility and the availability restrictions.
            require_login($course, false, $this->cm, false, true);
        } catch (\moodle_exception $e) {
            throw new refusal(player::text('refusal_denied'), 403);
        }
        $this->context = \context_module::instance($this->cm->id);
        if ($reason = access::refusal($this->context)) {
            throw new refusal(player::text($reason), 403);
        }
        $this->guardvid = $DB->get_record('guardvid', ['id' => $this->cm->instance], '*', MUST_EXIST);
        if (strtolower($videoid) !== $this->guardvid->videoid) {
            // The teacher chose another video since the page was opened.
            throw new refusal(player::text('refusal_reload'), 403);
        }
        $this->count();
    }

    /**
     * Makes the pass.
     *
     * @return array GuardVid's answer, for the player.
     */
    public function create(): array {
        global $CFG;
        // When an admin is logged in as a student, the admin is the one watching.
        $user = \core\session\manager::get_realuser();
        $length = min(self::MAX_LENGTH, max(MINSECS, (int) $this->guardvid->passlength));
        $site = parse_url($CFG->wwwroot);
        try {
            $answer = api::instance()->create_pass($this->guardvid->videoid, [
                'allowedDomain' => $site['scheme'] . '://' . $site['host'],
                'expiresInMinutes' => (int) ceil($length / MINSECS),
            ] + viewer::fields($user));
        } catch (api_exception $e) {
            // Staff see the real reason, students a text that helps them.
            if (has_capability('mod/guardvid:addinstance', $this->context)) {
                $message = $e->getMessage();
            } else {
                $message = player::text($e->is_busy() ? 'refusal_toomany' : 'refusal_unavailable');
            }
            throw new refusal($message, 502);
        }

        progress::expect($this->guardvid, $this->context, $user->id, time() + $length);
        \mod_guardvid\event\pass_created::create([
            'objectid' => $this->guardvid->id,
            'context' => $this->context,
        ])->trigger();
        return $answer;
    }

    /**
     * Counts the requests of a user, so that one person cannot use up the
     * requests GuardVid allows the whole site.
     */
    private function count(): void {
        global $USER;
        $cache = \cache::make('mod_guardvid', 'passes');
        $key = $USER->id . '_' . intdiv(time(), MINSECS);
        $count = (int) $cache->get($key) + 1;
        $cache->set($key, $count);
        if ($count > self::PER_MINUTE) {
            throw new refusal(player::text('refusal_toomany'), 429);
        }
    }
}
