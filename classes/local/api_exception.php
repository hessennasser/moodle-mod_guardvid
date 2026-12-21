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
 * GuardVid refused a request, or could not be reached.
 *
 * The message is for staff. It never has the API key or a viewing pass in it.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /** @var int The HTTP status, 0 when there was no answer. */
    public $status;

    /** @var string GuardVid's own name for the error, empty when it gave none. */
    public $apicode;

    /**
     * Makes the exception.
     *
     * @param string $errorcode A string of this plugin.
     * @param int $status The HTTP status, 0 when there was no answer.
     * @param string $apicode GuardVid's own name for the error.
     * @param mixed $a What to put in the string.
     */
    public function __construct(string $errorcode, int $status = 0, string $apicode = '', $a = null) {
        $this->status = $status;
        $this->apicode = $apicode;
        parent::__construct($errorcode, 'mod_guardvid', '', $a);
    }

    /**
     * Whether GuardVid got too many requests, and the same one can work a little later.
     *
     * @return bool
     */
    public function is_busy(): bool {
        return $this->status === 429 || $this->status === 503;
    }

    /**
     * Whether asking again for something else would fail too: the key is
     * refused, the limit is reached, or GuardVid does not answer.
     *
     * @return bool
     */
    public function stops_everything(): bool {
        // A test key with a live video, or the reverse: other videos can still work.
        if ($this->apicode === 'API_KEY_MODE') {
            return false;
        }
        return in_array($this->status, [0, 401, 403, 429]) || $this->status >= 500;
    }
}
