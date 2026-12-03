<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * php artisan db:seed --class=AddClinicBookingArticleSeeder
 *
 * «نوبت‌دهی آنلاین مطب؛ سایت اختصاصی یا سامانه‌ی عمومی؟» — for doctors
 * searching "نوبت دهی آنلاین مطب", "سایت نوبت دهی پزشک", "نرم افزار نوبت
 * دهی مطب". Fair to the public booking platforms (named generically, no
 * claims about any one of them or its fees) and leads to the مطب یار page.
 *
 * Every feature described for a dedicated site is one مطب یار has (see the
 * matabyar listing in the DrShabani project).
 *
 * The featured image ships with the seeder (assets/online-clinic-booking.jpg,
 * 1672×941, like the other article covers) and is copied to the public disk
 * only when the article has no image yet, so a replacement uploaded in the
 * panel is kept.
 *
 * Safe to run more than once: matched by its Persian slug and updated in
 * place; the category and tags are reused if they exist.
 */
class AddClinicBookingArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: نوبت‌دهی آنلاین مطب؛ سایت اختصاصی یا سامانه‌ی عمومی؟ (با عکس)';

    protected const SLUG = 'نوبت-دهی-آنلاین-مطب';

    protected const IMAGE = 'articles/online-clinic-booking.jpg';

    public function run(): void
    {
        $category = Category::query()->type('article')->where('slug->fa', 'blog')->first()
            ?? Category::query()->type('article')->oldest('id')->first()
            ?? Category::create([
                'type' => 'article',
                'name' => ['fa' => 'مقالات', 'en' => 'Articles'],
                'slug' => ['fa' => 'blog', 'en' => 'blog'],
                'is_active' => true,
            ]);

        $article = Article::query()->where('slug->fa', self::SLUG)->first() ?? new Article();

        $article->fill([
            'category_id' => $category->id,
            'user_id' => $article->user_id ?? User::query()->oldest('id')->value('id'),

            'title' => [
                'fa' => 'نوبت‌دهی آنلاین مطب؛ سایت اختصاصی بگیرم یا سامانه‌ی عمومی؟',
                'en' => 'Online Booking for Your Clinic: Your Own Website or a Public Booking Platform?',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'online-appointment-booking-for-clinics',
            ],
            'excerpt' => [
                'fa' => 'بیمارها دیگه ترجیح می‌دن نوبت رو آنلاین بگیرن، نه با ده بار تماس با منشی. ولی کدوم راه بهتره: ثبت‌نام در سامانه‌های عمومی نوبت‌دهی، یا سایت اختصاصی مطب با نوبت‌دهی و پرداخت آنلاین؟ این راهنما مزایا و معایب هر دو رو منصفانه کنار هم می‌ذاره و می‌گه کدوم برای مطب تو مناسب‌تره.',
                'en' => 'Patients would rather book online than call the front desk ten times. But which route is better for a clinic: a listing on a public booking platform, or a website of your own with online booking and payment? This guide lays out the pros and cons of both, fairly, and helps you decide which suits your practice.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            'featured_image_alt' => [
                'fa' => 'نوبت‌دهی آنلاین مطب: مقایسه‌ی سایت اختصاصی پزشک و سامانه‌ی عمومی نوبت‌دهی',
                'en' => 'Online clinic booking: a doctor’s own website compared with a public booking platform',
            ],

            'meta_title' => [
                'fa' => 'نوبت دهی آنلاین مطب | سایت اختصاصی یا سامانه عمومی؟',
                'en' => 'Online Clinic Booking | Own Website or Booking Platform?',
            ],
            'meta_description' => [
                'fa' => 'مقایسه‌ی سایت اختصاصی پزشک با سامانه‌های عمومی نوبت‌دهی اینترنتی: هزینه، برند، پیش‌پرداخت، پیامک یادآوری، اطلاعات بیماران و چک‌لیست امکانات یک سایت نوبت‌دهی خوب برای مطب.',
                'en' => 'A doctor’s own booking website compared with public online booking platforms: cost, branding, deposits, SMS reminders, patient data, and a checklist of what a good clinic booking site needs.',
            ],
            'meta_keywords' => [
                'fa' => 'نوبت دهی آنلاین مطب، سایت نوبت دهی پزشک، نرم افزار نوبت دهی مطب، نوبت دهی اینترنتی پزشک، طراحی سایت پزشکی، سایت اختصاصی پزشک، رزرو آنلاین نوبت',
                'en' => 'online clinic booking, doctor appointment website, medical website design, clinic booking software, online appointment scheduling, patient booking system',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $this->attachImage($article);

        $article->save();

        $tags = collect([
            ['fa' => 'نوبت‌دهی آنلاین', 'en' => 'Online Booking'],
            ['fa' => 'سایت پزشکی', 'en' => 'Medical Websites'],
            ['fa' => 'مطب یار', 'en' => 'Matab Yar'],
        ])->map(function (array $name): int {
            $tag = Tag::query()->where('type', 'article')->where('name->fa', $name['fa'])->first()
                ?? Tag::create(['type' => 'article', 'name' => $name]);

            return $tag->id;
        });

        $article->tags()->sync($tags->all());

        $this->command?->info('Article saved: /fa/articles/' . self::SLUG);
    }

    /** The bundled cover, unless the article already has one. */
    protected function attachImage(Article $article): void
    {
        if (filled($article->featured_image)) {
            return;
        }

        $source = database_path('seeders/assets/online-clinic-booking.jpg');

        if (! is_file($source)) {
            $this->command?->warn('Cover image not found, article saved without it.');

            return;
        }

        Storage::disk('public')->put(self::IMAGE, file_get_contents($source));
        $article->featured_image = self::IMAGE;
    }

    protected function bodyFa(): string
    {
        return <<<'HTML'
<p><strong>بیمار امروز قبل از هر کاری گوشی رو برمی‌داره. اگه بتونه همون لحظه، حتی ساعت ۱۱ شب، ساعت خالی رو ببینه و نوبتش رو قطعی کنه، دیگه سراغ مطبی نمی‌ره که فقط ساعت اداری تلفنش جواب می‌ده.</strong></p>

<p>برای نوبت‌دهی آنلاین مطب دو راه اصلی هست: ثبت‌نام در <strong>سامانه‌های عمومی نوبت‌دهی اینترنتی</strong>، یا داشتن <strong>سایت اختصاصی مطب</strong> که نوبت‌دهی و پرداخت آنلاین داره. هیچ‌کدوم برای همه بهترین نیست. توی این راهنما هر دو رو منصفانه کنار هم می‌ذاریم تا خودت تصمیم بگیری.</p>

<h2>سامانه‌های عمومی نوبت‌دهی چطور کار می‌کنن؟</h2>
<p>این سامانه‌ها یک سایت و اپ بزرگ دارن که پزشک‌های زیادی توش پروفایل دارن. بیمار تخصص یا اسم پزشک رو جستجو می‌کنه، پروفایل‌ها رو می‌بینه و از همون‌جا نوبت می‌گیره.</p>
<h3>مزایا</h3>
<ul>
<li><strong>راه‌اندازی سریع:</strong> بدون ساختن سایت، چند روزه پروفایلت فعال می‌شه.</li>
<li><strong>بیمار تازه از خود سامانه:</strong> کسی که دنبال «متخصص فلان در شهر من» می‌گرده و هنوز پزشکی رو نمی‌شناسه، ممکنه تو رو اونجا پیدا کنه.</li>
<li><strong>بدون هزینه‌ی ساخت:</strong> سایتی نمی‌سازی که بخوای نگهش داری.</li>
</ul>
<h3>معایب</h3>
<ul>
<li><strong>کنار رقبا دیده می‌شی:</strong> صفحه‌ی تو کنار ده پزشک هم‌تخصص دیگه‌ست؛ بیماری که اسم تو رو جستجو کرده، ممکنه با یک کلیک سراغ نفر بعدی بره.</li>
<li><strong>برند مال سامانه‌ست:</strong> بیمار یادش می‌مونه «از فلان سامانه نوبت گرفتم»، نه از مطب تو.</li>
<li><strong>کنترل محدود:</strong> قوانین رزرو، پیش‌پرداخت، لغو و پیامک‌ها رو سامانه تعیین می‌کنه، نه تو.</li>
<li><strong>هزینه‌ی ادامه‌دار:</strong> بسته به سامانه و قراردادش، ممکنه اشتراک ماهانه یا کارمزد داشته باشه؛ قبل از ثبت‌نام دقیق بپرس.</li>
</ul>

<h2>سایت اختصاصی مطب با نوبت‌دهی آنلاین</h2>
<p>یعنی یک سایت با نام و برند خودت، روی دامنه‌ی خودت، که هم معرفی حرفه‌ای مطبه و هم بیمار توش مستقیم نوبت می‌گیره و پرداخت می‌کنه.</p>
<h3>مزایا</h3>
<ul>
<li><strong>بیمار فقط تو رو می‌بینه:</strong> عکس، رزومه، خدمات، نمونه‌کارها و رضایت بیماران خودت؛ هیچ رقیبی کنارت نیست.</li>
<li><strong>قوانین دست خودته:</strong> نوع نوبت‌ها (ویزیت حضوری، مشاوره‌ی تلفنی و…)، ساعت کاری، روزهای تعطیل، حداقل فاصله تا نوبت و مهلت لغو رو خودت تعیین می‌کنی.</li>
<li><strong>پیش‌پرداخت به حساب خودت:</strong> با درگاه پرداخت خود مطب، پول مستقیم به حساب خودت واریز می‌شه و نوبت‌ها جدی‌تر گرفته می‌شن.</li>
<li><strong>اطلاعات بیمارها مال مطبه:</strong> روی هاست خودت ذخیره می‌شه و فایل‌ها و جواب آزمایش‌ها رو خصوصی برای هر بیمار می‌فرستی.</li>
<li><strong>دیده شدن در گوگل با اسم خودت:</strong> کسی که اسمت رو جستجو می‌کنه، اول سایت خودت رو می‌بینه.</li>
<li><strong>بیماران خارج از کشور:</strong> سایت می‌تونه چندزبانه باشه، با صفحه‌ی مخصوص هماهنگی بیماران خارجی.</li>
</ul>
<h3>معایب</h3>
<ul>
<li><strong>هزینه‌ی راه‌اندازی:</strong> ساختن و راه‌اندازی سایت هزینه داره، به‌علاوه‌ی هاست، دامنه و پنل پیامک.</li>
<li><strong>خودش بیمار تازه نمیاره:</strong> سایت باید معرفی بشه؛ از اینستاگرام، گوگل‌مپ، کارت ویزیت و سئو. بیشتر به درد بیمارهایی می‌خوره که تو رو می‌شناسن یا معرفی شدن.</li>
<li><strong>نگهداری:</strong> به‌روزرسانی و پشتیبانی می‌خواد؛ یا خودت، یا کسی که سایت رو برات ساخته.</li>
</ul>

<h2>مقایسه‌ی سریع</h2>
<table>
<thead><tr><th>موضوع</th><th>سامانه‌ی عمومی</th><th>سایت اختصاصی</th></tr></thead>
<tbody>
<tr><td>شروع کار</td><td>سریع، بدون ساخت</td><td>نیاز به طراحی و راه‌اندازی</td></tr>
<tr><td>بیمار تازه</td><td>از جستجوی داخل سامانه</td><td>از گوگل، اینستاگرام و معرفی</td></tr>
<tr><td>رقبا کنار تو</td><td>بله</td><td>نه</td></tr>
<tr><td>برند و دامنه</td><td>مال سامانه</td><td>مال خودت</td></tr>
<tr><td>قوانین رزرو و لغو</td><td>طبق سامانه</td><td>دست خودت</td></tr>
<tr><td>پیش‌پرداخت</td><td>طبق امکانات سامانه</td><td>با درگاه خود مطب</td></tr>
<tr><td>هزینه</td><td>اشتراک یا کارمزد (بسته به سامانه)</td><td>هزینه‌ی راه‌اندازی + نگهداری</td></tr>
</tbody>
</table>

<h2>کدوم برای مطب تو بهتره؟</h2>
<ul>
<li><strong>تازه مطب زدی و بیمار ثابت کمی داری:</strong> سامانه‌ی عمومی شروع خوبیه، چون بیمار تازه برات میاره.</li>
<li><strong>مطبت جاافتاده‌ست، بیمار ثابت داری و اینستاگرامت فعاله:</strong> سایت اختصاصی بیشتر به کارت میاد؛ بیمارهات رو مستقیم به سایت خودت می‌فرستی و دیگه کنار رقبا نیستی.</li>
<li><strong>خدمات طولانی یا پرهزینه داری:</strong> پیش‌پرداخت با قوانین خودت، نوبت‌های سوخته رو کم می‌کنه؛ سایت اختصاصی دستت رو بازتر می‌ذاره.</li>
<li><strong>بیمار از شهرهای دیگه یا خارج از کشور داری:</strong> سایت چندزبانه با صفحه‌ی مخصوص هماهنگی، کار رو خیلی راحت‌تر می‌کنه.</li>
</ul>
<p>خیلی از پزشک‌ها هم <strong>هر دو</strong> رو دارن: در سامانه‌ی عمومی حضور دارن تا بیمار تازه پیداشون کنه، و بیمارهای ثابت و معرفی‌شده رو به سایت خودشون می‌فرستن.</p>

<h2>چک‌لیست یک سایت نوبت‌دهی خوب برای مطب</h2>
<p>اگه سراغ سایت اختصاصی رفتی، این‌ها رو حتماً بخواه:</p>
<ul>
<li><strong>تقویم ساعت‌های خالی</strong> که بیمار خودش ببینه و انتخاب کنه، و ساعت انتخاب‌شده تا پرداخت برای اون نگه داشته بشه تا دو نفر هم‌زمان یک ساعت رو رزرو نکنن.</li>
<li><strong>ورود با شماره‌ی موبایل و کد پیامکی</strong>، بدون رمز عبور؛ بیمار مسن هم راحت واردش می‌شه.</li>
<li><strong>پیش‌پرداخت یا پرداخت کامل آنلاین</strong>، به انتخاب بیمار.</li>
<li><strong>پیامک تأیید و یادآوری روز قبل از نوبت.</strong></li>
<li><strong>لغو و جابه‌جایی توسط خود بیمار</strong>، فقط تا مهلتی که تو تعیین می‌کنی.</li>
<li><strong>پنل منشی</strong> که نوبت تلفنی و حضوری رو هم توی همون تقویم ثبت کنه؛ وگرنه دو تقویم موازی داری.</li>
<li><strong>پنل بیمار</strong> برای دیدن نوبت‌ها و دریافت فایل‌ها و جواب آزمایش‌ها.</li>
<li><strong>سرعت خوب روی موبایل و سئوی درست</strong>، چون بیشتر بیمارها با گوشی میان.</li>
</ul>
<p>برای فعال شدن درگاه پرداخت معمولاً به نماد اعتماد هم نیاز داری؛ مقاله‌ی <a href="/fa/articles/اینماد-چیست">اینماد چیست و چطور بگیریم؟</a> رو ببین.</p>

<h2>اشتباه‌های رایج</h2>
<ul>
<li><strong>لینک نوبت رو جایی نذاشتن:</strong> سایت رو ساختی ولی لینکش توی بیو اینستاگرام، پروفایل گوگل‌مپ و پیام خوش‌آمد واتس‌اپ نیست. اگه هنوز مطبت توی نقشه نیست، <a href="/fa/articles/ثبت-مغازه-در-گوگل-مپ-با-گوشی">ثبت مغازه در گوگل‌مپ با گوشی</a> رو ببین.</li>
<li><strong>بدون پیامک یادآوری:</strong> بیشترِ غیبت‌ها از فراموشیه، نه بی‌علاقگی. یک پیامک روز قبل، ارزون‌ترین راه کم کردنشه.</li>
<li><strong>دو تقویم جدا:</strong> نوبت‌های آنلاین یک‌جا، نوبت‌های تلفنی منشی توی دفتر؛ نتیجه‌اش نوبت تکراری و بیمار ناراضیه.</li>
<li><strong>سایت کند و شلوغ:</strong> بیماری که منتظر بالا اومدن صفحه می‌مونه، زنگ می‌زنه؛ یعنی همون کاری که قرار بود کم بشه.</li>
</ul>

<h2>مطب یار؛ سایت اختصاصی مطب، آماده</h2>
<p>ما برای همین نیاز <strong>مطب یار</strong> رو ساختیم: سایت اختصاصی پزشک با نام و برند خودت، با همه‌ی امکانات این چک‌لیست؛ نوبت‌دهی و پیش‌پرداخت آنلاین، ورود پیامکی، پیامک یادآوری، پنل بیمار، پنل منشی‌ها و سه زبان. دموش رو ببین و گزینه‌هایی که لازم داری (هاست، پنل پیامک، پشتیبانی) رو انتخاب کن: <a href="/fa/matabyar"><strong>آشنایی با مطب یار</strong></a>.</p>

<h2>سؤال‌های رایج</h2>
<h3>بیمارهای مسن با نوبت‌دهی آنلاین مشکل ندارن؟</h3>
<p>ورود با کد پیامکی و بدون رمز، کار رو براشون ساده می‌کنه. بیماری هم که ترجیح می‌ده زنگ بزنه، همچنان زنگ می‌زنه و منشی نوبتش رو توی همون تقویم ثبت می‌کنه.</p>
<h3>پیش‌پرداخت بیمار رو فراری نمی‌ده؟</h3>
<p>برای ویزیت‌های کوتاه می‌تونی پیش‌پرداخت رو اختیاری بذاری. برای خدمات طولانی یا پرهزینه، پیش‌پرداخت معمولاً نوبت‌ها رو جدی‌تر می‌کنه و ساعت‌هایی که بی‌استفاده می‌مونه رو کم می‌کنه.</p>
<h3>می‌تونم هم در سامانه‌ی عمومی باشم، هم سایت خودم رو داشته باشم؟</h3>
<p>بله، و خیلی‌ها همین کار رو می‌کنن. فقط مطمئن شو ساعت‌های دو سیستم با هم تداخل نداشته باشن؛ مثلاً بخشی از ساعت‌ها رو برای هر کدوم کنار بذار.</p>
<h3>هزینه‌ی سایت اختصاصی نوبت‌دهی چقدره؟</h3>
<p>بستگی به امکانات داره: این‌که هاست و دامنه داری یا نه، پنل پیامک می‌خوای یا نه، و پشتیبانی بعد از راه‌اندازی. برای مطب یار، گزینه‌ها رو در <a href="/fa/matabyar">صفحه‌ی مطب یار</a> انتخاب کن تا قیمت دقیق رو بگیم.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>Today’s patients reach for their phone first. If they can see a free slot and confirm it right away — even at 11pm — they won’t wait for a clinic whose phone is only answered during office hours.</strong></p>

<p>There are two main ways to take bookings online: a listing on a <strong>public online booking platform</strong>, or a <strong>website of your own</strong> with booking and payment built in. Neither is right for everyone. This guide puts them side by side, fairly, so you can decide.</p>

<h2>How public booking platforms work</h2>
<p>A platform runs one big website and app with many doctors listed on it. Patients search by specialty or name, browse profiles and book from there.</p>
<h3>Pros</h3>
<ul>
<li><strong>Quick to start:</strong> no website to build; your profile can be live within days.</li>
<li><strong>New patients from the platform itself:</strong> someone searching for “a specialist in my city” who doesn’t know any doctor yet may find you there.</li>
<li><strong>No build cost:</strong> there is no site of your own to maintain.</li>
</ul>
<h3>Cons</h3>
<ul>
<li><strong>You sit next to competitors:</strong> your page is shown beside other doctors in your specialty; a patient who searched for you is one click from someone else.</li>
<li><strong>The brand is the platform’s:</strong> patients remember the app they booked through, not your clinic.</li>
<li><strong>Limited control:</strong> booking rules, deposits, cancellations and messages are set by the platform.</li>
<li><strong>Ongoing cost:</strong> depending on the platform and its terms, there may be a subscription or a fee — ask before you sign up.</li>
</ul>

<h2>Your own clinic website with online booking</h2>
<p>A site under your own name and brand, on your own domain, that both presents your practice and lets patients book and pay directly.</p>
<h3>Pros</h3>
<ul>
<li><strong>Patients see only you:</strong> your photo, background, services, results and patient reviews — no competitors beside you.</li>
<li><strong>Your rules:</strong> you define appointment types (in-person visit, phone consultation and so on), hours, days off, minimum notice and the cancellation window.</li>
<li><strong>Deposits go to your account:</strong> with the clinic’s own payment gateway, money goes straight to you, and paid bookings are taken more seriously.</li>
<li><strong>Patient data stays with the clinic:</strong> it lives on your own hosting, and files and test results are shared privately with each patient.</li>
<li><strong>Found on Google under your own name:</strong> someone searching for you lands on your site first.</li>
<li><strong>Patients from abroad:</strong> the site can be multilingual, with a page for coordinating international patients.</li>
</ul>
<h3>Cons</h3>
<ul>
<li><strong>Setup cost:</strong> building and launching the site costs money, plus hosting, a domain and an SMS service.</li>
<li><strong>It doesn’t bring new patients by itself:</strong> it needs promoting — Instagram, Google Maps, business cards, SEO. It works best for patients who already know you or were referred.</li>
<li><strong>Upkeep:</strong> it needs updates and support, from you or from whoever built it.</li>
</ul>

<h2>Quick comparison</h2>
<table>
<thead><tr><th>Topic</th><th>Public platform</th><th>Your own site</th></tr></thead>
<tbody>
<tr><td>Getting started</td><td>Fast, nothing to build</td><td>Needs design and setup</td></tr>
<tr><td>New patients</td><td>From searches inside the platform</td><td>From Google, Instagram and referrals</td></tr>
<tr><td>Competitors beside you</td><td>Yes</td><td>No</td></tr>
<tr><td>Brand and domain</td><td>The platform’s</td><td>Yours</td></tr>
<tr><td>Booking and cancellation rules</td><td>Set by the platform</td><td>Set by you</td></tr>
<tr><td>Deposits</td><td>As the platform allows</td><td>Through your own gateway</td></tr>
<tr><td>Cost</td><td>Subscription or fee (varies)</td><td>Setup plus upkeep</td></tr>
</tbody>
</table>

<h2>Which suits your clinic?</h2>
<ul>
<li><strong>Newly opened, few regular patients:</strong> a public platform is a good start because it brings new patients.</li>
<li><strong>Established practice, regular patients, active Instagram:</strong> your own site pays off — you send patients straight to it and you are no longer listed beside competitors.</li>
<li><strong>Long or expensive treatments:</strong> deposits on your own terms cut no-shows; your own site gives you more freedom here.</li>
<li><strong>Patients from other cities or abroad:</strong> a multilingual site with a coordination page makes things much easier.</li>
</ul>
<p>Many doctors use <strong>both</strong>: a platform listing so new patients can find them, and their own site for regular and referred patients.</p>

<h2>Checklist for a good clinic booking site</h2>
<ul>
<li><strong>A calendar of free slots</strong> that patients pick from themselves, with the chosen slot held until payment so two people can’t book the same time.</li>
<li><strong>Sign-in with a mobile number and SMS code</strong>, no password — easy even for older patients.</li>
<li><strong>Online deposit or full payment</strong>, at the patient’s choice.</li>
<li><strong>A confirmation SMS and a reminder the day before.</strong></li>
<li><strong>Self-service cancellation and rescheduling</strong>, only up to the deadline you set.</li>
<li><strong>A front-desk panel</strong> where phone and walk-in bookings go into the same calendar — otherwise you run two calendars side by side.</li>
<li><strong>A patient panel</strong> for appointments, files and test results.</li>
<li><strong>Fast on mobile, with solid SEO</strong>, since most patients arrive on a phone.</li>
</ul>
<p>In Iran a payment gateway usually also requires the eNamad trust seal; see <a href="/en/articles/what-is-enamad">What is eNamad and how to get it</a>.</p>

<h2>Common mistakes</h2>
<ul>
<li><strong>Not sharing the booking link:</strong> the site exists, but the link isn’t in your Instagram bio, your Google Maps profile or your WhatsApp greeting. If your clinic isn’t on the map yet, see <a href="/en/articles/add-your-shop-to-google-maps">how to add your business to Google Maps from your phone</a>.</li>
<li><strong>No SMS reminders:</strong> most no-shows come from forgetting, not lack of interest; a message the day before is the cheapest fix.</li>
<li><strong>Two separate calendars:</strong> online bookings in one place, the front desk’s phone bookings in a notebook — the result is double bookings and unhappy patients.</li>
<li><strong>A slow, cluttered site:</strong> a patient left waiting for a page to load picks up the phone — exactly what the site was meant to reduce.</li>
</ul>

<h2>Matab Yar: a ready-made clinic website</h2>
<p>We built <strong>Matab Yar</strong> for exactly this: a doctor’s own website under their name and brand, with everything on the checklist above — online booking and deposits, SMS sign-in and reminders, a patient panel, front-desk accounts and three languages. See the demo and pick the options you need on the <a href="/fa/matabyar">Matab Yar page</a> (in Persian).</p>

<h2>Frequently asked questions</h2>
<h3>Do older patients struggle with online booking?</h3>
<p>Signing in with an SMS code and no password keeps it simple. Patients who prefer to call still can, and the front desk enters their booking in the same calendar.</p>
<h3>Will a deposit put patients off?</h3>
<p>For short visits you can make the deposit optional. For long or costly treatments, a deposit usually makes bookings more reliable and leaves fewer empty slots.</p>
<h3>Can I use a public platform and my own site at the same time?</h3>
<p>Yes, and many doctors do. Just make sure the two don’t offer the same hours twice — for example, set aside part of your schedule for each.</p>
<h3>How much does a dedicated booking site cost?</h3>
<p>It depends on what you need: whether you already have hosting and a domain, whether you want an SMS service set up, and what support you want after launch. For Matab Yar, choose your options on the <a href="/fa/matabyar">Matab Yar page</a> and we’ll give you an exact quote.</p>
HTML;
    }
}
