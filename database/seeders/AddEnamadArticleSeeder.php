<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddEnamadArticleSeeder
 *
 * «اینماد چیست و چطور بگیریم» — for people about to start selling online,
 * who are the site's customers. "اینماد چیست" and "اینماد سایت" are real,
 * frequent searches.
 *
 * eNamad's rules change from time to time, so the article explains the shape
 * of the process and what to prepare, states no fees, durations or star
 * criteria as fact, and points readers to the official enamad.ir for the
 * current details. A dated note says when it was written.
 *
 * Safe to run more than once: matched by its Persian slug and updated in
 * place; the category and tags are reused if they exist.
 */
class AddEnamadArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: اینماد چیست و چطور بگیریم؟';

    protected const SLUG = 'اینماد-چیست';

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
                'fa' => 'اینماد چیست و چطور بگیریم؟ راهنمای ساده برای فروشگاه‌های اینترنتی',
                'en' => 'What Is eNamad? A Plain-English Guide to Iran’s E-commerce Trust Seal',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'what-is-enamad',
            ],
            'excerpt' => [
                'fa' => 'اینماد همون نشانیه که پایین سایت‌های فروشگاهی می‌بینی و برای گرفتن درگاه پرداخت هم معمولاً لازمه. این راهنما به زبان ساده می‌گه اینماد چیه، چه چیزی رو تأیید می‌کنه و چه چیزی رو نه، قبل از درخواست چه چیزهایی باید آماده باشه، و مراحل کلی گرفتنش چطوره.',
                'en' => 'eNamad is the badge you see at the bottom of Iranian online stores, and payment gateways in Iran usually require it. This guide explains in plain English what eNamad is, what it does and doesn’t verify, what a site needs before applying, and how the process works.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            // Used once a featured image is uploaded from the admin panel.
            'featured_image_alt' => [
                'fa' => 'نماد اعتماد الکترونیکی (اینماد) در فوتر سایت فروشگاهی',
                'en' => 'The eNamad trust seal in an online store’s footer',
            ],

            'meta_title' => [
                'fa' => 'اینماد چیست و چطور بگیریم؟ | راهنمای ساده‌ی نماد اعتماد',
                'en' => 'What Is eNamad? Iran’s E-commerce Trust Seal Explained',
            ],
            'meta_description' => [
                'fa' => 'اینماد چیست، چه چیزی رو تأیید می‌کنه و چرا برای درگاه پرداخت لازمه؟ پیش‌نیازهای سایت قبل از درخواست، مراحل کلی گرفتن اینماد، دلایل رایج رد شدن و پرسش‌های رایج.',
                'en' => 'What eNamad is, what it verifies, and why Iranian payment gateways ask for it — plus what a website needs before applying, the overall process, common reasons for rejection and FAQs.',
            ],
            'meta_keywords' => [
                'fa' => 'اینماد چیست، اینماد سایت، نماد اعتماد الکترونیکی، گرفتن اینماد، شرایط اینماد، اینماد یک ستاره، درگاه پرداخت',
                'en' => 'eNamad, what is eNamad, Iran e-commerce trust seal, eNamad requirements, Iranian payment gateway, selling online in Iran',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'اینماد', 'en' => 'eNamad'],
            ['fa' => 'درگاه پرداخت', 'en' => 'Payment Gateway'],
            ['fa' => 'فروش اینترنتی', 'en' => 'Online Selling'],
        ])->map(function (array $name): int {
            $tag = Tag::query()->where('type', 'article')->where('name->fa', $name['fa'])->first()
                ?? Tag::create(['type' => 'article', 'name' => $name]);

            return $tag->id;
        });

        $article->tags()->sync($tags->all());

        $this->command?->info('Article saved: /fa/articles/' . self::SLUG);
    }

    protected function bodyFa(): string
    {
        return <<<'HTML'
<p><strong>اگه تصمیم گرفتی فروش اینترنتی رو جدی شروع کنی، خیلی زود به اسم «اینماد» برمی‌خوری: همون نشان کوچیکی که پایین سایت‌های فروشگاهی می‌بینی، و چیزی که شرکت‌های پرداخت معمولاً قبل از دادن درگاه پرداخت ازت می‌خوان.</strong></p>

<p>توی این راهنما به زبان ساده می‌گیم اینماد چیه، چه چیزی رو تأیید می‌کنه و چه چیزی رو نه، قبل از درخواست چه چیزهایی باید روی سایتت آماده باشه، و مراحل کلی گرفتنش چطوره.</p>

<blockquote>
<p>این راهنما در مهر ۱۴۰۵ نوشته شده. قوانین و مراحل اینماد هر از گاهی تغییر می‌کنه؛ برای جزئیات به‌روز، همیشه سایت رسمی <strong>enamad.ir</strong> رو ببین.</p>
</blockquote>

<h2>اینماد چیست؟</h2>
<p><strong>اینماد</strong> یا <strong>نماد اعتماد الکترونیکی</strong>، نشانیه که <strong>مرکز توسعه‌ی تجارت الکترونیکی</strong> (زیر نظر وزارت صنعت، معدن و تجارت) به سایت‌های فروش اینترنتی می‌ده. این نشان معمولاً پایین صفحه‌های سایت نمایش داده می‌شه و با کلیک روش، صفحه‌ای در سایت رسمی اینماد باز می‌شه که اطلاعات تأییدشده‌ی صاحب سایت رو نشون می‌ده.</p>

<h2>اینماد چه چیزی رو تأیید می‌کنه و چه چیزی رو نه؟</h2>
<p>اینماد تأیید می‌کنه که <strong>صاحب سایت مشخص و قابل پیگیریه</strong>: هویتش احراز شده و راه‌های تماس و آدرسش بررسی شده. یعنی اگه مشکلی پیش بیاد، مشتری می‌دونه طرف حسابش کیه و از چه راهی می‌تونه شکایت کنه.</p>
<p>ولی اینماد <strong>کیفیت محصولات یا خدمات رو تضمین نمی‌کنه.</strong> فقط می‌گه پشت این سایت یک فرد یا شرکت مشخص هست.</p>

<h2>چرا اینماد برای فروشگاه اینترنتی مهمه؟</h2>
<ul>
<li><strong>درگاه پرداخت:</strong> شرکت‌های پرداخت برای دادن درگاه پرداخت اینترنتی معمولاً اینماد رو لازم می‌دونن. شرایط دقیق رو هر شرکت خودش تعیین می‌کنه.</li>
<li><strong>اعتماد مشتری:</strong> خیلی از خریدارها قبل از پرداخت، پایین سایت رو نگاه می‌کنن. نبودن اینماد، مخصوصاً برای یه فروشگاه ناشناخته، باعث تردید می‌شه.</li>
</ul>
<p>اگه الان توی اینستاگرام می‌فروشی و می‌خوای پرداختت آنلاین بشه، مقاله‌ی <a href="/fa/articles/طراحی-سایت-برای-پیج-اینستاگرام">طراحی سایت برای پیج اینستاگرام</a> رو هم ببین.</p>

<h2>قبل از درخواست، سایتت این‌ها رو داشته باشه</h2>
<p>اینماد برای <strong>سایت</strong> صادر می‌شه، نه برای پیج اینستاگرام. بیشتر درخواست‌هایی که برگشت می‌خورن، به‌خاطر ناقص بودن خود سایتن. پیش از درخواست مطمئن شو:</p>
<ul>
<li><strong>دامنه‌ی سایت به نام خودته</strong>؛ اطلاعات مالک دامنه باید با اطلاعات درخواست‌دهنده جور باشه.</li>
<li><strong>سایت کامل و فعاله</strong>، نه در حال ساخت؛ محصولات با قیمت مشخص نمایش داده می‌شن و فرایند خرید کار می‌کنه.</li>
<li><strong>صفحه‌ی تماس با ما</strong> شامل آدرس، تلفن و ایمیل داره.</li>
<li><strong>صفحه‌ی درباره‌ی ما</strong> داره و معلومه کسب‌وکار چیه.</li>
<li><strong>قوانین و شرایط خرید</strong>، شامل روش ارسال، بازگشت کالا و حریم خصوصی، نوشته شده.</li>
<li><strong>اطلاعات همه‌جا یکسانه:</strong> اسم، آدرس و تلفن روی سایت با اطلاعاتی که در درخواست وارد می‌کنی یکی باشه.</li>
<li>کالا یا خدمتی که می‌فروشی <strong>مجاز</strong> باشه.</li>
</ul>

<h2>مراحل کلی گرفتن اینماد</h2>
<ol>
<li><strong>ورود و احراز هویت</strong> در سایت رسمی اینماد.</li>
<li><strong>ثبت اطلاعات</strong> شخص حقیقی یا حقوقی و راه‌های تماس.</li>
<li><strong>ثبت دامنه و تأیید مالکیت سایت</strong>؛ معمولاً با قرار دادن یک کد یا فایل که اینماد بهت می‌ده روی سایت.</li>
<li><strong>تأیید اطلاعات تماس</strong> مثل تلفن، ایمیل و آدرس.</li>
<li><strong>بررسی کارشناس.</strong> اگه چیزی ناقص باشه، اعلام می‌کنن تا اصلاحش کنی.</li>
<li><strong>دریافت کد نماد</strong> و قرار دادنش در سایت، معمولاً در فوتر همه‌ی صفحه‌ها.</li>
</ol>
<p>جزئیات هر مرحله، مدارک لازم و مدت بررسی ممکنه تغییر کنه؛ پیش از شروع، راهنمای به‌روز سایت رسمی رو بخون.</p>

<h2>ستاره‌های اینماد یعنی چی؟</h2>
<p>اینماد سطح‌های مختلفی داره که با «ستاره» نشون داده می‌شن. معمولاً کار با سطح اولیه شروع می‌شه و با گذشت زمان، سابقه‌ی فعالیت و ارائه‌ی مدارک بیشتر، می‌شه سطح رو ارتقا داد. شرایط دقیق هر سطح و اینکه هر شرکت پرداخت چه سطحی رو قبول می‌کنه رو از سایت رسمی اینماد و شرکت پرداخت بپرس.</p>

<h2>اشتباه‌های رایجی که باعث رد شدن درخواست می‌شه</h2>
<ul>
<li>سایت ناتمام یا «به‌زودی»</li>
<li>نبودن صفحه‌ی تماس، درباره‌ی ما یا قوانین خرید</li>
<li>جور نبودن اطلاعات مالک دامنه با درخواست‌دهنده</li>
<li>متفاوت بودن آدرس و تلفن روی سایت با اطلاعات درخواست</li>
<li>نمایش ندادن قیمت محصولات</li>
</ul>

<h2>نقش طراح سایت در گرفتن اینماد</h2>
<p>درخواست اینماد به نام <strong>صاحب کسب‌وکار</strong> ثبت می‌شه و باید خودت انجامش بدی. ولی طراح سایت می‌تونه کار رو خیلی راحت‌تر کنه: صفحه‌های تماس، درباره‌ی ما و قوانین رو از اول آماده می‌کنه، فرایند خرید رو کامل و قابل تست تحویل می‌ده، کد تأیید مالکیت رو روی سایت می‌ذاره و جای نماد رو در فوتر آماده می‌کنه.</p>
<p>ما در بامبو وب همه‌ی این‌ها رو جزو ساخت سایت فروشگاهی انجام می‌دیم تا سایتت از روز اول آماده‌ی درخواست اینماد باشه. برای اینکه ببینی ساختش چه هزینه‌ای داره، از <a href="/fa/pricing?tab=shop">محاسبه‌گر قیمت</a> استفاده کن یا <a href="/fa/articles/ecommerce-website-design-guide">راهنمای طراحی سایت فروشگاهی</a> رو بخون.</p>

<h2>پرسش‌های رایج</h2>

<h3>بدون اینماد می‌شه فروش اینترنتی داشت؟</h3>
<p>از نظر فنی بله، با کارت‌به‌کارت. ولی گرفتن درگاه پرداخت معمولاً بدون اینماد ممکن نیست و مشتری‌های جدید هم کمتر اعتماد می‌کنن.</p>

<h3>برای پیج اینستاگرام هم می‌شه اینماد گرفت؟</h3>
<p>اینماد برای دامنه‌ی سایت صادر می‌شه؛ پس برای گرفتنش به سایت نیاز داری.</p>

<h3>گرفتن اینماد چقدر طول می‌کشه؟</h3>
<p>بستگی به کامل بودن سایت و مدارک و نوبت بررسی داره. هر چی سایتت پیش از درخواست کامل‌تر باشه، رفت‌وبرگشت کمتر می‌شه. مدت به‌روز بررسی رو در سایت رسمی ببین.</p>

<h3>اینماد تمدید لازم داره؟</h3>
<p>بله، اعتبار اینماد محدوده و باید سر موعد تمدید بشه. تاریخ انقضا رو یادداشت کن تا نماد سایتت غیرفعال نشه.</p>

<h2>جمع‌بندی</h2>
<p>اینماد نشون می‌ده پشت سایتت یک کسب‌وکار مشخص و قابل پیگیریه؛ برای گرفتن درگاه پرداخت معمولاً لازمه و اعتماد مشتری‌های جدید رو بیشتر می‌کنه. مهم‌ترین قدم، آماده کردن خود سایته: دامنه به نام خودت، صفحه‌های تماس و درباره‌ی ما و قوانین، و اطلاعات یکسان همه‌جا.</p>
<p>اگه می‌خوای سایت فروشگاهیت از روز اول آماده‌ی اینماد و درگاه پرداخت ساخته بشه، <a href="/fa/quote">درخواست مشاوره بده</a>.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>If you are about to sell online in Iran — or you work with an Iranian business that is — you will soon run into “eNamad”: the small badge at the bottom of Iranian online stores, and something payment providers there usually ask for before they will give you a payment gateway.</strong></p>

<p>This guide explains in plain English what eNamad is, what it does and doesn’t verify, what a website needs before applying, and how the process works overall.</p>

<blockquote>
<p>This guide was written in October 2026. eNamad’s rules and steps change from time to time; for current details, always check the official site, <strong>enamad.ir</strong>.</p>
</blockquote>

<h2>What is eNamad?</h2>
<p><strong>eNamad</strong> (Persian for “electronic trust symbol”) is a seal issued to online stores by Iran’s <strong>E-commerce Development Center</strong>, part of the Ministry of Industry, Mine and Trade. It is usually shown at the bottom of a site’s pages, and clicking it opens a page on the official eNamad site with the verified details of the site’s owner.</p>

<h2>What does eNamad verify — and what doesn’t it?</h2>
<p>eNamad confirms that <strong>the site’s owner is identifiable and accountable</strong>: their identity has been checked and their contact details and address reviewed. If something goes wrong, the customer knows who they are dealing with and where to complain.</p>
<p>It does <strong>not</strong> guarantee the quality of products or services. It only says that there is a known person or company behind the site.</p>

<h2>Why does it matter for an online store?</h2>
<ul>
<li><strong>Payment gateways:</strong> Iranian payment providers usually require eNamad before granting an online payment gateway. Each provider sets its own exact conditions.</li>
<li><strong>Customer trust:</strong> many shoppers check the bottom of a site before paying. A missing seal — especially on a store they don’t know — makes them hesitate.</li>
</ul>
<p>If you currently sell through Instagram and want to take payments online, see also <a href="/en/articles/website-for-your-instagram-shop">a website for your Instagram shop</a>.</p>

<h2>What your website needs before you apply</h2>
<p>eNamad is issued to a <strong>website</strong>, not to an Instagram page, and most rejected applications fail because of the site itself. Before applying, make sure that:</p>
<ul>
<li><strong>The domain is registered in your name</strong>; the domain owner’s details should match the applicant’s.</li>
<li><strong>The site is complete and live</strong>, not “coming soon”: products are shown with clear prices and the checkout works.</li>
<li>There is a <strong>contact page</strong> with an address, phone number and email.</li>
<li>There is an <strong>about page</strong> that makes clear what the business is.</li>
<li><strong>Terms of purchase</strong> are published, covering shipping, returns and privacy.</li>
<li><strong>Your details match everywhere:</strong> the name, address and phone on the site are the same as in your application.</li>
<li>What you sell is <strong>permitted</strong>.</li>
</ul>

<h2>The process, in outline</h2>
<ol>
<li><strong>Sign in and verify your identity</strong> on the official eNamad site.</li>
<li><strong>Enter your details</strong> as an individual or a company, with your contact information.</li>
<li><strong>Register your domain and prove you own the site</strong> — usually by placing a code or file eNamad gives you on the site.</li>
<li><strong>Confirm your contact details</strong>, such as phone, email and address.</li>
<li><strong>Expert review.</strong> If anything is missing, you will be told so you can fix it.</li>
<li><strong>Receive the seal’s code</strong> and add it to your site, usually in the footer of every page.</li>
</ol>
<p>The details of each step, the documents required and how long review takes may change; read the current guidance on the official site before you start.</p>

<h2>What do eNamad’s stars mean?</h2>
<p>eNamad has several levels, shown as stars. Businesses usually start at the first level and can move up over time, with a longer track record and further documents. Check the exact criteria for each level — and which level a given payment provider accepts — with the official eNamad site and the provider.</p>

<h2>Common reasons applications are rejected</h2>
<ul>
<li>An unfinished or “coming soon” site</li>
<li>No contact page, about page or terms of purchase</li>
<li>The domain owner’s details not matching the applicant’s</li>
<li>The address or phone on the site differing from the application</li>
<li>Product prices not shown</li>
</ul>

<h2>How a web developer can help</h2>
<p>The application is made in the <strong>business owner’s</strong> name, so you have to submit it yourself. But your web developer can make it much easier: building the contact, about and terms pages from the start, delivering a complete checkout that can be tested, placing the ownership-verification code on the site, and preparing a spot for the seal in the footer.</p>
<p>At Bambo Web we do all of this as part of building an online store, so your site is ready for eNamad from day one. To see what a store would cost, try our <a href="/en/pricing?tab=shop">price calculator</a> or read our <a href="/en/articles/ecommerce-website-design-guide">guide to e-commerce website design</a>.</p>

<h2>Frequently asked questions</h2>

<h3>Can you sell online in Iran without eNamad?</h3>
<p>Technically yes, using direct card-to-card bank transfers. But getting a payment gateway is usually not possible without it, and new customers are less likely to trust the store.</p>

<h3>Can an Instagram page get eNamad?</h3>
<p>eNamad is issued for a website’s domain, so you need a website to get it.</p>

<h3>How long does it take?</h3>
<p>It depends on how complete the site and documents are, and on the review queue. The more complete your site is before you apply, the less back-and-forth there will be. Check the official site for current review times.</p>

<h3>Does eNamad need renewing?</h3>
<p>Yes. It is valid for a limited time and has to be renewed when it expires. Note the expiry date so your site’s seal doesn’t lapse.</p>

<h2>Summary</h2>
<p>eNamad shows that there is an identifiable, accountable business behind a website. In Iran it is usually needed for a payment gateway, and it makes new customers more willing to buy. The most important step is preparing the site itself: a domain in your name, contact, about and terms pages, and the same details everywhere.</p>
<p>If you’d like an online store built ready for eNamad and online payments from day one, <a href="/en/quote">ask us for a consultation</a>.</p>
HTML;
    }
}
