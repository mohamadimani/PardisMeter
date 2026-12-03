<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddInstagramShopArticleSeeder
 *
 * «طراحی سایت برای پیج اینستاگرام» — written for the site's core audience:
 * people who already sell on Instagram and have outgrown taking orders in the
 * DMs. Persian first; the English version follows it closely but explains the
 * Iran-specific parts (card-to-card transfers, the eNamad seal, Basalam) for
 * readers outside Iran.
 *
 * Safe to run more than once: the article is matched by its Persian slug and
 * updated in place, and the category and tags are reused if they exist.
 */
class AddInstagramShopArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: طراحی سایت برای پیج اینستاگرام';

    protected const SLUG = 'طراحی-سایت-برای-پیج-اینستاگرام';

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
                'fa' => 'طراحی سایت برای پیج اینستاگرام؛ کی وقتشه و چه چیزهایی لازم داره؟',
                'en' => 'A Website for Your Instagram Shop: When It’s Time, and What It Needs',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'website-for-your-instagram-shop',
            ],
            'excerpt' => [
                'fa' => 'فروشت توی اینستاگرام گرفته، ولی جواب دادن به «موجوده؟ چند؟» و تأیید دستی کارت‌به‌کارت‌ها وقتت رو گرفته؟ این راهنما می‌گه کی وقت سایت گرفتن برای پیج اینستاگرامه، سایت باید چه امکاناتی داشته باشه، درگاه پرداخت چطور جور می‌شه و انتقال از دایرکت به سایت قدم‌به‌قدم چطوره.',
                'en' => 'Sales on your Instagram page are picking up, but answering “Is it in stock? How much?” and checking bank transfers by hand is eating your day? This guide covers when it is time for your Instagram shop to have its own website, what that site needs, how online payment works, and how to move orders out of the DMs step by step.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            // Used once a featured image is uploaded from the admin panel.
            'featured_image_alt' => [
                'fa' => 'طراحی سایت فروشگاهی برای پیج اینستاگرام',
                'en' => 'An online store website for an Instagram shop',
            ],

            'meta_title' => [
                'fa' => 'طراحی سایت برای پیج اینستاگرام | راهنمای کامل فروشنده‌ها',
                'en' => 'A Website for Your Instagram Shop | A Complete Guide for Sellers',
            ],
            'meta_description' => [
                'fa' => 'کی پیج اینستاگرام به سایت نیاز داره؟ نشانه‌ها، امکانات لازم، درگاه پرداخت برای پیج اینستاگرام، قالب آماده یا سایت اختصاصی، و مسیر قدم‌به‌قدم انتقال سفارش‌ها از دایرکت به سایت.',
                'en' => 'When does an Instagram shop need a website? The signs, the features that matter, taking payments online, template vs custom build, and a step-by-step plan for moving orders out of the DMs.',
            ],
            'meta_keywords' => [
                'fa' => 'طراحی سایت برای پیج اینستاگرام، سایت برای پیج اینستاگرام، درگاه پرداخت برای پیج اینستاگرام، فروش اینستاگرامی، طراحی سایت فروشگاهی، فروشگاه اینترنتی',
                'en' => 'website for Instagram shop, Instagram store website, selling on Instagram, Instagram payment, e-commerce website design, online store',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'اینستاگرام', 'en' => 'Instagram'],
            ['fa' => 'طراحی سایت فروشگاهی', 'en' => 'E-commerce Design'],
            ['fa' => 'فروش اینترنتی', 'en' => 'Online Selling'],
            ['fa' => 'درگاه پرداخت', 'en' => 'Payment Gateway'],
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
<p><strong>پیج اینستاگرامت گرفته، سفارش داری و مشتری‌ها می‌شناسنت. ولی هر روز بخش بزرگی از وقتت صرف جواب دادن به «موجوده؟»، «قیمتش چنده؟» و «سایز بزرگش هست؟» می‌شه، رسید کارت‌به‌کارت‌ها رو یکی‌یکی چک می‌کنی و آخر شب نمی‌دونی کدوم سفارش ارسال شده و کدوم نه.</strong></p>

<p>اگه این حال‌وروز آشناست، احتمالاً وقتشه پیجت یه سایت فروشگاهی کنار خودش داشته باشه. در این راهنما می‌گیم کی واقعاً وقتشه، سایت برای پیج اینستاگرام باید چه امکاناتی داشته باشه، تکلیف درگاه پرداخت چیه و انتقال از دایرکت به سایت قدم‌به‌قدم چطور انجام می‌شه.</p>

<h2>۵ نشانه که پیج اینستاگرامت به سایت نیاز داره</h2>

<h3>۱. بیشتر وقتت صرف جواب دادن به سؤال‌های تکراری می‌شه</h3>
<p>قیمت، موجودی، رنگ و سایز، هزینه‌ی ارسال. سؤال‌هایی که جوابشون همیشه یکیه، ولی هر بار باید دستی تایپش کنی. توی سایت، همه‌ی این‌ها کنار هر محصول نوشته شده و همیشه به‌روزه.</p>

<h3>۲. تأیید پرداخت‌ها دستیه</h3>
<p>مشتری کارت‌به‌کارت می‌کنه، عکس رسید می‌فرسته، تو باید با پیامک بانک تطبیقش بدی و تازه سفارش رو ثبت کنی. هر چی سفارش بیشتر بشه، احتمال اشتباه هم بیشتر می‌شه. با درگاه پرداخت، پول مستقیم پرداخت و تأیید می‌شه و سفارش خودکار ثبت می‌شه.</p>

<h3>۳. سفارش‌ها لای پیام‌ها گم می‌شن</h3>
<p>دایرکت برای گفت‌وگو ساخته شده، نه برای مدیریت سفارش. وقتی روزی ده‌ها پیام داری، پیدا کردن اینکه کی چی خریده، آدرسش کجاست و سفارشش در چه مرحله‌ایه، خودش یه کار تمام‌وقته.</p>

<h3>۴. همه‌ی کسب‌وکارت به یه پیج بنده</h3>
<p>پیج اینستاگرام مال تو نیست؛ روی زمین کس دیگه‌ایه. ممکنه هک بشه، ممکنه بی‌دلیل غیرفعال بشه، و دسترسی مشتری‌هات بهش به شرایطی بستگی داره که دست تو نیست. سایت دارایی خودته: دامنه، محصولات، سفارش‌ها و اطلاعات مشتری‌ها پیش خودت می‌مونه.</p>

<h3>۵. مشتری‌های جدید برای خرید تردید دارن</h3>
<p>خیلی‌ها هنوز برای کارت‌به‌کارت به یه پیج ناشناس شک دارن. سایتی با پرداخت امن، صفحه‌ی تماس و نماد اعتماد، اون تردید رو کم می‌کنه؛ مخصوصاً برای خریدهای گرون‌تر.</p>

<p>اگه دو سه تا از این نشانه‌ها رو داری، سایت دیگه یه «شاید بعداً» نیست.</p>

<h2>سایت جای اینستاگرام رو نمی‌گیره</h2>
<p>یه نگرانی رایج اینه که با راه‌اندازی سایت، پیج اینستاگرام کنار گذاشته بشه. این‌طور نیست. بهترین حالت اینه که هر کدوم کار خودش رو بکنه:</p>
<ul>
<li><strong>اینستاگرام ویترینه:</strong> محصول جدید معرفی می‌کنی، با مشتری‌ها حرف می‌زنی و دیده می‌شی.</li>
<li><strong>سایت صندوقه:</strong> مشتری محصول رو می‌بینه، تنوعش رو انتخاب می‌کنه، پرداخت می‌کنه و سفارشش رو پیگیری می‌کنه.</li>
</ul>
<p>توی استوری و پست، به‌جای «برای سفارش دایرکت بدید» می‌نویسی «لینک خرید توی بیو» یا لینک مستقیم همون محصول رو می‌ذاری. دایرکت می‌مونه برای سؤال‌های واقعی، نه برای ثبت سفارش.</p>

<h2>سایت برای پیج اینستاگرام چه امکاناتی باید داشته باشه؟</h2>
<p>همه‌ی سایت‌های فروشگاهی یکی نیستن. برای کسی که از اینستاگرام میاد، این‌ها مهم‌ترن:</p>
<ul>
<li><strong>کاتالوگ با تنوع محصول:</strong> هر رنگ و سایز با قیمت و موجودی خودش، که «موجوده؟» دیگه پرسیده نشه.</li>
<li><strong>خرید سریع روی موبایل:</strong> مشتری‌های اینستاگرام تقریباً همه با گوشی میان. صفحه باید سبک باشه و خرید بدون فرم‌های طولانی و حتی بدون ثبت‌نام انجام بشه.</li>
<li><strong>پرداخت آنلاین:</strong> درگاه پرداخت، و اگه محصولت گرونه، امکان خرید اقساطی.</li>
<li><strong>کد تخفیف برای کمپین‌های پیج:</strong> کدی که توی استوری اعلام می‌کنی، با سقف استفاده و تاریخ انقضا، که خودکار اعمال بشه.</li>
<li><strong>پیگیری سفارش:</strong> مشتری خودش ببینه سفارشش در چه مرحله‌ایه، به‌جای اینکه پیام بده.</li>
<li><strong>رزرو کالای ناموجود:</strong> وقتی یه مدل پرطرفدار تموم می‌شه، به‌جای از دست دادن مشتری، درخواستش ثبت بشه.</li>
<li><strong>پنل مدیریت ساده:</strong> اضافه کردن محصول، دیدن سفارش‌ها و گزارش فروش، بدون اینکه به برنامه‌نویس نیاز داشته باشی.</li>
<li><strong>لینک مستقیم به هر محصول:</strong> که بشه توی استوری و پست گذاشت.</li>
</ul>
<p>اگه کنار اینستاگرام توی باسلام هم غرفه داری، اتصال سایت به باسلام هم ممکنه؛ طوری که محصولات دو بار وارد نشن. درباره‌ی این انتخاب، مقاله‌ی <a href="/fa/articles/site-ya-basalam">سایت اختصاصی یا باسلام</a> رو بخون.</p>

<h2>درگاه پرداخت برای پیج اینستاگرام</h2>
<p>این یکی از پرسیده‌ترین سؤال‌هاست. به‌طور کلی سه راه هست:</p>
<ol>
<li><strong>کارت‌به‌کارت:</strong> ساده‌ترین شروع، ولی همه‌ی کارهای تأیید و ثبت دستیه و برای مشتری جدید اعتمادساز نیست.</li>
<li><strong>لینک پرداخت:</strong> بعضی شرکت‌های پرداخت امکان ساخت لینک پرداخت دارن که می‌شه توی دایرکت فرستاد. قدم خوبیه، ولی سفارش، موجودی و ارسال هنوز دستی می‌مونه.</li>
<li><strong>درگاه پرداخت روی سایت:</strong> پرداخت، تأیید، کم شدن موجودی و ثبت سفارش، همه با هم و خودکار انجام می‌شه.</li>
</ol>
<p>برای گرفتن درگاه پرداخت اینترنتی معمولاً به یک سایت فعال و در بیشتر موارد به نماد اعتماد الکترونیکی (اینماد) نیاز داری. شرایط دقیق رو هر شرکت پرداخت خودش تعیین می‌کنه، پس قبل از شروع از شرکتی که انتخاب کردی بپرس.</p>

<h2>قالب آماده یا سایت اختصاصی؟</h2>
<p>جواب صادقانه: بستگی به نحوه‌ی فروشت داره.</p>
<ul>
<li><strong>قالب آماده</strong> برای شروع با چند ده محصول ساده و بودجه‌ی کم انتخاب معقولیه.</li>
<li><strong>سایت اختصاصی</strong> وقتی می‌ارزه که فروشت منطق خاص خودش رو داره: تنوع زیاد محصول با موجودی جدا، کدهای تخفیف چندشرطی، پیش‌فروش یا رزرو، خرید اقساطی، اتصال به باسلام، یا وقتی سایت قالبی کند شده و افزونه‌ها با هم ناسازگارن.</li>
</ul>
<p>برای مقایسه‌ی دقیق‌تر، <a href="/fa/articles/ecommerce-website-design-guide">راهنمای طراحی سایت فروشگاهی</a> و مقاله‌ی <a href="/fa/articles/هزینه-طراحی-سایت-چقدر-است">هزینه‌ی طراحی سایت چقدر است</a> رو ببین.</p>

<h2>یک نمونه‌ی واقعی</h2>
<p>گالری ساعت مهدیار هم سفارش‌هاش رو از دایرکت می‌گرفت. بعد از راه‌اندازی <a href="/fa/projects/فروشگاه-ساعت-مهدیار">فروشگاه اختصاصی</a>، مشتری‌ها بدون ثبت‌نام و حتی قسطی خرید می‌کنن و کالای ناموجود رو رزرو می‌کنن. از زبان خودشون:</p>
<blockquote>
<p>«قبلاً همه‌ی سفارش‌ها رو دستی توی دایرکت می‌گرفتیم و کلی وقت می‌رفت. الان مشتری خودش سفارش می‌ده، پرداخت می‌کنه و کد تخفیف رو خودش اعمال می‌کنه.»</p>
</blockquote>

<h2>انتقال از دایرکت به سایت؛ قدم‌به‌قدم</h2>
<ol>
<li><strong>فهرست محصولات رو آماده کن:</strong> اسم، قیمت، تنوع‌ها (رنگ، سایز و…) و موجودی هر کدوم. یه فایل اکسل ساده کافیه.</li>
<li><strong>عکس‌ها رو جمع کن:</strong> همون عکس‌های پیج معمولاً کافی‌ان؛ فقط با کیفیت اصلی، نه اسکرین‌شات.</li>
<li><strong>روش ارسال و هزینه‌ش رو مشخص کن:</strong> پست، پیک یا هر دو، و هزینه‌ی هر کدوم برای شهرها و استان‌های مختلف.</li>
<li><strong>درگاه پرداخت و اینماد رو پیگیری کن:</strong> این مرحله زمان می‌بره، پس از همون اول شروعش کن.</li>
<li><strong>سایت رو بساز و با چند سفارش آزمایشی تستش کن.</strong></li>
<li><strong>لینک سایت رو توی بیو بذار</strong> و توی استوری اعلام کن. یه کد تخفیف «اولین خرید از سایت» مشتری‌ها رو تشویق می‌کنه مسیر جدید رو امتحان کنن.</li>
<li><strong>دایرکت رو برای سؤال‌ها نگه دار</strong> و برای سفارش، با مهربونی لینک محصول رو بفرست.</li>
</ol>

<h2>پرسش‌های رایج</h2>

<h3>با راه‌اندازی سایت، پیج اینستاگرامم رو تعطیل کنم؟</h3>
<p>نه. پیج همچنان بهترین جا برای دیده شدن و ارتباط با مشتری‌هاست. فقط مسیر خرید از دایرکت به سایت منتقل می‌شه.</p>

<h3>اگه فقط چند محصول داشته باشم هم سایت می‌ارزه؟</h3>
<p>اگه سفارش‌ها کمه و وقتت آزاده، شاید هنوز نه. ملاک تعداد محصول نیست؛ اینه که مدیریت دستی سفارش‌ها چقدر از وقتت رو می‌گیره و چند تا مشتری رو به‌خاطر جواب دیرهنگام از دست می‌دی.</p>

<h3>ساخت سایت چقدر طول می‌کشه و چقدر هزینه داره؟</h3>
<p>به امکاناتی که لازم داری بستگی داره. با <a href="/fa/pricing?tab=shop">محاسبه‌گر قیمت آنلاین</a> امکانات رو تیک بزن و همون لحظه برآورد هزینه رو ببین.</p>

<h2>جمع‌بندی</h2>
<p>پیج اینستاگرام جای عالی‌ای برای شروع فروشه، ولی از یه جایی به بعد، مدیریت دستی سفارش‌ها جلوی رشدت رو می‌گیره. سایت فروشگاهی کنار پیج، کارهای تکراری رو خودکار می‌کنه، اعتماد مشتری‌های جدید رو جلب می‌کنه و کسب‌وکارت رو از وابستگی به یک پیج بیرون میاره.</p>
<p>ما در بامبو وب، از تاکستان قزوین، برای فروشنده‌های سراسر ایران فروشگاه اینترنتی اختصاصی می‌سازیم. اگه می‌خوای ببینی پیج تو چه سایتی لازم داره، <a href="/fa/quote">درخواست مشاوره بده</a>.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>Your Instagram page is doing well: you have orders, and customers know you. But a big part of every day goes on answering “Is it in stock?”, “How much is it?” and “Do you have it in a larger size?”, checking payment receipts one by one, and by the end of the night you are no longer sure which orders have shipped.</strong></p>

<p>If that sounds familiar, it is probably time for your page to have an online store beside it. This guide covers when it is really time, what a website for an Instagram shop needs, how to take payments online, and how to move orders out of the DMs step by step.</p>

<h2>5 signs your Instagram shop needs a website</h2>

<h3>1. Most of your time goes on answering the same questions</h3>
<p>Price, stock, colour and size, shipping cost — questions whose answers never change, but that you type out by hand every time. On a website, all of this sits next to each product and is always up to date.</p>

<h3>2. Payments are confirmed by hand</h3>
<p>In Iran many Instagram shops are paid by direct card-to-card bank transfer: the customer sends money, sends a photo of the receipt, and you match it against your bank's SMS before you can record the order. The more orders you get, the more room for mistakes. With an online payment gateway, the payment is made and confirmed directly and the order is recorded automatically.</p>

<h3>3. Orders get lost among the messages</h3>
<p>Direct messages are built for conversation, not for managing orders. With dozens of messages a day, keeping track of who bought what, where it goes and what stage it has reached becomes a full-time job of its own.</p>

<h3>4. Your whole business hangs on one page</h3>
<p>Your Instagram page isn't really yours; it lives on someone else's land. It can be hacked, it can be disabled without warning, and your customers' access to it depends on conditions you don't control. A website is your own asset: the domain, the products, the orders and your customer data stay with you.</p>

<h3>5. New customers hesitate to buy</h3>
<p>Plenty of people are still wary of sending money to an Instagram page they don't know. A website with secure payment, a contact page and a trust seal removes much of that doubt — especially for more expensive purchases.</p>

<p>If two or three of these sound like you, a website is no longer a “maybe later”.</p>

<h2>A website doesn't replace Instagram</h2>
<p>A common worry is that launching a website means giving up the Instagram page. It doesn't. It works best when each one does its own job:</p>
<ul>
<li><strong>Instagram is the shop window:</strong> you show new products, talk to customers and get seen.</li>
<li><strong>The website is the till:</strong> the customer views the product, picks a variant, pays and tracks the order.</li>
</ul>
<p>In stories and posts, instead of “DM us to order” you write “link in bio to buy”, or link straight to that product. The DMs stay for real questions, not for taking orders.</p>

<h2>What does a website for an Instagram shop need?</h2>
<p>Not every online store is the same. For customers coming from Instagram, these matter most:</p>
<ul>
<li><strong>A catalogue with product variants:</strong> each colour and size with its own price and stock, so nobody has to ask “is it in stock?”.</li>
<li><strong>Fast checkout on mobile:</strong> almost everyone arriving from Instagram is on a phone. Pages need to be light, and buying should take no long forms — ideally no sign-up at all.</li>
<li><strong>Online payment:</strong> a payment gateway, and for pricier products, the option to pay in instalments.</li>
<li><strong>Discount codes for your page's campaigns:</strong> a code you announce in a story, with a usage limit and an expiry date, applied automatically.</li>
<li><strong>Order tracking:</strong> customers see for themselves where their order is, instead of messaging you to ask.</li>
<li><strong>Reservations for sold-out items:</strong> when a popular model runs out, the request is recorded instead of the customer being lost.</li>
<li><strong>A simple admin panel:</strong> add products, see orders and sales reports, with no need for a developer.</li>
<li><strong>A direct link to every product:</strong> to drop into stories and posts.</li>
</ul>
<p>If you also have a store on an online marketplace (in Iran, often Basalam), the website can be connected to it so products are not entered twice. For more on that choice, read <a href="/en/articles/own-site-or-marketplace">your own website or a marketplace?</a></p>

<h2>Taking payments for an Instagram shop</h2>
<p>This is one of the most common questions. Broadly, there are three ways:</p>
<ol>
<li><strong>Bank transfer:</strong> the simplest start, but every confirmation and every order is handled by hand, and it does little to win a new customer's trust.</li>
<li><strong>Payment links:</strong> some payment providers let you create a payment link to send in the DMs. A good step forward, but orders, stock and shipping are still handled by hand.</li>
<li><strong>A payment gateway on your website:</strong> payment, confirmation, stock updates and order recording all happen together, automatically.</li>
</ol>
<p>In Iran, an online payment gateway usually requires an active website and, in most cases, eNamad — the country's official e-commerce trust seal. Each payment provider sets its own exact requirements, so check with the one you choose before you start.</p>

<h2>A ready-made template or a custom build?</h2>
<p>The honest answer: it depends on how you sell.</p>
<ul>
<li><strong>A ready-made template</strong> is a sensible choice for getting started with a few dozen simple products on a small budget.</li>
<li><strong>A custom build</strong> pays off when your selling has its own logic: many product variants with separate stock, multi-condition discount codes, pre-orders or reservations, instalment payments, a marketplace connection — or when a template site has become slow and its plugins fight each other.</li>
</ul>
<p>For a closer comparison, see our <a href="/en/articles/ecommerce-website-design-guide">guide to e-commerce website design</a> and <a href="/en/articles/website-design-cost">how much a website costs</a>.</p>

<h2>A real example</h2>
<p>Mahdiyar Watch also used to take its orders through the DMs. Since its <a href="/en/projects/mahdiyar-watch-a-custom-e-commerce-platform">custom online store</a> launched, customers buy without signing up, can even pay in instalments, and reserve items that are sold out. In their own words (translated from Persian):</p>
<blockquote>
<p>“We used to take every order by hand in the DMs, and it took up a lot of time. Now customers place the order themselves, pay, and apply their discount code themselves.”</p>
</blockquote>

<h2>Moving from the DMs to a website, step by step</h2>
<ol>
<li><strong>List your products:</strong> name, price, variants (colour, size and so on) and the stock of each. A simple spreadsheet is enough.</li>
<li><strong>Gather your photos:</strong> the photos from your page are usually fine — just in their original quality, not screenshots.</li>
<li><strong>Decide on shipping and its cost:</strong> post, courier or both, and the price for each city and region.</li>
<li><strong>Start on the payment gateway and trust seal early:</strong> this step takes time, so begin it first.</li>
<li><strong>Build the site and test it with a few trial orders.</strong></li>
<li><strong>Put the link in your bio</strong> and announce it in your stories. A “first order on the website” discount code encourages customers to try the new route.</li>
<li><strong>Keep the DMs for questions</strong> and, for orders, kindly send the product link.</li>
</ol>

<h2>Frequently asked questions</h2>

<h3>Should I close my Instagram page once the website is live?</h3>
<p>No. The page is still the best place to be seen and to talk to customers. Only the buying moves from the DMs to the website.</p>

<h3>Is a website worth it if I only have a few products?</h3>
<p>If orders are few and you have time to spare, maybe not yet. The deciding factor isn't the number of products; it's how much of your time managing orders by hand takes, and how many customers you lose to slow replies.</p>

<h3>How long does a website take, and how much does it cost?</h3>
<p>It depends on the features you need. Tick them in our <a href="/en/pricing?tab=shop">online price calculator</a> and see an estimate instantly.</p>

<h2>Summary</h2>
<p>An Instagram page is a great place to start selling, but past a certain point, managing orders by hand holds your growth back. An online store beside your page automates the repetitive work, wins over new customers and frees your business from depending on a single page.</p>
<p>At Bambo Web, based in Takestan, Qazvin, we build custom online stores for sellers. If you'd like to see what kind of website your page needs, <a href="/en/quote">ask us for a consultation</a>.</p>
HTML;
    }
}
