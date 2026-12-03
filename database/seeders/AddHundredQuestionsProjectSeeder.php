<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddHundredQuestionsProjectSeeder
 *
 * «۱۰۰ سوالی» — a party quiz tournament (the "New Projects/100" repo, live at
 * 100.bamboweb.ir), written in the challenge → solution → result structure the
 * rest of the portfolio uses. Every fact comes from that project's README and
 * rules page; the result describes what changes for the host and players, with
 * no invented usage figures.
 *
 * Safe to run more than once: matched by its Persian slug and updated in place.
 * No cover image is set here — upload one from the panel.
 */
class AddHundredQuestionsProjectSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمونه‌کار: ۱۰۰ سوالی (مسابقه‌ی گروهی اطلاعات عمومی)';

    public function run(): void
    {
        Project::updateOrCreate(
            ['slug->fa' => '100-سوالی'],
            [
                'title' => [
                    'fa' => '۱۰۰ سوالی — مسابقه‌ی گروهی اطلاعات عمومی برای مهمانی‌ها',
                    'en' => '100 Questions — A Party Quiz Tournament',
                ],
                'slug' => [
                    'fa' => '100-سوالی',
                    'en' => '100-questions-party-quiz',
                ],

                'short_description' => [
                    'fa' => 'مسابقه‌ی گروهی اطلاعات عمومی برای مهمانی‌ها؛ تورنمنت خودکار با ساعت شطرنجی، نمایش روی تلویزیون، دنبال کردن بازی روی گوشی بازیکن‌ها و اجرا حتی بدون اینترنت.',
                    'en' => 'A general-knowledge quiz tournament for parties: an automatic bracket with a chess-style clock, a TV display, the game on every player’s phone — and it keeps running even without internet.',
                ],

                'description' => [
                    'fa' => $this->descriptionFa(),
                    'en' => $this->descriptionEn(),
                ],

                'role' => [
                    'fa' => 'طراحی بازی و توسعه‌ی کامل (پنل مجری، نمایش تلویزیون، صفحه‌ی بازیکن و سمت سرور)',
                    'en' => 'Game design and full development (host panel, TV display, player view and server side)',
                ],

                'category' => 'other',
                'tech' => ['JavaScript', 'PHP', 'SQLite', 'Service Worker', 'HTML5', 'CSS3'],
                'project_url' => 'https://100.bamboweb.ir',

                'is_active' => true,

                'meta_title' => [
                    'fa' => '۱۰۰ سوالی | مسابقه‌ی گروهی اطلاعات عمومی برای مهمانی‌ها',
                    'en' => '100 Questions | A Party Quiz Tournament',
                ],
                'meta_description' => [
                    'fa' => 'طراحی و ساخت «۱۰۰ سوالی»: تورنمنت اطلاعات عمومی برای مهمانی‌ها با مرحله‌ی گروهی، حذفی و فینال، ساعت شطرنجی، ۳۰۰۰ سوال آماده، نمایش روی تلویزیون، بازی روی گوشی و اجرای بدون اینترنت.',
                    'en' => 'Designing and building “100 Questions”: a party quiz tournament with group, knockout and final stages, a chess-style clock, 3,000 ready questions, a TV display, play on phones and offline support.',
                ],
                'is_indexable' => true,
            ]
        );

        $this->command?->info('Project saved: /fa/projects/100-سوالی');
    }

    protected function descriptionFa(): string
    {
        return <<<'HTML'
<p>«۱۰۰ سوالی» یک مسابقه‌ی گروهی اطلاعات عمومی برای جمع‌های دوستانه و مهمانی‌هاست: بازیکن‌ها در مسابقه‌های دونفره روی موضوع‌های مختلف رقابت می‌کنن، از مرحله‌ی گروهی به مرحله‌ی حذفی می‌رسن و در آخر فقط یک قهرمان می‌مونه.</p>

<h3>چالش</h3>
<p>اجرای یه مسابقه‌ی اطلاعات عمومی توی مهمونی، معمولاً با کاغذ و کرنومتر گوشی انجام می‌شه: مجری باید سوال پیدا کنه، وقت هر نفر رو بگیره، امتیازها رو دستی بنویسه و آخرش هم برنده رو حساب کنه. همیشه یکی معترضه که وقتش درست حساب نشده، جدول‌ها قاطی می‌شن و تماشاگرها نمی‌دونن بازی به کجا رسیده. اینترنت مهمونی هم قابل‌اعتماد نیست.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>تورنمنت کامل و خودکار</strong> — گروه‌بندی با قرعه (گروه‌های ۲ تا ۶ نفره که مجری با کشیدن و رها کردن جابه‌جاشون می‌کنه)، جدول گروه‌ها، جدول حذفی تصویری و فینال تک‌مسابقه‌ای یا سه‌مسابقه‌ای.</li>
<li><strong>ساعت شطرنجی منصفانه</strong> — هر بازیکن ۶۰ ثانیه وقت داره (قابل تنظیم بین ۵ تا ۳۰۰ ثانیه) و در هر لحظه فقط ساعت یه نفر کم می‌شه. همین که بازیکن جواب داد، ساعتش می‌ایسته تا زمان داوری مجری از وقتش کم نشه. تساوی هم هیچ‌وقت پیش نمیاد.</li>
<li><strong>سه صفحه، یک بازی</strong> — مجری روی لپ‌تاپ سوال و جواب درست رو می‌بینه؛ تماشاگرها سوال‌ها، ساعت‌ها و جدول‌ها رو روی تلویزیون می‌بینن (جواب هیچ‌وقت روی تلویزیون نمیاد)؛ بازیکن‌ها هم با یه کد ۶ رقمی بازی رو روی گوشی خودشون دنبال می‌کنن. همه‌ی دستگاه‌ها هماهنگ می‌مونن.</li>
<li><strong>بانک سوال آماده و قابل گسترش</strong> — ۳۰۰۰ سوال آماده در ۳۰ موضوع؛ سوال‌ها می‌تونن متنی، تصویری، صوتی یا ویدیویی باشن و می‌شه یک‌جا از فایل اکسل واردشون کرد. کارت‌های موضوع هم برای چاپ آماده‌ان.</li>
<li><strong>آمار کامل و رتبه‌بندی دقیق</strong> — درست و غلط هر سوال، زمان پاسخ و میانگین سرعت هر بازیکن ثبت می‌شه و رتبه‌بندی گروه‌ها با معیارهایی مثل «تفاضل ثانیه» (شبیه تفاضل گل در فوتبال) انجام می‌شه. تاریخچه‌ی همه‌ی بازی‌ها هم می‌مونه.</li>
<li><strong>بدون اینترنت هم کار می‌کنه</strong> — بعد از یک بار همگام‌سازی، اگه وسط بازی اینترنت قطع بشه، مسابقه ادامه پیدا می‌کنه.</li>
<li><strong>نصب ساده و امن</strong> — روی هر هاست معمولی با PHP اجرا می‌شه و به MySQL نیازی نداره. رمزها هش‌شده ذخیره می‌شن، ورود بعد از ۵ رمز اشتباه قفل می‌شه و فایل‌های سوال فقط به مجری داده می‌شن.</li>
</ul>

<h3>نتیجه</h3>
<p>مجری کل تورنمنت رو، از قرعه‌کشی تا اعلام قهرمان، از یه لپ‌تاپ اداره می‌کنه و دیگه لازم نیست سوال پیدا کنه، وقت بگیره یا امتیاز حساب کنه. تماشاگرها همه‌چیز رو روی تلویزیون می‌بینن و بازیکن‌ها روی گوشی خودشون. چون ساعت و آمار رو سیستم نگه می‌داره، بحثی سر وقت و امتیاز پیش نمیاد، و قطع شدن اینترنت هم مهمونی رو خراب نمی‌کنه.</p>

<p><small>فناوری: JavaScript خالص بدون فریم‌ورک، PHP و SQLite، و Service Worker برای اجرای بدون اینترنت.</small></p>
HTML;
    }

    protected function descriptionEn(): string
    {
        return <<<'HTML'
<p>“100 Questions” (in Persian, «۱۰۰ سوالی») is a general-knowledge quiz tournament for parties and get-togethers: players face each other in one-on-one matches on different topics, move from a group stage to a knockout stage, and in the end only one champion remains.</p>

<h3>The challenge</h3>
<p>Running a quiz at a party usually means paper and a phone stopwatch: the host has to find questions, time every player, write the scores down by hand and work out the winner at the end. Someone always complains their time wasn’t counted fairly, the tables get muddled, and the audience can’t tell where the game has got to. And party Wi-Fi can’t be relied on.</p>

<h3>The solution</h3>
<ul>
<li><strong>A complete, automatic tournament</strong> — groups drawn at random (2 to 6 players each, rearranged by drag and drop), group tables, a visual knockout bracket, and a final played as a single match or best of three.</li>
<li><strong>A fair chess-style clock</strong> — each player has 60 seconds (adjustable from 5 to 300), and only one player’s clock runs at a time. The moment a player answers, their clock stops, so the host’s judging time is never charged to them. A tie can never happen.</li>
<li><strong>Three screens, one game</strong> — the host sees each question and its answer on a laptop; the audience sees questions, clocks and tables on the TV (the answer never appears there); and players follow the game on their own phones with a 6-digit code. Every device stays in sync.</li>
<li><strong>A ready, expandable question bank</strong> — 3,000 ready questions across 30 topics; questions can be text, image, audio or video, and can be imported in bulk from an Excel file. Topic cards are ready to print.</li>
<li><strong>Full statistics and precise rankings</strong> — every answer, its response time and each player’s average speed are recorded, and groups are ranked with tie-breakers such as “seconds difference” (like goal difference in football). A history of every game is kept.</li>
<li><strong>Works offline</strong> — after syncing once, the match carries on even if the internet drops mid-game.</li>
<li><strong>Simple and secure to install</strong> — runs on any ordinary PHP host with no MySQL needed. Passwords are hashed, login locks after 5 wrong attempts, and question media is only served to the host.</li>
</ul>

<h3>The result</h3>
<p>The host runs the whole tournament — from the draw to crowning the champion — from a single laptop, with no questions to hunt for, no stopwatch and no scores to add up. The audience follows everything on the TV and the players on their own phones. Because the system keeps the clock and the statistics, there are no arguments over time or points, and a dropped connection doesn’t spoil the party.</p>

<p><small>Built with plain JavaScript (no framework), PHP and SQLite, plus a Service Worker for offline play.</small></p>
HTML;
    }
}
