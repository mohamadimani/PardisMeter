<?php

namespace Database\Seeders;

/**
 * php artisan db:seed --class=AddMoreProjectStoriesSeeder
 *
 * The rest of the portfolio, rewritten as challenge → solution → result in the
 * customer's language: Dr. Ezzat Shabani, CafeCode, the Takestan news portal
 * and Bambo Web itself. Every fact comes from the description it replaces;
 * nothing is added that the old text did not already say.
 *
 * Same safety rules as AddProjectStoriesSeeder, whose helpers this reuses:
 * only the description changes, projects are found by slug and never created,
 * the old text is backed up to storage/app/seeder-backups, and running it again
 * changes nothing.
 */
class AddMoreProjectStoriesSeeder extends AddProjectStoriesSeeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمونه‌کارها: بازنویسی دکتر شبانی، کافه‌کد، تاکستان و بامبو وب (چالش ← راه‌حل ← نتیجه)';

    public function run(): void
    {
        $this->rewrite(
            'Dr. Ezzat Shabani',
            fa: ['dr-ezzat-shabani-website'],
            en: ['dr-ezzat-shabani-website'],
            description: ['fa' => $this->shabaniFa(), 'en' => $this->shabaniEn()],
        );

        $this->rewrite(
            'CafeCode',
            fa: ['کافه-کد-لندینگ-پیج-و-سیستم-رزرو-برای-فضای-کار-اشتراکی-برنامه-نویسان'],
            en: ['cafecode-a-coworking-cafe-website-that-actually-books-tables'],
            description: ['fa' => $this->cafeFa(), 'en' => $this->cafeEn()],
        );

        $this->rewrite(
            'Takestan',
            fa: ['پایگاه-اطلاع-رسانی-امام-جمعه-شهر-تاکستان'],
            en: ['friday-imam-of-takestan-news-portal'],
            description: ['fa' => $this->takestanFa(), 'en' => $this->takestanEn()],
        );

        $this->rewrite(
            'Bambo Web',
            fa: ['بامبو-وب-سایت-چندزبانه-با-محاسبه-گر-قیمت-آنلاین'],
            en: ['bambo-web-multilingual-site-with-a-live-price-calculator'],
            description: ['fa' => $this->bamboFa(), 'en' => $this->bamboEn()],
        );

        $this->saveBackup();
    }

    /* Dr. Ezzat Shabani ------------------------------------------------------ */

    protected function shabaniFa(): string
    {
        return <<<'HTML'
<p>وب‌سایت شخصی و مستقل دکتر عزت شبانی، متخصص زنان، زایمان و درمان ناباروری در مشهد.</p>

<h3>چالش</h3>
<p>نوبت‌های مطب پیش از این از طریق سامانه‌های عمومی نوبت‌دهی مدیریت می‌شد. مطب چهره‌ی مستقل خودش را در اینترنت نداشت و مسیر بیمار — از آشنایی با خدمات تا گرفتن نوبت، پرداخت و دریافت جواب آزمایش‌ها — در یک جا جمع نبود. هدف، سایتی بود که هم چهره‌ی حرفه‌ای و قابل‌اعتماد مطب را نشان دهد و هم کل این مسیر را بدون واسطه فراهم کند؛ برای بیماران داخلی و خارجی.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>نوبت‌دهی آنلاین از روی برنامه‌ی واقعی مطب</strong> — انتخاب خدمت، روز و ساعت؛ ساعت انتخاب‌شده تا پایان پرداخت برای بیمار نگه داشته می‌شود.</li>
<li><strong>پرداخت آنلاین</strong> — پرداخت کامل یا بیعانه با زرین‌پال، و بازگشت وجه طبق قوانین لغو مطب.</li>
<li><strong>پنل اختصاصی بیمار</strong> — ورود بدون رمز با کد پیامکی؛ مشاهده، لغو یا جابه‌جایی نوبت، دریافت امن فایل‌ها و جواب آزمایش‌ها، و ثبت نظر.</li>
<li><strong>پیامک خودکار</strong> — تأیید نوبت و یادآوری یک روز قبل از مراجعه.</li>
<li><strong>ویترین حرفه‌ای مطب</strong> — طراحی آرام با رنگ‌های فیروزه‌ای و یاسی، ویدیوی تمام‌صفحه، معرفی خدمات و مقالات آموزشی، گالری موفقیت‌ها و نظرات بیماران؛ سه‌زبانه (فارسی، انگلیسی، عربی) و کاملاً واکنش‌گرا.</li>
<li><strong>پنل مدیریت مطب</strong> — داشبورد نوبت‌ها، پرداخت‌ها و درآمد؛ تقویم و ساعت کاری؛ پرونده‌ی بیماران؛ مدیریت کامل محتوا بدون نیاز به برنامه‌نویس؛ و دسترسی جدا برای دکتر و هر منشی.</li>
<li><strong>امنیت و سئو</strong> — فایل‌های پزشکی خصوصی و فقط در دسترس بیمار و کادر مجاز، رمزنگاری اطلاعات حساس، نقشه‌ی سایت و تنظیمات چندزبانه برای گوگل، و پیش‌نمایش زیبای لینک در پیام‌رسان‌ها.</li>
</ul>

<h3>نتیجه</h3>
<p>وب‌سایتی که حالا هم ویترین حرفه‌ای مطب دکتر عزت شبانی است و هم کارهای روزمره‌ی مطب را ساده کرده است: بیماران در هر ساعت از شبانه‌روز نوبت می‌گیرند و پرداخت می‌کنند، یادآوری‌ها خودکار ارسال می‌شود و تیم مطب همه‌چیز را از یک پنل ساده مدیریت می‌کند.</p>

<p><small>فناوری: Laravel، Filament، Livewire، Alpine.js، Tailwind CSS و MySQL، با زرین‌پال برای پرداخت و کاوه‌نگار برای پیامک؛ همراه با بیش از ۲۰۰ تست خودکار و انتشار خودکار با بررسی سلامت سایت پس از هر انتشار.</small></p>
HTML;
    }

    protected function shabaniEn(): string
    {
        return <<<'HTML'
<p>The independent personal website of Dr. Ezzat Shabani, an obstetrician-gynaecologist and fertility specialist in Mashhad, Iran.</p>

<h3>The challenge</h3>
<p>The clinic's appointments used to be handled through public booking platforms. It had no independent presence of its own online, and the patient's journey — learning about treatments, booking, paying and receiving test results — was not in one place. The goal was a website that presents the clinic professionally and brings that whole journey together without intermediaries, for local and international patients alike.</p>

<h3>The solution</h3>
<ul>
<li><strong>Online booking from the clinic's real schedule</strong> — choose a service, day and time; the chosen slot is held while the patient pays.</li>
<li><strong>Online payment</strong> — a full payment or a deposit through Zarinpal, with refunds handled according to the clinic's cancellation rules.</li>
<li><strong>A private patient portal</strong> — password-free login with an SMS code; view, cancel or reschedule appointments, receive files and test results securely, and leave a review.</li>
<li><strong>Automatic SMS</strong> — booking confirmations and a reminder the day before the visit.</li>
<li><strong>A professional shop window</strong> — calm teal and lavender design, a full-screen video, services and health articles, a success gallery and patient reviews; in Persian, English and Arabic, fully responsive.</li>
<li><strong>A clinic admin panel</strong> — a dashboard of appointments, payments and revenue; calendar and working hours; patient records; full content management with no developer needed; and separate permissions for the doctor and each secretary.</li>
<li><strong>Security and SEO</strong> — medical files kept private to the patient and authorised staff, sensitive data encrypted, a sitemap and multilingual setup for Google, and attractive link previews in messaging apps.</li>
</ul>

<h3>The result</h3>
<p>The website is now both a professional showcase for Dr. Ezzat Shabani's clinic and a tool that simplifies its daily work: patients book and pay around the clock, reminders go out automatically, and the clinic team manages everything from one simple panel.</p>

<p><small>Built with Laravel, Filament, Livewire, Alpine.js, Tailwind CSS and MySQL, with Zarinpal for payments and Kavenegar for SMS — plus more than 200 automated tests and automatic deployment with a health check after every release.</small></p>
HTML;
    }

    /* CafeCode ---------------------------------------------------------------- */

    protected function cafeFa(): string
    {
        return <<<'HTML'
<p>کافه‌کُد کافه‌ای است برای برنامه‌نویس‌هایی که می‌آیند تا کار کنند: اینترنت سریع، پریز برق کنار هر صندلی، قهوه‌ی خوب و میزی که می‌شود کل روز نگهش داشت. این پروژه لندینگ‌پیج و سیستم رزرو میز آن است.</p>

<h3>چالش</h3>
<p>مخاطب این سایت خودش توسعه‌دهنده است؛ کسی که ادعای بازاریابی را باور نمی‌کند، کنسول مرورگر را باز می‌کند و کندی یا بدقلقی سایت را همان لحظه حس می‌کند. سایتی که فقط بگوید «اینترنت پرسرعت داریم» و آخرش یک شماره‌تلفن بدهد، اعتماد این مخاطب را نمی‌گیرد.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>اثبات به‌جای ادعا</strong> — به‌جای جمله‌ی تبلیغاتی، یک کارت ترمینال بالای صفحه عدد واقعی پهنای باند، پینگ، وضعیت برق و تعداد میز آزاد را نشان می‌دهد.</li>
<li><strong>رزرو میز روی نقشه‌ی زنده‌ی سالن</strong> — ۳۲ میز روی یک نقشه‌ی تعاملی با تفکیک «منطقه‌ی تمرکز» و «منطقه‌ی گفت‌وگو»؛ با انتخاب تاریخ و ساعت، میزهای رزروشده مشخص می‌شوند.</li>
<li><strong>رزرو چهارمرحله‌ای</strong> — اعتبارسنجی زنده، محاسبه‌ی لحظه‌ای قیمت، تخفیف خودکار «اولین جلسه رایگان» و صدور کد پیگیری.</li>
<li><strong>زبان آشنای برنامه‌نویس‌ها</strong> — جست‌وجوی سریع کل سایت با Ctrl+K، و دو تم روشن و تیره که تا وقتی کاربر انتخاب نکرده از تنظیمات سیستم‌عاملش پیروی می‌کند.</li>
<li><strong>سبک و بی‌وابستگی</strong> — بدون فریم‌ورک، افزونه و مرحله‌ی build؛ همه‌ی آیکون‌ها به‌صورت کد کشیده شده‌اند و هیچ فایل تصویری دانلود نمی‌شود.</li>
<li><strong>کنترل کیفیت خودکار</strong> — ابزاری که خوانایی تک‌تک متن‌ها را در برابر رنگ واقعی پس‌زمینه‌شان، در ۱۶ ترکیب صفحه و تم و دستگاه، می‌سنجد. سه ایراد واقعی که با چشم دیده نمی‌شد پیدا و پیش از تحویل رفع شد.</li>
</ul>

<h3>نتیجه</h3>
<p>سایتی که اعتماد مخاطب سخت‌گیرش را در همان چند ثانیه‌ی اول می‌گیرد و او را به‌جای یک شماره‌تلفن، تا یک رزرو واقعی می‌رساند. وزن کل صفحه ۶۲ کیلوبایت است و در ۰٫۲۸ ثانیه آماده‌ی استفاده می‌شود؛ با صفر خطای کنسول، صفر مشکل خوانایی در هر دو تم، و بدون اسکرول افقی در هیچ اندازه‌ی صفحه‌ای.</p>

<p><small>فناوری: HTML5، CSS3 و JavaScript خالص، SVG دست‌نویس، قلم‌های وزیرمتن و JetBrains Mono، و داده‌ی ساخت‌یافته‌ی Schema.org و Open Graph.</small></p>
HTML;
    }

    protected function cafeEn(): string
    {
        return <<<'HTML'
<p>CafeCode is a cafe where programmers come to work: fast internet, power at every seat, good coffee, and a table you can keep for the whole day. This project is its landing page and table-booking system.</p>

<h3>The challenge</h3>
<p>Its customers are developers — people who are naturally sceptical of marketing claims, who open the browser console, and who notice immediately when a website is slow or clumsy. A site that just says "we have fast internet" and ends with a phone number does not earn their trust.</p>

<h3>The solution</h3>
<ul>
<li><strong>Proof instead of claims</strong> — rather than a slogan, a small terminal window at the top of the page shows the real numbers: bandwidth, latency, power status and how many tables are free right now.</li>
<li><strong>Book a table on a live floor plan</strong> — 32 tables on an interactive map, split into a quiet zone and a talking zone; booked tables show up as soon as a date and time are picked.</li>
<li><strong>A four-step booking flow</strong> — live validation, a price that updates as you go, an automatic first-visit discount and a confirmation code at the end.</li>
<li><strong>The audience's own language</strong> — jump anywhere on the site with Ctrl + K, and light and dark themes that follow the visitor's system setting until they choose.</li>
<li><strong>Light, with no dependencies</strong> — no frameworks, plugins or build tools; every icon is drawn as code, so there are no image files to download.</li>
<li><strong>Automated quality checks</strong> — a tool that measures the readability of every piece of text against the colour actually behind it, across 16 combinations of page, theme and device. It found three real problems no one would have spotted by eye, all fixed before delivery.</li>
</ul>

<h3>The result</h3>
<p>A site that earns a demanding audience's trust in the first few seconds and takes them to a real booking instead of a phone number. The whole page weighs 62 KB and is ready to use in 0.28 seconds — with zero console errors, zero readability issues in either theme, and no horizontal scrolling on any screen size.</p>

<p><small>Built with plain HTML5, CSS3 and JavaScript, hand-drawn SVG, the Vazirmatn and JetBrains Mono typefaces, and Schema.org and Open Graph structured data.</small></p>
HTML;
    }

    /* Takestan ----------------------------------------------------------------- */

    protected function takestanFa(): string
    {
        return <<<'HTML'
<p>پایگاه اطلاع‌رسانی دفتر امام جمعه‌ی شهر تاکستان؛ مرجعی برای انتشار خطبه‌ها، اخبار، بیانیه‌ها و پاسخ به پرسش‌های مردم، که از صفر و بدون قالب آماده ساخته شد.</p>

<h3>چالش</h3>
<p>دفتر امام جمعه پیش از این راه منظمی برای انتشار محتوا نداشت؛ خطبه‌ها روی کاغذ می‌ماند، اخبار در کانال‌های پیام‌رسان پخش و گم می‌شد و مراجعات مردمی تلفنی و بدون سابقه انجام می‌گرفت. نیاز، یک مرجع واحد و ماندگار بود: جایی که هر خطبه، خبر و بیانیه با تاریخ و دسته‌بندی بایگانی شود، فایل صوتی و تصویری‌اش کنارش بماند و سال‌ها بعد هم قابل جست‌وجو باشد — و کارکنان دفتر بتوانند بدون برنامه‌نویس اداره‌اش کنند.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>بایگانی منظم و قابل جست‌وجو</strong> — خطبه‌ها، اخبار، بیانیه‌ها و گالری‌های صوتی و تصویری با تاریخ و دسته‌بندی، جست‌وجوی متنی و بارگذاری تدریجی با اسکرول.</li>
<li><strong>مراجعات مردمی با سابقه</strong> — مردم پرسش شرعی یا درخواست ملاقات ثبت می‌کنند و بدون ثبت‌نام کد پیگیری می‌گیرند؛ پاسخ‌ها در بایگانی عمومی منتشر می‌شوند.</li>
<li><strong>همه‌چیز از پنل</strong> — عنوان و اطلاعات تماس دفتر، برنامه‌ی هفتگی نماز جمعه، مناسبت‌های تقویم، قلم متن و رنگ‌بندی کل سایت (هشت تم، از جمله چهار تم فصلی) بدون دست زدن به کد تنظیم می‌شوند.</li>
<li><strong>پنل فارسی و ساده</strong> — ورود با شماره‌ی موبایل، دو سطح دسترسی «مدیر» و «خبرنگار»، تاریخ‌های شمسی، زباله‌دان قابل بازیابی و پشتیبان‌گیری خودکار از دیتابیس.</li>
<li><strong>تمرکز بر مخاطب ایرانی</strong> — نمایش هم‌زمان تاریخ شمسی، قمری و میلادی با مناسبت روز، و اوقات شرعی تاکستان با برجسته شدن وقت بعدی.</li>
<li><strong>مستقل و پایدار</strong> — اوقات شرعی روی خود سرور و به روش مؤسسه‌ی ژئوفیزیک دانشگاه تهران محاسبه می‌شود و قلم‌ها روی خود سرور میزبانی می‌شوند، پس قطعی یک سرویس بیرونی سایت را از کار نمی‌اندازد. سایت روی ساده‌ترین هاست اشتراکی و بدون ابزار توسعه اجرا می‌شود.</li>
</ul>

<h3>نتیجه</h3>
<p>دفتر امام جمعه حالا یک مرجع واحد و ماندگار دارد: هر خطبه و خبر همراه فایل‌هایش بایگانی و قابل جست‌وجوست، مراجعات مردمی با کد پیگیری سابقه دارند، و کارکنان دفتر کل سایت را — تا رنگ‌بندی و قلم — بدون برنامه‌نویس اداره می‌کنند.</p>

<p><small>فناوری: PHP و MySQL بدون Node.js و مرحله‌ی build؛ همراه با بیش از ۵۴۰ تست خودکار و انتشار خودکار از Git.</small></p>
HTML;
    }

    protected function takestanEn(): string
    {
        return <<<'HTML'
<p>The news and content portal of the office of the Friday Imam of Takestan, Iran — a single home for Friday sermons, news, official statements and answers to the public's questions, built from scratch with no off-the-shelf theme.</p>

<h3>The challenge</h3>
<p>The office had no organised way to publish. Sermons stayed on paper, news was scattered across messaging channels and lost, and requests from the public came in by phone with no record kept. What it needed was one lasting reference: every sermon, news item and statement archived by date and category, with its audio and video beside it, still searchable years later — and run by the office's own staff, without a developer.</p>

<h3>The solution</h3>
<ul>
<li><strong>An organised, searchable archive</strong> — sermons, news, statements and audio and photo galleries by date and category, with full-text search and lazy loading as you scroll.</li>
<li><strong>Public requests with a record</strong> — people submit religious questions or appointment requests and get a tracking code with no sign-up; answers are published to a public archive.</li>
<li><strong>Everything from the panel</strong> — the office's details, the weekly Friday prayer schedule, calendar occasions, the typeface and the whole colour scheme (eight themes, four of them seasonal) are set without touching code.</li>
<li><strong>A simple Persian admin panel</strong> — mobile-number login, two roles (administrator and reporter), Persian dates throughout, a trash with restore, and automatic database backups.</li>
<li><strong>Made for its audience</strong> — Persian, Hijri and Gregorian dates side by side with the day's occasion, and Takestan's prayer times with the next one highlighted.</li>
<li><strong>Independent and dependable</strong> — prayer times are computed on the server using the University of Tehran Geophysics method and fonts are self-hosted, so an outage elsewhere never takes the site down. It runs on the simplest shared host with no development tooling.</li>
</ul>

<h3>The result</h3>
<p>The office now has one lasting reference: every sermon and news item is archived with its files and can be searched, public requests have a tracking code and a record, and the staff run the entire site — down to its colours and typeface — without a developer.</p>

<p><small>Built with PHP and MySQL, with no Node.js and no build step — plus over 540 automated tests and automatic deployment from Git.</small></p>
HTML;
    }

    /* Bambo Web ---------------------------------------------------------------- */

    protected function bamboFa(): string
    {
        return <<<'HTML'
<p>بامبو وب وب‌سایت رسمی و ویترین کاری خودمان است؛ جایی که تصمیم‌های فنی‌اش را بدون سفارش‌دهنده و بدون محدودیت بودجه گرفتیم، و دقیقاً به همین دلیل نشان می‌دهد وقتی دستمان باز باشد چه می‌سازیم.</p>

<h3>چالش</h3>
<p>یک سایت معرفی خدمات، مشتری نمی‌آورد؛ فقط مشتری‌ای را که قبلاً آمده نگه می‌دارد یا از دست می‌دهد. سه مسئله را باید حل می‌کردیم:</p>
<ul>
<li>بازدیدکننده‌ای که می‌خواهد بداند «چقدر؟» و حاضر نیست برای یک عدد تماس بگیرد؛</li>
<li>مخاطبی که فارسی، انگلیسی، عربی، اردو یا پشتو می‌خواند و باید سایت را در جهت درست زبان خودش ببیند؛</li>
<li>و صاحب سایتی که نباید برای عوض کردن یک رنگ یا یک متن منتظر برنامه‌نویس بماند.</li>
</ul>

<h3>راه‌حل</h3>
<ul>
<li><strong>محاسبه‌گر قیمت آنلاین</strong> — بازدیدکننده نوع سایتش را انتخاب می‌کند، امکاناتی را که می‌خواهد تیک می‌زند و جمع هزینه لحظه‌ای جلوی چشمش بالا و پایین می‌رود. کاتالوگش هفتاد ماژول در هفت دسته است، همه از پنل مدیریت می‌شود، و کل محاسبه در مرورگر انجام می‌شود تا هیچ کلیکی منتظر سرور نماند.</li>
<li><strong>پنج زبان، نه یک ترجمه</strong> — هر محتوا در هر زبان جداگانه ذخیره می‌شود، آدرس‌ها زبان‌دارند، چیدمان بسته به زبان راست‌به‌چپ یا چپ‌به‌راست می‌شود و تاریخ‌ها برای مخاطب فارسی شمسی‌اند.</li>
<li><strong>پنلی که واقعاً کنترل می‌دهد</strong> — پالت رنگی و قلم سایت از داخل پنل عوض می‌شوند و بلافاصله روی سایت می‌نشینند. منو، صفحات، مقالات، نمونه‌کارها، نظرات مشتریان و کل تنظیمات سئو هم از همان‌جا مدیریت می‌شوند.</li>
<li><strong>سئو و سرعت</strong> — نقشه‌ی سایت، تگ‌های hreflang برای پنج زبان، داده‌ی ساخت‌یافته و متای اختصاصی هر صفحه؛ جاوااسکریپت سنگین فقط در صفحه‌هایی بارگذاری می‌شود که واقعاً لازمش دارند.</li>
</ul>

<h3>نتیجه</h3>
<p>سایتی که به‌جای دعوت به تماس، به سؤال اصلی مشتری همان‌جا جواب می‌دهد، روی پنج بازار زبانی کار می‌کند، و نگهداری روزمره‌اش هیچ نیازی به برنامه‌نویس ندارد. استقرار هم خودکار است: هر تغییر روی مخزن، بدون دخالت دستی روی سرور می‌نشیند.</p>
HTML;
    }

    protected function bamboEn(): string
    {
        return <<<'HTML'
<p>Bambo Web is our own site and shop window — the one project where the technical decisions were ours alone, with no client and no budget ceiling. That is exactly why it shows what we build when nothing is in the way.</p>

<h3>The challenge</h3>
<p>A services website does not win customers; it keeps or loses the ones who already arrived. Three things needed solving:</p>
<ul>
<li>a visitor who wants to know "how much?" and will not pick up the phone for a number;</li>
<li>an audience reading in Persian, English, Arabic, Urdu or Pashto, each of whom should see the page laid out in their own direction;</li>
<li>and an owner who should not have to wait on a developer to change a colour or a sentence.</li>
</ul>

<h3>The solution</h3>
<ul>
<li><strong>A live price calculator</strong> — the visitor picks a site type, ticks the features they want, and the total moves in front of them as they go. The catalogue holds seventy modules in seven groups, all managed from the panel, and the whole calculation runs in the browser so no click waits on the server.</li>
<li><strong>Five languages, not one translation</strong> — every piece of content is stored separately per language, URLs carry their locale, the layout flips between right-to-left and left-to-right, and dates use the Solar Hijri calendar for Persian readers.</li>
<li><strong>A panel that genuinely hands over control</strong> — the colour palette and the typeface are switched from inside the panel and take effect immediately. Menus, pages, articles, portfolio entries, testimonials and the full SEO configuration are managed from the same place.</li>
<li><strong>SEO and speed</strong> — a sitemap, hreflang tags for all five languages, structured data and per-page metadata; heavy JavaScript loads only on the pages that actually need it.</li>
</ul>

<h3>The result</h3>
<p>A site that answers the customer's real question where they are standing, instead of inviting them to call. It works across five language markets, and its day-to-day upkeep needs no developer at all. Deployment is automatic too: every change to the repository lands on the server with no manual step.</p>
HTML;
    }
}
