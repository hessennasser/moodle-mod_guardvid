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
 * Arabic texts.
 *
 * @package    mod_guardvid
 * @copyright  2026 GuardVid
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apikey'] = 'مفتاح API';
$string['apikey_desc'] = 'من حسابك في GuardVid، من صفحة مفاتيح API. يحتاج المفتاح إلى الصلاحيات videos.read وvideos.stream وstudents.read، وإلى webhooks.write من أجل زر ربط الإشعار الفوري. لا يراه المعلمون ولا الطلاب.';
$string['apiurl'] = 'عنوان API';
$string['apiurl_desc'] = 'لا تغيّره إلا إذا طلب منك فريق دعم GuardVid ذلك.';
$string['cachedef_passes'] = 'عدد تصاريح المشاهدة التي طلبها كل مستخدم';
$string['check'] = 'فحص الاتصال';
$string['check_back'] = 'العودة إلى الإعدادات';
$string['check_ok'] = 'يعمل.';
$string['check_students_read'] = 'ما شاهده الطلاب';
$string['check_videos_read'] = 'قائمة الفيديوهات';
$string['check_videos_stream'] = 'تصاريح المشاهدة';
$string['color'] = 'اللون';
$string['color_desc'] = 'لون شريط المشغّل وأزراره. اتركه فارغًا للّون المعتاد.';
$string['completiondetail_percent'] = 'مشاهدة {$a}% من الفيديو على الأقل';
$string['completionpercent'] = 'يجب أن يشاهد الطالب على الأقل';
$string['completionpercent_help'] = 'يحسب GuardVid الأجزاء التي شغّلها الطالب فعلًا. إعادة الجزء نفسه تُحسب مرة واحدة، والجزء الذي يقفز فوقه الطالب لا يُحسب.

90% اختيار مناسب، فقليلون يشاهدون الثواني الأخيرة. قد تظهر علامة الإكمال بعد بضع دقائق من المشاهدة.';
$string['completionpercent_value'] = 'النسبة من الفيديو';
$string['completionpercent_wrong'] = 'اكتب رقمًا من 1 إلى 100.';
$string['error_address'] = 'يجب أن يبدأ عنوان API في الإعدادات بـ https://. مع أي عنوان آخر يستطيع من في الطريق قراءة مفتاح API الخاص بك، لذلك لا يُرسَل شيء إلى GuardVid ولا يعمل أي فيديو. صحّحه، أو اتركه فارغًا لاستخدام العنوان المعتاد.';
$string['error_badkey'] = 'لا يعرف GuardVid مفتاح API هذا، أو انتهت صلاحيته. انسخه مرة أخرى من حسابك في GuardVid أو أنشئ مفتاحًا جديدًا.';
$string['error_keymode'] = 'لا يستطيع مفتاح API هذا تنفيذ ذلك. مفتاح الاختبار (gv_test_) يعمل مع فيديوهات الاختبار فقط ولا يمكنه ربط الإشعار الفوري. والمفتاح الفعلي يعمل مع الفيديوهات الفعلية فقط. يمكن لمدير الموقع تغيير المفتاح من الإعدادات.';
$string['error_nokey'] = 'لم يُضَف مفتاح API الخاص بـ GuardVid إلى الموقع بعد. يضيفه مدير الموقع من: إدارة الموقع، الإضافات، وحدات الأنشطة، فيديو GuardVid.';
$string['error_notfound'] = 'هذا غير موجود في حساب GuardVid الخاص بالموقع. هل حُذف الفيديو؟';
$string['error_refused'] = 'رفض GuardVid الطلب: {$a}';
$string['error_toomany'] = 'وصلت إلى GuardVid طلبات كثيرة جدًا. انتظر دقيقة ثم حاول مرة أخرى.';
$string['error_unreachable'] = 'لم يتمكن موقعك من الوصول إلى GuardVid. حاول مرة أخرى. إذا استمرت المشكلة فاسأل شركة الاستضافة: هل يستطيع الخادم فتح https://api.guardvid.com؟';
$string['event_pass_created'] = 'إنشاء تصريح مشاهدة';
$string['event_report_viewed'] = 'فتح تقرير من شاهد';
$string['grade'] = 'الدرجة';
$string['grade_help'] = 'اختر «نقطة» لإرسال نسبة المشاهدة إلى سجل الدرجات. إذا كانت الدرجة القصوى 10 فالطالب الذي شاهد 80% يحصل على 8. اختر «لا شيء» إذا كنت لا تريد درجة.';
$string['grade_noscale'] = 'لا يمكن لمقياس التقدير أن يعرض نسبة. اختر النقاط أو لا شيء.';
$string['guardvid:addinstance'] = 'إضافة فيديو GuardVid ورؤية قائمة فيديوهات الحساب';
$string['guardvid:view'] = 'مشاهدة فيديو GuardVid';
$string['guardvid:viewreport'] = 'رؤية من شاهد وكم شاهد';
$string['language'] = 'لغة المشغّل';
$string['language_auto'] = 'لغة الصفحة';
$string['language_desc'] = 'يعمل المشغّل بالعربية والإنجليزية. في صفحة بأي لغة أخرى يعمل بالإنجليزية.';
$string['modulename'] = 'فيديو GuardVid';
$string['modulename_help'] = 'يعرض فيديو محميًا من حسابك في GuardVid. لا يشاهده إلا المشتركون في المقرر، ويتحرك اسم المستخدم لكل منهم على الصورة أثناء المشاهدة.

يمكن أن يكتمل النشاط، وأن تُحسب له درجة، بحسب ما شاهده الطالب من الفيديو.';
$string['modulenameplural'] = 'فيديوهات GuardVid';
$string['noscript'] = 'شغّل JavaScript في متصفحك لمشاهدة هذا الفيديو.';
$string['passlength'] = 'مدة تصريح المشاهدة';
$string['passlength_desc'] = 'للأنشطة الجديدة. يمكن للمعلم تغييرها في كل نشاط.';
$string['passlength_help'] = 'كلما فتح الطالب الصفحة حصل على تصريح لهذا الفيديو. عند انتهائه يتوقف الفيديو، ويعيد الطالب تحميل الصفحة ليكمل. اختر مدة أطول من الفيديو، مع وقت للتوقف المؤقت.';
$string['passlength_wrong'] = 'اختر مدة من دقيقة واحدة إلى 30 يومًا.';
$string['pluginadministration'] = 'إدارة فيديو GuardVid';
$string['pluginname'] = 'فيديو GuardVid';
$string['privacy:metadata:guardvid'] = 'يشغّل GuardVid الفيديو. يحتاج إلى معرفة من يشاهد ليعرض اسم المستخدم على الصورة، وليتتبع أي نسخة مسرّبة، وليحسب ما شاهده. حذف البيانات من Moodle لا يحذفها من GuardVid: اطلب ذلك من GuardVid.';
$string['privacy:metadata:guardvid:device'] = 'عنوان (IP) الجهاز الذي يشغّل الفيديو ومتصفحه ونظامه. يرسلها المشغّل مباشرة إلى GuardVid.';
$string['privacy:metadata:guardvid:email'] = 'البريد الإلكتروني لمن يشاهد.';
$string['privacy:metadata:guardvid:userid'] = 'رقم الشخص في موقع Moodle هذا، مع رمز للموقع.';
$string['privacy:metadata:guardvid:username'] = 'اسم المستخدم لمن يشاهد. يظهر على الصورة.';
$string['privacy:metadata:guardvid:watching'] = 'الأجزاء التي شُغّلت من الفيديو ووقت تشغيلها. يرسلها المشغّل مباشرة إلى GuardVid.';
$string['privacy:metadata:progress'] = 'مقدار ما شاهده الطالب من كل فيديو.';
$string['privacy:metadata:progress:percent'] = 'النسبة التي شوهدت من الفيديو.';
$string['privacy:metadata:progress:timelastwatched'] = 'آخر وقت شاهد فيه الطالب.';
$string['privacy:metadata:progress:userid'] = 'الطالب.';
$string['privacy:metadata:progress:watchedseconds'] = 'مدة مشاهدة الطالب بالثواني.';
$string['refusal_denied'] = 'لا يمكنك مشاهدة هذا الفيديو الآن. ارجع إلى صفحة المقرر لمعرفة السبب.';
$string['refusal_login'] = 'يرجى تسجيل الدخول بحسابك لمشاهدة هذا الفيديو.';
$string['refusal_notenrolled'] = 'هذا الفيديو للمشتركين في المقرر.';
$string['refusal_reload'] = 'ظلت هذه الصفحة مفتوحة وقتًا طويلًا. يرجى إعادة تحميلها للمشاهدة.';
$string['refusal_toomany'] = 'محاولات كثيرة جدًا. يرجى الانتظار دقيقة ثم إعادة تحميل الصفحة.';
$string['refusal_unavailable'] = 'لا يمكن تشغيل هذا الفيديو الآن. يرجى إخبار معلمك.';
$string['report'] = 'من شاهد';
$string['report_empty'] = 'لا يوجد طلاب مشتركون بعد.';
$string['report_last'] = 'آخر مشاهدة';
$string['report_note'] = 'تأتي الأرقام من GuardVid بعد المشاهدة بنحو نصف دقيقة. وهي للفيديو نفسه: ما شاهده الطالب منه في مقرر آخر في هذا الموقع يُحسب هنا أيضًا.';
$string['report_old'] = 'تعذرت قراءة أحدث الأرقام، لذلك قد تكون هذه قديمة. {$a}';
$string['report_time'] = 'مدة المشاهدة';
$string['report_watched'] = 'المشاهَد من الفيديو';
$string['reset_progress'] = 'حذف ما شاهده الطلاب';
$string['settings_connection'] = 'الاتصال بـ GuardVid';
$string['settings_connection_desc'] = 'احفظ المفتاح أولًا، ثم افحص الاتصال.';
$string['settings_player'] = 'المشغّل';
$string['task_sync'] = 'قراءة مقدار ما شاهده الطلاب من GuardVid';
$string['video'] = 'الفيديو';
$string['video_help'] = 'اكتب جزءًا من العنوان للبحث في فيديوهات حساب GuardVid. ارفع الفيديوهات الجديدة من GuardVid نفسه.';
$string['video_none'] = 'لم يُختر فيديو';
$string['video_preparing'] = 'قيد التجهيز';
$string['video_search'] = 'ابحث بالعنوان';
$string['webhook'] = 'الإكمال الفوري';
$string['webhook_again'] = 'الربط مرة أخرى';
$string['webhook_connect'] = 'ربط';
$string['webhook_connected'] = 'سيخبر GuardVid هذا الموقع فور إكمال الطالب للفيديو.';
$string['webhook_off'] = 'من دون هذا يسأل Moodle موقع GuardVid كل بضع دقائق عما شاهده الطلاب، وهذا يكفي. ومعه يخبر GuardVid موقعك فور مشاهدة الطالب 90% من الفيديو. يجب أن يفتح موقعك عبر https من أي مكان. سيرسل GuardVid إلى: {$a}';
$string['webhook_on'] = 'يخبر GuardVid هذا الموقع فور مشاهدة الطالب 90% من الفيديو. يرسل إلى: {$a}';
$string['webhooksecret'] = 'سر الإشعار الفوري (webhook)';
$string['webhooksecret_desc'] = 'يملؤه زر «ربط» في صفحة فحص الاتصال تلقائيًا. إذا أنشأت الإشعار بنفسك، بالحدث lesson.completed والعنوان {$a}، فالصق سره هنا.';
