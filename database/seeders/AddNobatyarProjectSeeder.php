<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddNobatyarProjectSeeder
 */
class AddNobatyarProjectSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمونه‌کار: نوبت‌یار';

    public function run(): void
    {
        Project::updateOrCreate(
            ['slug->fa' => 'nobatyar'],
            [
                'title' => [
                    'fa' => 'نوبت‌یار — سامانه‌ی نوبت‌دهی آنلاین برای مطب، کلینیک و سالن',
                    'en' => 'Nobatyar — Online Appointment Booking System for Clinics & Salons',
                ],
                'slug' => [
                    'fa' => 'nobatyar',
                    'en' => 'nobatyar',
                ],

                'short_description' => [
                    'fa' => 'سامانه‌ی نوبت‌دهی آنلاین چندکسب‌وکاره برای مطب، کلینیک و سالن؛ رزرو از سایت، بات بله و مینی‌اپ بله، با پرداخت آنلاین، یادآور خودکار و پنل مدیریت کامل.',
                    'en' => 'A multi-business online appointment booking platform for clinics and salons — bookable from the website, the Bale bot, and a Bale mini-app — with online payment, automatic reminders and a full management panel.',
                ],

                'description' => [
                    'fa' => <<<'HTML'
<p>نوبت‌یار یک سامانه‌ی نوبت‌دهی آنلاین است که به مطب‌ها، کلینیک‌ها و سالن‌ها اجازه می‌دهد رزرو نوبت را از سه مسیر مختلف — سایت، بات پیام‌رسان بله، و مینی‌اپ بله — در اختیار بیماران و مشتریان بگذارند. سامانه به‌صورت چندکسب‌وکاره طراحی شده، یعنی هر مطب یا سالن یک فضای کاملاً مستقل با تقویم، کارکنان و مشتریان خودش دارد.</p>

<h3>نیاز و چالش پیش از پروژه</h3>
<p>نوبت‌دهی سنتی در بسیاری از مطب‌ها و سالن‌ها هنوز تلفنی یا حضوری انجام می‌شود: منشی باید هم‌زمان تلفن جواب بدهد، دفترچه‌ی کاغذی یا اکسل را به‌روز نگه دارد، و مراقب تداخل نوبت‌ها باشد. این روش هم زمان‌بر است و هم مستعد خطا — به‌خصوص در ساعات شلوغ که چند نفر هم‌زمان تماس می‌گیرند. از طرفی، خیلی از مراجعان امروز ترجیح می‌دهند بدون تماس تلفنی، فقط با چند کلیک نوبت بگیرند. نیاز اصلی این بود که کل فرایند نوبت‌دهی — از انتخاب سرویس و پزشک تا رزرو و پرداخت بیعانه — بدون دخالت مستقیم منشی و به‌صورت آنلاین ممکن باشد، بدون این‌که ریسک نوبت‌های تکراری یا برخورد زمانی پیش بیاید.</p>

<h3>راه‌حل: یک سامانه‌ی نوبت‌دهی چندکاناله</h3>
<p>راه‌حل، ساخت یک موتور رزرو اتمیک بود که تضمین می‌کند دو نفر هرگز یک بازه‌ی زمانی را هم‌زمان رزرو نکنند، و سه راه ورودی برای مراجعان فراهم شد:</p>
<ul>
<li><strong>سایت</strong> — رزرو مستقیم از صفحه‌ی هر مطب/سالن</li>
<li><strong>بات بله</strong> — گفت‌وگوی مرحله‌به‌مرحله برای رزرو نوبت داخل پیام‌رسان بله</li>
<li><strong>مینی‌اپ بله</strong> — یک اپلیکیشن کامل رزرو که داخل بله باز می‌شود، بدون نیاز به نصب برنامه‌ی جدا</li>
</ul>
<p>هر کسب‌وکار (مطب یا سالن) در پنل خودش تقویم، کارکنان، سرویس‌ها و ساعات کاری چندشیفته‌اش را مدیریت می‌کند؛ کاملاً مستقل از سایر کسب‌وکارهای روی همان سامانه.</p>

<h3>پنل بیمار / مشتری</h3>
<p>مراجع می‌تواند پزشک یا سالن موردنظر را جست‌وجو کند، نوبت رزرو کند، در صورت نیاز نوبتش را جابه‌جا یا لغو کند، بیعانه پرداخت کند، و در روزهای شلوغ وارد لیست انتظار شود. بعد از هر نوبت هم می‌تواند امتیاز و نظر ثبت کند. تاریخچه‌ی کامل نوبت‌ها و پرداخت‌های قبلی هم در همان حساب کاربری قابل مشاهده است.</p>

<h3>پنل پزشک / منشی</h3>
<p>این پنل، اتاق فرمان روزانه‌ی مطب یا سالن است: تقویم و لیست نوبت‌ها، تعریف ساعات کاری چندشیفته و تعطیلات، مدیریت لیست بیماران، رسیدگی به لیست انتظار و نظرات، گزارش عملکرد، مدیریت منشی‌ها، و وضعیت اشتراک سامانه — همه از یک‌جا.</p>

<h3>پنل ادمین سامانه</h3>
<p>ادمین کل سامانه از این پنل تمام کسب‌وکارهای فعال، کاربران، پرداخت‌ها، کدهای تخفیف، پیام‌های همگانی و نظرات را مدیریت می‌کند، گزارش فعالیت‌ها را می‌بیند، و در صورت نیاز می‌تواند به‌جای مالک یک کسب‌وکار وارد پنلش شود — مثلاً برای پشتیبانی سریع.</p>

<h3>پرداخت، یادآور و اعتماد</h3>
<p>پرداخت بیعانه و اشتراک از طریق درگاه زرین‌پال انجام می‌شود. سامانه به‌صورت خودکار پیش از هر نوبت یادآور پیامکی می‌فرستد، و در روزهای پر، از مراجعان درخواست امتیاز و نظر می‌کند. برای اعتماد کاربران، نماد اعتماد الکترونیکی (ای‌نماد) و اطلاعات حقوقی کسب‌وکار در فوتر سایت و فاکتورها نمایش داده می‌شود. یک بررسی خودکار داخلی (`app:doctor`) هم پیش از فعال‌سازی هر نصب، سلامت اتصال دیتابیس، پیامک، درگاه پرداخت، بله، کرون و پشتیبان‌گیری را چک می‌کند تا سامانه بدون نقص در اختیار کاربران قرار بگیرد.</p>

<h3>تکنولوژی‌های استفاده‌شده</h3>
<ul>
<li><strong>Laravel 12</strong> — فریم‌ورک اصلی سمت سرور</li>
<li><strong>Livewire 4</strong> — برای صفحات پنل مدیریت و سایت، بدون رفرش کامل</li>
<li><strong>Vue 3</strong> — برای اپ رزرو مشترک بین سایت و مینی‌اپ بله</li>
<li><strong>Tailwind CSS 4</strong> — طراحی رابط کاربری</li>
<li><strong>MySQL 8</strong> — پایگاه‌داده‌ی اصلی</li>
<li><strong>API بله</strong> — بات رزرو و مینی‌اپ داخل پیام‌رسان بله</li>
<li><strong>زرین‌پال</strong> — درگاه پرداخت آنلاین بیعانه و اشتراک</li>
<li><strong>کاوه‌نگار</strong> — ارسال پیامک ورود و یادآور نوبت</li>
<li><strong>تقویم جلالی (کتابخانه‌ی morilog/jalali)</strong> — نمایش تمام تاریخ‌ها به‌صورت شمسی</li>
</ul>

<h3>جمع‌بندی و نتیجه</h3>
<p>نوبت‌یار نشان می‌دهد چطور می‌شود نوبت‌دهی سنتی و تلفنی را به یک تجربه‌ی آنلاین، سریع و بدون خطا تبدیل کرد — بدون این‌که منشی از دور خارج شود، بلکه بار کاری او سبک‌تر شود. طراحی چندکسب‌وکاره و چندکاناله (سایت، بله، مینی‌اپ)، این سامانه را برای هر مطب یا سالنی، از یک شعبه‌ی کوچک تا مجموعه‌ای با چند شعبه، قابل استفاده می‌کند.</p>
HTML,
                    'en' => <<<'HTML'
<p>Nobatyar is an online appointment booking system that lets clinics, doctor's offices and salons offer bookings to their patients and customers through three separate channels: a website, a bot on the Bale messenger app, and a Bale mini-app. The system is multi-tenant by design — every clinic or salon gets its own fully isolated space with its own calendar, staff and customers.</p>

<h3>The problem before this project</h3>
<p>Traditional appointment booking at many clinics and salons still happens by phone or in person: a receptionist has to answer calls, keep a paper log or spreadsheet up to date, and avoid double-booking — all at once. It's slow and error-prone, especially during busy hours when several people call in at the same time. Meanwhile, many patients today would rather book in a few clicks than make a phone call at all. What was needed was a way to run the entire booking flow — choosing a service and provider, reserving a slot, and paying a deposit — online and without the receptionist as a bottleneck, while still guaranteeing no double-bookings or scheduling conflicts.</p>

<h3>The solution: a multi-channel booking system</h3>
<p>The solution was an atomic booking engine that guarantees two people can never reserve the same time slot, paired with three ways for patients to book:</p>
<ul>
<li><strong>Website</strong> — booking directly from each clinic's or salon's page</li>
<li><strong>Bale bot</strong> — a step-by-step conversational flow for booking inside the Bale messenger</li>
<li><strong>Bale mini-app</strong> — a full booking application that opens inside Bale, no separate app install needed</li>
</ul>
<p>Each business (clinic or salon) manages its own calendar, staff, services and multi-shift working hours in its own panel, fully independent from every other business on the platform.</p>

<h3>Patient / customer panel</h3>
<p>Patients can search for a doctor or salon, book an appointment, reschedule or cancel it if needed, pay a deposit, and join a waitlist on fully-booked days. After each visit, they can leave a rating and review. Their full appointment and payment history is available in the same account.</p>

<h3>Doctor / receptionist panel</h3>
<p>This panel is the clinic's or salon's daily control room: a calendar and appointment list, multi-shift working hours and holidays, a patient list, waitlist and review management, performance reports, staff management, and subscription status — all in one place.</p>

<h3>System admin panel</h3>
<p>The platform admin manages every active business, user, payment, discount code, broadcast message and review from this panel, views activity reports, and can log in as a business owner when needed — for fast support, for example.</p>

<h3>Payments, reminders and trust</h3>
<p>Deposits and subscription payments go through the ZarinPal gateway. The system automatically sends SMS reminders before every appointment, and asks patients for a rating and review after busy days. To build user trust, an Iranian e-trust seal (Enamad) and the business's legal information appear in the site footer and on invoices. A built-in health check (`app:doctor`) verifies the database connection, SMS, payment gateway, Bale integration, cron and backups before every installation goes live, so the system is never activated with a broken piece.</p>

<h3>Technologies used</h3>
<ul>
<li><strong>Laravel 12</strong> — the core server-side framework</li>
<li><strong>Livewire 4</strong> — for the site and management panel pages, without full reloads</li>
<li><strong>Vue 3</strong> — for the booking app shared between the website and the Bale mini-app</li>
<li><strong>Tailwind CSS 4</strong> — UI design</li>
<li><strong>MySQL 8</strong> — the primary database</li>
<li><strong>Bale API</strong> — the booking bot and mini-app inside the Bale messenger</li>
<li><strong>ZarinPal</strong> — online payment gateway for deposits and subscriptions</li>
<li><strong>Kavenegar</strong> — login and appointment-reminder SMS</li>
<li><strong>Jalali calendar (morilog/jalali)</strong> — every date shown in the Persian calendar</li>
</ul>

<h3>Summary and outcome</h3>
<p>Nobatyar shows how traditional, phone-based booking can become a fast, error-free online experience — not by removing the receptionist, but by lightening their workload. Its multi-tenant, multi-channel design (website, Bale, mini-app) makes it usable for any clinic or salon, from a single small practice to a multi-branch chain.</p>
HTML,
                ],

                'client' => [
                    'fa' => 'نوبت‌یار',
                    'en' => 'Nobatyar',
                ],
                'role' => [
                    'fa' => 'توسعه‌دهنده Full-Stack (طراحی و پیاده‌سازی موتور رزرو، پنل‌ها، بات بله و مینی‌اپ)',
                    'en' => 'Full-Stack Developer (design and implementation of the booking engine, panels, Bale bot and mini-app)',
                ],

                'category' => 'service',
                'tech' => [
                    'Laravel 12', 'Livewire 4', 'Vue 3', 'Tailwind CSS 4', 'MySQL 8',
                    'Bale API', 'ZarinPal', 'Kavenegar SMS',
                ],

                'is_active' => true,
                'is_featured' => true,

                'meta_title' => [
                    'fa' => 'نوبت‌یار | سامانه‌ی نوبت‌دهی آنلاین برای مطب، کلینیک و سالن',
                    'en' => 'Nobatyar | Online Appointment Booking System for Clinics & Salons',
                ],
                'meta_description' => [
                    'fa' => 'طراحی و توسعه‌ی نوبت‌یار با Laravel و Vue؛ سامانه‌ی نوبت‌دهی آنلاین چندکسب‌وکاره از سایت، بات بله و مینی‌اپ بله، با پرداخت آنلاین، یادآور خودکار و پنل مدیریت کامل.',
                    'en' => 'Design and development of Nobatyar with Laravel and Vue: a multi-tenant online appointment booking system across the website, the Bale bot and a Bale mini-app, with online payment, automatic reminders and a full management panel.',
                ],
                'is_indexable' => true,
            ]
        );
    }
}
