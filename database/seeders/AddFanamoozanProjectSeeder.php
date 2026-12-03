<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * یک‌بار اجرا کن و بعد حذفش کن (یا نگه دار، دوباره اجراش هم مشکلی نداره چون
 * فقط رکورد رو به‌روزرسانی می‌کنه):
 *
 *   php artisan db:seed --class=AddFanamoozanProjectSeeder
 */
class AddFanamoozanProjectSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمونه‌کار: فناموزان';

    public function run(): void
    {
        Project::updateOrCreate(
            ['slug->fa' => 'fanamoozan'],
            [
                'title' => [
                    'fa' => 'فناموزان — پرتال جامع مدیریت آموزشگاه فنی‌وحرفه‌ای',
                    'en' => 'Fanamoozan — All-in-One Vocational Institute Management Portal',
                ],
                'slug' => [
                    'fa' => 'fanamoozan',
                    'en' => 'fanamoozan',
                ],

                'short_description' => [
                    'fa' => 'طراحی و توسعه‌ی پرتال یکپارچه‌ی یک آموزشگاه فنی‌وحرفه‌ای؛ سامانه‌ای که ثبت‌نام دوره، پرداخت آنلاین، صدور مدرک و کاریابی فارغ‌التحصیلان را در یک بستر واحد گرد هم آورده.',
                    'en' => 'Design and development of an all-in-one portal for a technical-vocational training institute, bringing course enrollment, online payment, certification and graduate job placement together in a single platform.',
                ],

                'description' => [
                    'fa' => <<<'HTML'
<p>فناموزان یک پرتال جامع تحت وب برای مدیریت یک آموزشگاه فنی‌وحرفه‌ای است؛ سامانه‌ای که فرایند ثبت‌نام دوره، پرداخت، برگزاری آزمون، صدور مدرک و حتی کاریابی فارغ‌التحصیلان را در یک بستر واحد گرد هم آورده. این پروژه با Laravel توسعه داده شده و برای سه گروه کاربر — مدیریت آموزشگاه، دانشجویان و کارفرمایان — طراحی شده است.</p>

<h3>نیاز و چالش پیش از پروژه</h3>
<p>پیش از این پرتال، مدیریت آموزشگاه معمولاً بین چند ابزار جدا پخش می‌شد: یک نرم‌افزار برای ثبت‌نام، یک صفحه برای پرداخت آنلاین، پیگیری مراجعان بالقوه روی کاغذ یا اکسل، و ارتباط با دانشجو از طریق تماس یا پیامک پراکنده. این پراکندگی باعث از‌دست‌رفتن سرنخ‌های فروش، خطای انسانی در ثبت پرداخت‌ها، و نبود تصویری یکپارچه از وضعیت هر شعبه برای مدیران می‌شد. نیاز اصلی، یک‌کاسه‌کردن همه‌ی این فرایندها زیر یک سقف بود، طوری‌که هم کارکنان و هم دانشجویان و هم شرکت‌های همکار بتوانند از یک پرتال واحد استفاده کنند.</p>

<h3>راه‌حل: یک پرتال یکپارچه</h3>
<p>راه‌حل، طراحی یک پرتال با سه پنل جداگانه بود که هرکدام مطابق نیاز کاربرش ساخته شده:</p>
<ul>
<li><strong>پنل مدیریت</strong> برای کارکنان آموزشگاه (مدیر، منشی شعبه، مسئول فروش)</li>
<li><strong>پنل کاربری</strong> برای دانشجویان و متقاضیان دوره</li>
<li><strong>پنل کارفرما</strong> برای شرکت‌هایی که به دنبال جذب نیرو از میان فارغ‌التحصیلان هستند</li>
</ul>
<p>هر شعبه و هر نقش فقط به اطلاعات مرتبط به خودش دسترسی دارد؛ برای نمونه یک منشی فقط داده‌های شعبه‌ی خودش را می‌بیند، نه کل مجموعه. این یعنی سامانه هم برای یک شعبه‌ی کوچک و هم برای مجموعه‌ای با چند شعبه، بدون افشای اطلاعات بین شعبه‌ها، کار می‌کند.</p>

<h3>پنل مدیریت آموزشگاه</h3>
<p>پنل مدیریت، اتاق فرمان آموزشگاه است. از این‌جا می‌توان دوره‌ها و کلاس‌ها را تعریف کرد، ثبت‌نام‌ها و لغوها را پیگیری کرد، وضعیت پرداخت‌ها و اقساط را دید، و به مراجعان بالقوه (سرنخ‌های فروش) رسیدگی کرد — درست مثل یک CRM فروش داخلی. بخش گزارش‌گیری هم عملکرد فروش هر شعبه و هر کارشناس را نشان می‌دهد تا مدیر بدون نیاز به اکسل جداگانه، تصویر کاملی از وضعیت کسب‌وکار داشته باشد. مدیریت آزمون‌ها، صدور مدرک فنی‌وحرفه‌ای، و ارسال پیامک‌های تبلیغاتی هدفمند هم از همین پنل انجام می‌شود.</p>

<h3>پنل دانشجویان و کاربران</h3>
<p>دانشجو از طریق پنل کاربری می‌تواند در دوره‌های حضوری یا آنلاین ثبت‌نام کند، هزینه را آنلاین پرداخت کند یا از کیف پول داخلی استفاده کند، و ویدیوهای دوره‌ی آنلاین را به‌صورت امن تماشا کند. آزمون‌های آنلاین، پیگیری مراحل صدور مدرک فنی‌وحرفه‌ای، و ثبت رزومه برای فرصت‌های شغلی هم در همین پنل قرار دارد. در واقع، دانشجو از لحظه‌ی ثبت‌نام تا گرفتن مدرک و حتی پیدا کردن شغل، تمام مسیر را در یک حساب کاربری دنبال می‌کند.</p>

<h3>پنل کارفرمایان و کاریابی</h3>
<p>شرکت‌های همکار می‌توانند با حساب کاربری مخصوص خودشان وارد شوند، آگهی استخدام ثبت کنند، و رزومه‌ی دانشجویانی را که برای همان موقعیت شغلی اقدام کرده‌اند بررسی کنند. این بخش، آموزشگاه را از یک مرکز صرفاً آموزشی به یک واسط بین فارغ‌التحصیل و بازار کار تبدیل می‌کند و ارزش افزوده‌ی ملموسی برای دانشجویان ایجاد می‌کند.</p>

<h3>امنیت، ورود و پرداخت</h3>
<p>ورود به سامانه بدون رمز عبور و صرفاً با کد پیامکی یک‌بارمصرف انجام می‌شود؛ یعنی کاربر رمزی برای فراموش‌کردن یا لو‌رفتن ندارد. پرداخت‌های آنلاین از طریق درگاه بانک ملت انجام می‌شود و تمام تراکنش‌ها با سوابق مالی کاربر تطبیق داده می‌شوند. ویدیوهای دوره‌های آنلاین هم با فناوری DRM محافظت شده‌اند تا محتوای آموزشی قابل دانلود یا اشتراک‌گذاری غیرمجاز نباشد — نکته‌ای مهم برای آموزشگاهی که فروش دوره‌ی آنلاین بخشی از درآمدش است.</p>

<h3>تکنولوژی‌های استفاده‌شده</h3>
<ul>
<li><strong>Laravel (نسخه‌ی ۱۱)</strong> — فریم‌ورک اصلی برای منطق سرور و مدیریت داده‌ها</li>
<li><strong>Livewire</strong> — برای صفحاتی که مثل اپلیکیشن تک‌صفحه‌ای، بدون رفرش کامل، به‌روزرسانی می‌شوند</li>
<li><strong>MySQL</strong> — پایگاه‌داده‌ی اصلی برای نگه‌داری اطلاعات دوره‌ها، کاربران و تراکنش‌ها</li>
<li><strong>Tailwind CSS و Alpine.js</strong> — برای طراحی رابط کاربری واکنش‌گرا و سبک</li>
<li><strong>Spatie Permission</strong> — مدیریت دقیق نقش‌ها و سطوح دسترسی (مدیر، منشی، دانشجو، کارفرما)</li>
<li><strong>درگاه بانک ملت</strong> — برای پرداخت‌های آنلاین</li>
<li><strong>کاوه‌نگار</strong> — برای ارسال پیامک ورود و اطلاع‌رسانی</li>
<li><strong>SpotPlayer</strong> — برای محافظت (DRM) از ویدیوهای دوره‌های آنلاین</li>
<li><strong>تقویم جلالی (شمسی)</strong> — تمام تاریخ‌ها در سامانه به‌صورت شمسی نمایش داده می‌شود</li>
</ul>

<h3>جمع‌بندی و نتیجه</h3>
<p>فناموزان نشان می‌دهد چطور یک مجموعه‌ی آموزشی با فرایندهای پراکنده می‌تواند به یک سامانه‌ی یکپارچه برسد که هم کار مدیریت را ساده می‌کند، هم تجربه‌ی دانشجو را روان‌تر، و هم مسیر تازه‌ای برای اتصال فارغ‌التحصیلان به بازار کار باز می‌کند. طراحی مبتنی بر نقش و دسترسی، این پرتال را برای آموزشگاه‌های تک‌شعبه‌ای یا زنجیره‌ای با چند شعبه به یک اندازه قابل استفاده می‌کند.</p>
HTML,
                    'en' => <<<'HTML'
<p>Fanamoozan is a comprehensive web portal for running a technical-vocational training institute — bringing course enrollment, payments, exams, certification and even graduate job placement together on a single platform. Built with Laravel, it was designed for three distinct user groups: institute staff, students, and partner companies.</p>

<h3>The problem before this project</h3>
<p>Before this portal, running the institute meant juggling several disconnected tools: one piece of software for enrollment, a separate page for online payments, prospective leads tracked on paper or in spreadsheets, and student communication scattered across phone calls and text messages. This fragmentation led to lost sales leads, manual errors in recording payments, and no unified view of how each branch was performing. What was needed was a single system that brought all of these processes under one roof — usable by staff, students and partner companies alike.</p>

<h3>The solution: one unified portal</h3>
<p>The solution was a portal built around three separate panels, each tailored to its own users:</p>
<ul>
<li><strong>Admin panel</strong> for institute staff (manager, branch secretary, sales rep)</li>
<li><strong>Student panel</strong> for students and course applicants</li>
<li><strong>Company panel</strong> for employers looking to hire from among the institute's graduates</li>
</ul>
<p>Each branch and role only sees the data relevant to it — a branch secretary, for example, only sees that branch's data, not the whole organization's. That means the system scales equally well for a single-branch school and for a multi-branch chain, without leaking data across branches.</p>

<h3>Admin panel</h3>
<p>The admin panel is the institute's control room. From here, staff define courses and class schedules, track enrollments and cancellations, monitor payment and installment status, and follow up on sales leads — essentially an in-house sales CRM. Built-in reporting shows sales performance per branch and per staff member, giving managers a full picture of the business without a separate spreadsheet. Exam management, issuing technical certifications, and sending targeted marketing SMS campaigns are also handled from this panel.</p>

<h3>Student panel</h3>
<p>Through the student panel, learners can enroll in in-person or online courses, pay online or use an internal wallet balance, and securely stream their online course videos. Online exams, tracking certification progress, and submitting a resume for job opportunities all live here too. In effect, a student's entire journey — from enrollment to certification to landing a job — happens inside a single account.</p>

<h3>Company panel and job placement</h3>
<p>Partner companies log in with their own dedicated account, post job openings, and review resumes from students who applied to those same openings. This turns the institute from a purely educational provider into a bridge between graduates and the job market, adding tangible value for students beyond the classroom.</p>

<h3>Security, login and payments</h3>
<p>Login is passwordless — a one-time SMS code only, so there's no password for users to forget or leak. Online payments go through the Mellat Bank gateway, with every transaction reconciled against the user's financial records. Online course videos are protected with DRM technology so course content can't be downloaded or shared without authorization — an important safeguard for an institute where online course sales are part of its revenue.</p>

<h3>Technologies used</h3>
<ul>
<li><strong>Laravel 11</strong> — the core framework for server-side logic and data management</li>
<li><strong>Livewire</strong> — for pages that update like a single-page app, without full reloads</li>
<li><strong>MySQL</strong> — the primary database for courses, users and transactions</li>
<li><strong>Tailwind CSS &amp; Alpine.js</strong> — for a responsive, lightweight UI</li>
<li><strong>Spatie Permission</strong> — fine-grained roles and access control (admin, secretary, student, company)</li>
<li><strong>Mellat Bank gateway</strong> — for online payments</li>
<li><strong>Kavenegar</strong> — for login and notification SMS</li>
<li><strong>SpotPlayer</strong> — DRM protection for online course videos</li>
<li><strong>Jalali (Persian) calendar</strong> — every date in the system is displayed in the Jalali calendar</li>
</ul>

<h3>Summary and outcome</h3>
<p>Fanamoozan shows how a training institute with fragmented processes can move to a single unified system — one that simplifies day-to-day management, makes the student experience smoother, and opens a new path connecting graduates to the job market. Its role-based design makes it equally usable for a single-branch school or a multi-branch chain.</p>
HTML,
                ],

                'client' => [
                    'fa' => 'فناموزان',
                    'en' => 'Fanamoozan',
                ],
                'role' => [
                    'fa' => 'توسعه‌دهنده Full-Stack (طراحی و پیاده‌سازی کامل پنل‌های مدیریت، کاربری و کارفرما)',
                    'en' => 'Full-Stack Developer (design and full implementation of the admin, student and company panels)',
                ],

                'category' => 'service',
                'tech' => [
                    'Laravel 11', 'Livewire 3', 'MySQL', 'Tailwind CSS', 'Alpine.js',
                    'Spatie Permission', 'Mellat Bank Gateway (SOAP)', 'Kavenegar SMS', 'SpotPlayer DRM',
                ],

                'is_active' => true,
                'is_featured' => true,

                'meta_title' => [
                    'fa' => 'فناموزان | طراحی پرتال جامع مدیریت آموزشگاه فنی‌وحرفه‌ای',
                    'en' => 'Fanamoozan | All-in-One Vocational Institute Management Portal',
                ],
                'meta_description' => [
                    'fa' => 'طراحی و توسعه‌ی پرتال فناموزان با Laravel؛ سامانه‌ای یکپارچه برای ثبت‌نام دوره، پرداخت آنلاین، صدور مدرک فنی‌وحرفه‌ای و کاریابی فارغ‌التحصیلان در سه پنل مدیریت، دانشجو و کارفرما.',
                    'en' => 'Design and development of the Fanamoozan portal with Laravel: a unified system for course enrollment, online payment, technical certification and graduate job placement across admin, student and company panels.',
                ],
                'is_indexable' => true,
            ]
        );
    }
}