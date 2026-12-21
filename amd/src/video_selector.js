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

/**
 * Searches videos for the field "Video" of the activity form.
 *
 * @module     mod_guardvid/video_selector
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {get_string as getString} from 'core/str';

/**
 * Asks the server.
 *
 * @param {String} selector The field.
 * @param {String} query What was typed.
 * @param {Function} success
 * @param {Function} failure
 */
export const transport = async(selector, query, success, failure) => {
    try {
        const [videos, preparing] = await Promise.all([
            Ajax.call([{
                methodname: 'mod_guardvid_search_videos',
                args: {courseid: document.querySelector(selector).dataset.courseid, search: query},
            }])[0],
            getString('video_preparing', 'mod_guardvid'),
        ]);
        success(videos.map((video) => ({...video, note: video.ready ? video.duration : preparing})));
    } catch (error) {
        failure(error);
    }
};

/**
 * Turns the answer into lines of the list.
 *
 * @param {String} selector The field.
 * @param {Array} videos
 * @returns {Array}
 */
export const processResults = (selector, videos) => videos.map(({id, title, note}) => {
    // The list shows HTML, and a title is only text.
    const label = document.createElement('span');
    label.textContent = note ? `${title} (${note})` : title;
    return {value: id, label: label.innerHTML};
});
