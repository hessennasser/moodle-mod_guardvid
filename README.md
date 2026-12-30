# GuardVid video for Moodle

Adds an activity, "GuardVid video", that shows a protected video from your GuardVid account in a course. Only people in the course can watch it, and their username moves on the picture while they watch. The activity can be completed, and graded, by how much of the video the student watched.

It works with Moodle 4.1 to 5.3. The licence is GPL v3 or later.

To install it, see [INSTALL.md](INSTALL.md).

## For teachers

### Add a video

1. Open the course and turn on **Edit mode**.
2. Press **Add an activity or resource** and choose **GuardVid video**.
3. Write a name.
4. In **Video**, type a part of the title and choose the video. The list comes from the GuardVid account of the site. Upload new videos in GuardVid itself.
5. Press **Save and display**. You see the video as a student sees it, with your own username on it.

### Settings you can change

| Setting | What it does |
|---|---|
| Length of a viewing pass | How long a student can watch before they must reload the page. Choose longer than the video, with time for pauses. The normal value is 4 hours |
| Grade | Choose **Point** to put the watched percent in the gradebook. With a maximum of 10, a student who watched 80% gets 8. The normal value is no grade |
| Completion: student must watch at least N% | The activity is complete when the student watched this much. 90 is a good number |

The percent counts the parts the student really played. Playing a part twice counts once. A part the student jumped over does not count.

The tick and the grade come a few minutes after the student watched, not at once.

### See who watched

Open the activity and press **Who watched**. You see the students of the course, the percent each one watched, for how long, and when they watched last. In a course with separate groups you see your own groups.

### Good to know

- **The same video in two courses.** GuardVid counts per student and video. A student who watched it in one course has the same percent when they open it in the other.
- **You replace the video of an activity.** What students already earned stays.
- **You reset the course.** What students watched is deleted from Moodle, and watching before the reset does not count. When a student of the old course watches the same video again after the reset, GuardVid reports everything they ever watched of it.
- **You copy or restore a course.** The activity keeps its video. On another Moodle site it plays only if that site uses the same GuardVid account.
- **The Moodle app.** The app does not play this activity. The student opens it in the browser.

## Who can watch

Someone gets the video only when all of this is true:

- They are logged in with their own account. Guests cannot watch.
- They are enrolled in the course, and the enrolment is active. Managers can watch without it.
- The activity is visible to them, and its restrictions (date, group, grade and so on) allow them in.
- Their role has the capability `mod/guardvid:view`.

Moodle checks this again for every viewing pass, not only when the page opens.

The plugin does not stop screen recording. The username on the picture shows whose screen was recorded. It is the username and not the name, because people can change their own name in their profile.

## Privacy

When someone opens a video, Moodle sends GuardVid their username, their email address, and their user number with a code for the site. While the video plays, the browser sends GuardVid which parts were played, and GuardVid sees the address (IP) and the browser. Moodle keeps the percent, the time watched and the last date for each student.

Moodle's privacy tools export and delete what Moodle keeps. They do not delete what GuardVid has. Ask GuardVid for that.
