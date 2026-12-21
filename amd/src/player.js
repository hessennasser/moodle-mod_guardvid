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
 * Starts the GuardVid player of the page.
 *
 * @module     mod_guardvid/player
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Loads the player's own file. It is not an AMD module: it sets window.GuardVideoPlayer.
 *
 * @param {String} url
 * @returns {Promise}
 */
const load = (url) => new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = url;
    script.onload = resolve;
    script.onerror = reject;
    document.head.append(script);
});

/**
 * Starts the player in its box.
 *
 * @param {String} id The id of the box.
 */
export const init = async(id) => {
    const box = document.getElementById(id);
    const settings = JSON.parse(box.dataset.guardvidOptions);
    try {
        await load(settings.script);
        window.GuardVideoPlayer.createInElement(box, settings.video, {
            embedTokenEndpoint: settings.endpoint,
            apiBaseUrl: settings.api,
            forensicWatermark: true,
            lang: settings.lang,
            branding: {showBadge: false, ...(settings.color ? {accentColor: settings.color} : {})},
        });
    } catch (error) {
        window.console.error(error);
        document.querySelector(`[data-guardvid-help="${id}"]`).hidden = false;
    }
};
