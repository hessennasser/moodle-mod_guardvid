# Install GuardVid video

For the administrator of the Moodle site. It takes about 10 minutes.

## What you need

- Moodle 4.1 to 5.3. The site must open with `https`.
- Moodle's cron must run. [Moodle's guide](https://docs.moodle.org/en/Cron) explains it. Without cron, completion and grades do not change.
- A GuardVid account on a plan that plays videos on your own site.

## 1. Install the plugin

1. In Moodle, open **Site administration > Plugins > Install plugins**.
2. Choose the file `guardvid.zip` and press **Install plugin from the ZIP file**.
3. Follow the steps until Moodle says that the upgrade is done.

If your site does not allow this page, unpack the zip on the server in the folder `mod` of Moodle (`public/mod` from Moodle 5.1), so that there is a folder `mod/guardvid`. Then open **Site administration**.

## 2. Make a key in GuardVid

The key connects Moodle to your videos. In your GuardVid account, open **API keys** and make a key with these permissions:

| Permission | Why |
|---|---|
| `videos.read` | Teachers choose from the list of videos |
| `videos.stream` | Students watch |
| `students.read` | Completion, grades and the report |
| `webhooks.write` | Only for step 4 |

Make a live key, not a test key. A test key works only with test videos, which GuardVid deletes after 3 days, and it cannot do step 4.

Do not send the key to anyone.

## 3. Connect Moodle

1. Open **Site administration > Plugins > Activity modules > GuardVid video**.
2. Press the pencil next to **API key**, paste the key, and press **Save changes**.
3. Press **Check connection**. Each line must say "it works". If one does not, the line says why.

On this page you can also choose the colour and the language of the player, and how long a viewing pass lasts in new activities.

## 4. Completion right away (you can skip this)

Every 5 minutes Moodle asks GuardVid what students watched. That is enough for most sites.

If you want the tick as soon as a student has watched 90% of a video, press **Connect** on the page **Check connection**. GuardVid then tells your site at once. Your site must be open from the internet with `https`.

## If something does not work

| What you see | What to do |
|---|---|
| "GuardVid does not know this API key" | Copy the key again. If you deleted it, make a new one |
| "GuardVid refused" on one line of the check | Make a key that has the permission written on that line |
| "This API key cannot do this" | The key is a test key and the video is a live one, or the reverse. Use a live key |
| "Your site could not reach GuardVid" | Ask your hosting company whether the server can open `https://api.guardvid.com`. Also look at **Site administration > General > Security > HTTP security**: the address must not be blocked there |
| A student sees "cannot be played right now" | Open the same activity as a teacher. You see the real reason |
| The tick or the grade does not come | Check that cron runs, and that the student watched enough in **Who watched**. In **Site administration > Server > Tasks > Scheduled tasks**, look at "Read from GuardVid how much students watched" |

## Keep the key out of the database

You can put the key in Moodle's `config.php` instead of the settings page:

```php
$CFG->forced_plugin_settings['mod_guardvid']['apikey'] = 'your key';
```

## Remove the plugin

Open **Site administration > Plugins > Plugins overview**, find GuardVid video and press **Uninstall**. This deletes all GuardVid activities, what Moodle keeps about them, and the key. Your videos stay in GuardVid. If you did step 4, delete the webhook in your GuardVid account too.
