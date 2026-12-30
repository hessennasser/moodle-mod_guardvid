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

/**
 * English texts.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apikey'] = 'API key';
$string['apikey_desc'] = 'From your GuardVid account, under API keys. The key needs the permissions videos.read, videos.stream and students.read, and webhooks.write for the button that connects the webhook. Teachers and students never see it.';
$string['apiurl'] = 'API address';
$string['apiurl_desc'] = 'Change it only if GuardVid support asks you to.';
$string['cachedef_passes'] = 'How many viewing passes each user asked for';
$string['check'] = 'Check connection';
$string['check_back'] = 'Back to the settings';
$string['check_ok'] = 'it works.';
$string['check_students_read'] = 'What students watched';
$string['check_videos_read'] = 'List of videos';
$string['check_videos_stream'] = 'Viewing passes';
$string['color'] = 'Colour';
$string['color_desc'] = 'The colour of the bar and the buttons of the player. Empty for the normal one.';
$string['completiondetail_percent'] = 'Watch at least {$a}% of the video';
$string['completionpercent'] = 'Student must watch at least';
$string['completionpercent_help'] = 'GuardVid counts the parts of the video the student really played. Playing the same part twice counts once, and jumping over a part does not count it.

90% is a good choice: few people watch the last seconds. The tick can appear a few minutes after the student watched.';
$string['completionpercent_value'] = 'Percent of the video';
$string['completionpercent_wrong'] = 'Write a number from 1 to 100.';
$string['error_address'] = 'The API address in the settings must start with https://. With any other address, somebody on the way could read your API key, so nothing is sent to GuardVid and no video plays. Correct it, or leave it empty to use the usual address.';
$string['error_badkey'] = 'GuardVid does not know this API key, or it ended. Copy it again from your GuardVid account, or make a new one.';
$string['error_keymode'] = 'This API key cannot do this. A test key (gv_test_) works only with test videos and cannot connect the webhook. A live key works only with live videos. An administrator can change the key in the settings.';
$string['error_nokey'] = 'The site has no GuardVid API key yet. An administrator adds it in Site administration, Plugins, Activity modules, GuardVid video.';
$string['error_notfound'] = 'This is not in the GuardVid account of this site. Was the video deleted?';
$string['error_refused'] = 'GuardVid refused: {$a}';
$string['error_toomany'] = 'GuardVid received too many requests. Wait a minute and try again.';
$string['error_unreachable'] = 'Your site could not reach GuardVid. Try again. If it stays, ask your hosting company whether the server can open https://api.guardvid.com.';
$string['event_pass_created'] = 'Viewing pass created';
$string['event_report_viewed'] = 'Report of who watched viewed';
$string['grade'] = 'Grade';
$string['grade_help'] = 'Choose Point to send the watched percent to the gradebook. With a maximum grade of 10, a student who watched 80% gets 8. Choose None for no grade.';
$string['grade_noscale'] = 'A scale cannot show a percent. Choose Point or None.';
$string['guardvid:addinstance'] = 'Add a GuardVid video, and see the list of videos of the account';
$string['guardvid:view'] = 'Watch a GuardVid video';
$string['guardvid:viewreport'] = 'See who watched and how much';
$string['language'] = 'Language of the player';
$string['language_auto'] = 'The language of the page';
$string['language_desc'] = 'The player speaks English and Arabic. On a page in any other language it speaks English.';
$string['modulename'] = 'GuardVid video';
$string['modulename_help'] = 'Shows a protected video from your GuardVid account. Only people in the course can watch it, and their username moves on the picture while they watch.

The activity can be completed, and graded, by how much of the video the student watched.';
$string['modulenameplural'] = 'GuardVid videos';
$string['noscript'] = 'Turn on JavaScript in your browser to watch this video.';
$string['passlength'] = 'Length of a viewing pass';
$string['passlength_desc'] = 'For new activities. Teachers can change it in each activity.';
$string['passlength_help'] = 'Each time a student opens the page they get a pass for this video. When it ends, the video stops and they reload the page to go on. Choose a time longer than the video, with time for pauses.';
$string['passlength_wrong'] = 'Choose a time from 1 minute to 30 days.';
$string['pluginadministration'] = 'GuardVid video administration';
$string['pluginname'] = 'GuardVid video';
$string['privacy:metadata:guardvid'] = 'GuardVid plays the video. It needs to know who watches, to show their username on the picture, to trace a leaked copy, and to count what they watched. Deleting data in Moodle does not delete it at GuardVid: ask GuardVid for that.';
$string['privacy:metadata:guardvid:device'] = 'The address (IP), browser and system of the device that plays the video. The player sends them to GuardVid directly.';
$string['privacy:metadata:guardvid:email'] = 'The email address of the person who watches.';
$string['privacy:metadata:guardvid:userid'] = 'The number of the person in this Moodle, together with a code for this site.';
$string['privacy:metadata:guardvid:username'] = 'The username of the person who watches. It is shown on the picture.';
$string['privacy:metadata:guardvid:watching'] = 'Which parts of the video were played, and when. The player sends them to GuardVid directly.';
$string['privacy:metadata:progress'] = 'How much of each video a student watched.';
$string['privacy:metadata:progress:percent'] = 'The percent of the video that was watched.';
$string['privacy:metadata:progress:timelastwatched'] = 'When the student watched last.';
$string['privacy:metadata:progress:userid'] = 'The student.';
$string['privacy:metadata:progress:watchedseconds'] = 'How long the student watched, in seconds.';
$string['refusal_denied'] = 'You cannot watch this video now. Go back to the course page to see why.';
$string['refusal_login'] = 'Please log in with your own account to watch this video.';
$string['refusal_notenrolled'] = 'This video is for people enrolled in the course.';
$string['refusal_reload'] = 'This page was open for a long time. Please reload it to watch.';
$string['refusal_toomany'] = 'Too many attempts. Please wait a minute, then reload the page.';
$string['refusal_unavailable'] = 'This video cannot be played right now. Please tell your teacher.';
$string['report'] = 'Who watched';
$string['report_empty'] = 'No students are enrolled yet.';
$string['report_last'] = 'Watched last';
$string['report_note'] = 'The figures come from GuardVid, about half a minute after watching. They are for the video: what a student watched of it in another course of this site counts here too.';
$string['report_old'] = 'The newest figures could not be read, so these can be old. {$a}';
$string['report_time'] = 'Time watched';
$string['report_watched'] = 'Part of the video';
$string['reset_progress'] = 'Delete what students watched';
$string['settings_connection'] = 'Connection to GuardVid';
$string['settings_connection_desc'] = 'Save the key first, then check the connection.';
$string['settings_player'] = 'Player';
$string['task_sync'] = 'Read from GuardVid how much students watched';
$string['video'] = 'Video';
$string['video_help'] = 'Type a part of the title to search the videos of the GuardVid account. Upload new videos in GuardVid itself.';
$string['video_none'] = 'No video chosen';
$string['video_preparing'] = 'being prepared';
$string['video_search'] = 'Search by title';
$string['webhook'] = 'Completion right away';
$string['webhook_again'] = 'Connect again';
$string['webhook_connect'] = 'Connect';
$string['webhook_connected'] = 'GuardVid will tell this site as soon as a student finishes a video.';
$string['webhook_off'] = 'Without this, Moodle asks GuardVid every few minutes what students watched, and that is enough. With it, GuardVid tells Moodle as soon as a student has watched 90% of a video. Your site must open with https from anywhere. GuardVid will send to: {$a}';
$string['webhook_on'] = 'GuardVid tells this site as soon as a student has watched 90% of a video. It sends to: {$a}';
$string['webhooksecret'] = 'Webhook secret';
$string['webhooksecret_desc'] = 'The button Connect, on the page Check connection, fills this by itself. If you made the webhook yourself, with the event lesson.completed and the address {$a}, paste its secret here.';
