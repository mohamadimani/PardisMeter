<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\Concerns\ResolvesContentLinks;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddSlowStoreArticleSeeder
 *
 * «چرا سایت فروشگاهی من کند است؟» — written for the roadmap's "stores with a
 * slow site" leads (Torob / Emalls). The reader already has a store and a
 * problem; the article gives them real fixes first and only then explains
 * when optimising is no longer enough.
 *
 * Safe to run more than once: matched by its slugs and updated in place.
 */
class AddSlowStoreArticleSeeder extends Seeder
{
    use ResolvesContentLinks;

    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: چرا سایت فروشگاهی من کند است؟';

    protected const SLUG_FA = 'چرا-سایت-فروشگاهی-کند-است';

    protected const SLUG_EN = 'why-is-my-online-store-slow';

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

        $article = Article::query()
            ->where('slug->fa', self::SLUG_FA)
            ->orWhere('slug->en', self::SLUG_EN)
            ->first() ?? new Article();

        $links = [
            'woo' => [Article::class, ['ووکامرس-یا-فروشگاه-اختصاصی', 'woocommerce-vs-custom-online-store'], 'articles'],
            'uiux' => [Article::class, ['تفاوت-ui-و-ux', 'ui-vs-ux'], 'articles'],
        ];

        $article->fill([
            'category_id' => $category->id,
            'user_id' => User::query()->oldest('id')->value('id'),

            'title' => [
                'fa' => 'چرا سایت فروشگاهی من کند است؟ ۹ دلیل رایج و راه‌حل هرکدام',
                'en' => 'Why Is My Online Store Slow? 9 Common Causes and How to Fix Them',
            ],
            'slug' => [
                'fa' => self::SLUG_FA,
                'en' => self::SLUG_EN,
            ],
            'excerpt' => [
                'fa' => 'فروشگاه کند هم مشتری را فراری می‌دهد و هم رتبه‌ی گوگل را پایین می‌آورد. این مقاله نشان می‌دهد سرعت را چطور درست اندازه بگیرید، ۹ دلیل رایج کندی و راه‌حل هرکدام چیست، و از کجا به بعد بهینه‌سازی دیگر کافی نیست.',
                'en' => 'A slow store drives customers away and drags down your Google rankings. Here is how to measure speed properly, the nine most common causes of a slow store and how to fix each, and when optimizing is no longer enough.',
            ],

            'body' => [
                'fa' => $this->resolveLinks($this->bodyFa(), 'fa', $links),
                'en' => $this->resolveLinks($this->bodyEn(), 'en', $links),
            ],

            'featured_image_alt' => [
                'fa' => 'بررسی دلایل کندی سایت فروشگاهی و راه‌های افزایش سرعت',
                'en' => 'Diagnosing a slow online store and how to speed it up',
            ],

            'meta_title' => [
                'fa' => 'چرا سایت فروشگاهی کند است؟ ۹ دلیل و راه‌حل افزایش سرعت',
                'en' => 'Why Is My Online Store Slow? 9 Causes and Fixes',
            ],
            'meta_description' => [
                'fa' => 'سایت فروشگاهی شما کند است؟ ۹ دلیل رایج کندی، از هاست و افزونه‌ها تا تصاویر و منابع خارجی، به‌همراه راه‌حل هرکدام و نشانه‌هایی که می‌گویند وقت بازسازی است.',
                'en' => 'Is your online store slow? Nine common causes, from hosting and plugins to images and third-party scripts, how to fix each, and signs it is time to rebuild.',
            ],
            'meta_keywords' => [
                'fa' => 'کندی سایت فروشگاهی، افزایش سرعت سایت، چرا سایت کند است، افزایش سرعت ووکامرس، بهینه سازی سرعت سایت، Core Web Vitals',
                'en' => 'slow online store, speed up ecommerce site, why is my website slow, WooCommerce speed, website performance, Core Web Vitals',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'فروشگاه اینترنتی', 'en' => 'Online Store'],
            ['fa' => 'سرعت سایت', 'en' => 'Site Speed'],
            ['fa' => 'سئو', 'en' => 'SEO'],
        ])->map(function (array $name): int {
            $tag = Tag::query()->where('type', 'article')->where('name->fa', $name['fa'])->first()
                ?? Tag::create(['type' => 'article', 'name' => $name]);

            return $tag->id;
        });

        $article->tags()->sync($tags->all());
    }

    protected function bodyFa(): string
    {
        return <<<'HTML'
<p><strong>مشتری روی محصول شما کلیک می‌کند، صفحه سفید می‌ماند، چند ثانیه صبر می‌کند و برمی‌گردد سراغ نتیجه‌ی بعدی گوگل. این اتفاق را هیچ‌وقت در گزارش‌هایتان نمی‌بینید؛ فقط می‌بینید فروش آن‌طور که باید بالا نمی‌رود.</strong></p>

<p>کندی سایت فروشگاهی دو هزینه دارد: مشتری‌ای که منتظر نمی‌ماند، و رتبه‌ای که در گوگل از دست می‌رود، چون سرعت و تجربه‌ی کاربری بخشی از معیارهای رتبه‌بندی گوگل است. خبر خوب اینکه بیشتر دلیل‌های کندی شناخته‌شده‌اند و خیلی‌هایشان راه‌حل ساده دارند.</p>

<h2>اول: کندی را درست اندازه بگیرید</h2>

<p>«سایتم کند است» حس است، نه عدد. پیش از هر کاری سرعت را اندازه بگیرید:</p>
<ul>
<li><strong>ابزارها:</strong> PageSpeed Insights گوگل، GTmetrix، یا بخش Lighthouse در ابزار توسعه‌دهنده‌ی مرورگر کروم.</li>
<li><strong>با موبایل تست کنید:</strong> بیشتر مشتری‌ها با گوشی و اینترنت همراه خرید می‌کنند، نه با لپ‌تاپ و وای‌فای دفتر.</li>
<li><strong>فقط صفحه‌ی اصلی را تست نکنید:</strong> صفحه‌ی محصول، دسته‌بندی، سبد خرید و صفحه‌ی پرداخت را هم بسنجید. معمولاً کندترین صفحه، صفحه‌ای است که پول در آن جابه‌جا می‌شود.</li>
</ul>

<p>گوگل سه معیار اصلی به نام <strong>Core Web Vitals</strong> دارد که بهتر است این‌ها را بشناسید:</p>

<table>
<thead>
<tr><th>معیار</th><th>چه چیزی را می‌سنجد</th><th>مقدار خوب</th></tr>
</thead>
<tbody>
<tr><td>LCP</td><td>چقدر طول می‌کشد بزرگ‌ترین بخش صفحه (معمولاً عکس محصول) نمایش داده شود</td><td>۲.۵ ثانیه یا کمتر</td></tr>
<tr><td>INP</td><td>صفحه بعد از کلیک یا لمس چقدر سریع واکنش نشان می‌دهد</td><td>۲۰۰ میلی‌ثانیه یا کمتر</td></tr>
<tr><td>CLS</td><td>اجزای صفحه موقع بارگذاری چقدر جابه‌جا می‌شوند</td><td>۰.۱ یا کمتر</td></tr>
</tbody>
</table>

<h2>۹ دلیل رایج کندی سایت فروشگاهی</h2>

<h3>۱. هاست ارزان و اشتراکی</h3>
<p>در هاست اشتراکی، سایت شما منابع سرور را با ده‌ها یا صدها سایت دیگر شریک است. وقتی یکی از آن‌ها شلوغ می‌شود، سایت شما هم کند می‌شود. برای فروشگاهی که فروش واقعی دارد، هاست ارزان معمولاً گران‌ترین صرفه‌جویی است.</p>
<p><strong>راه‌حل:</strong> ارتقا به پلن بالاتر یا سرور مجازی (VPS) با منابع اختصاصی.</p>

<h3>۲. محل سرور</h3>
<p>اگر بیشتر مشتری‌هایتان در ایران هستند و سرور در خارج از کشور است، هر درخواست باید مسیر طولانی‌تری را طی کند و به اختلال‌های اینترنت بین‌الملل هم حساس است.</p>
<p><strong>راه‌حل:</strong> سرور را نزدیک مشتری‌هایتان انتخاب کنید.</p>

<h3>۳. قالب سنگین و صفحه‌سازها</h3>
<p>قالب‌های چندمنظوره و صفحه‌سازهایی مثل المنتور، برای اینکه همه‌کار بکنند، کد زیادی در هر صفحه بارگذاری می‌کنند؛ حتی کدهایی که هیچ‌وقت استفاده نمی‌شوند.</p>
<p><strong>راه‌حل:</strong> قالب سبک‌تر، یا حداقل غیرفعال کردن بخش‌هایی از قالب که استفاده نمی‌کنید.</p>

<h3>۴. افزونه‌های زیاد</h3>
<p>هر افزونه کد خودش را اجرا می‌کند و گاهی در هر صفحه، حتی صفحه‌هایی که به آن ربطی ندارند. افزونه‌ای که یک بار برای یک کمپین نصب شده و فراموش شده، هنوز هم سایت را کند می‌کند.</p>
<p><strong>راه‌حل:</strong> فهرست افزونه‌ها را مرور کنید و هر چه لازم نیست حذف کنید (نه فقط غیرفعال). اگر چند افزونه یک کار را انجام می‌دهند، یکی را نگه دارید.</p>

<h3>۵. تصاویر بهینه‌نشده</h3>
<p>عکس محصولی که مستقیم از دوربین یا گوشی آپلود شده ممکن است چند مگابایت حجم داشته باشد، در حالی که در صفحه به اندازه‌ی یک کارت کوچک نمایش داده می‌شود.</p>
<p><strong>راه‌حل:</strong> فشرده‌سازی و تغییر اندازه‌ی تصاویر، استفاده از فرمت WebP، و بارگذاری تنبل (lazy loading) برای عکس‌هایی که پایین صفحه‌اند.</p>

<h3>۶. نبود کش</h3>
<p>بدون کش، سرور هر صفحه را برای هر بازدیدکننده از نو می‌سازد؛ حتی صفحه‌ای که در یک ساعت گذشته هیچ تغییری نکرده است.</p>
<p><strong>راه‌حل:</strong> فعال کردن کش صفحه و کش مرورگر. اما بدانید سبد خرید و صفحه‌ی پرداخت برای هر مشتری متفاوت‌اند و کش نمی‌شوند؛ سرعت این صفحه‌ها به خود سرور و کد بستگی دارد.</p>

<h3>۷. منابع خارجی کند یا مسدود</h3>
<p>فونت‌هایی که از سرویس‌های خارجی بارگذاری می‌شوند، ابزارهای گفت‌وگوی آنلاین، کدهای آمار و ردیابی و هر اسکریپتی که از سایت دیگری می‌آید. این مورد در ایران اهمیت ویژه‌ای دارد: اگر یکی از این سرویس‌ها فیلتر یا کند باشد، مرورگر ممکن است تا چند ثانیه منتظر بماند و صفحه را کامل نشان ندهد.</p>
<p><strong>راه‌حل:</strong> فونت‌ها و فایل‌های لازم را روی سرور خودتان قرار دهید و اسکریپت‌های خارجی غیرضروری را حذف کنید.</p>

<h3>۸. دیتابیس شلوغ و جست‌وجوی سنگین</h3>
<p>با گذشت زمان، دیتابیس پر از سفارش‌های قدیمی، نسخه‌های قبلی صفحه‌ها و داده‌های موقت می‌شود. وقتی تعداد محصولات و ترکیب‌هایشان زیاد باشد، فیلتر و جست‌وجوی محصولات هم سنگین می‌شود.</p>
<p><strong>راه‌حل:</strong> پاک‌سازی دوره‌ای دیتابیس و بهینه‌سازی جست‌وجو و فیلترها. در فروشگاه‌های بزرگ، این بخش معمولاً به کار برنامه‌نویسی نیاز دارد.</p>

<h3>۹. کد ضعیف یا وصله‌پینه‌ای</h3>
<p>تغییرات سفارشی که با عجله و بدون برنامه به قالب یا افزونه‌ها اضافه شده‌اند، معمولاً پنهان‌ترین دلیل کندی‌اند و هیچ ابزار خودکاری درستشان نمی‌کند.</p>
<p><strong>راه‌حل:</strong> بررسی کد توسط یک برنامه‌نویس و بازنویسی بخش‌های کند.</p>

<h2>کارهایی که همین هفته می‌شود انجام داد</h2>
<ol>
<li>سرعت صفحه‌ی اصلی، یک صفحه‌ی محصول و صفحه‌ی پرداخت را با موبایل اندازه بگیرید و عددها را یادداشت کنید.</li>
<li>عکس‌های سنگین را فشرده کنید.</li>
<li>افزونه‌هایی را که لازم ندارید حذف کنید.</li>
<li>کش را فعال کنید.</li>
<li>اسکریپت‌ها و فونت‌های خارجی غیرضروری را بردارید.</li>
<li>دوباره اندازه بگیرید و با عددهای قبلی مقایسه کنید.</li>
</ol>

<p>همین چند کار در خیلی از فروشگاه‌ها تفاوت محسوسی ایجاد می‌کند.</p>

<h2>کی دیگر بهینه‌سازی کافی نیست؟</h2>

<p>گاهی مشکل در جزئیات نیست، در خود ساختار سایت است. این نشانه‌ها می‌گویند احتمالاً به آن نقطه رسیده‌اید:</p>
<ul>
<li>همه‌ی کارهای بالا را انجام داده‌اید و سایت هنوز کند است.</li>
<li>با اضافه شدن هر دسته محصول، سایت کندتر می‌شود.</li>
<li>سبد خرید و صفحه‌ی پرداخت کندترین صفحه‌ها هستند.</li>
<li>مدام هاست را ارتقا می‌دهید و هزینه‌اش بالا می‌رود، اما سرعت چندان بهتر نمی‌شود.</li>
<li>هر به‌روزرسانی یک بخش از سایت را خراب می‌کند و برای سرعت جرئت تغییر ندارید.</li>
</ul>

<p>در این حالت، ادامه‌ی وصله‌کاری معمولاً از بازسازی گران‌تر تمام می‌شود. اینکه بازسازی با همان پلتفرم باشد یا فروشگاه اختصاصی، به کسب‌وکار شما بستگی دارد؛ مقاله‌ی <a href="{{woo}}">ووکامرس یا فروشگاه اختصاصی؟</a> برای همین تصمیم نوشته شده است.</p>

<h2>سؤالات متداول</h2>

<h3>باید امتیاز ۱۰۰ از PageSpeed بگیرم؟</h3>
<p>نه. امتیاز ۱۰۰ هدف نیست؛ هدف این است که مشتری واقعی، با گوشی واقعی، صفحه را سریع ببیند و بتواند خرید کند. اگر سه معیار Core Web Vitals در محدوده‌ی خوب باشند، وضعیتتان مناسب است.</p>

<h3>CDN مشکل را حل می‌کند؟</h3>
<p>CDN فایل‌های ثابت مثل عکس، فونت و فایل‌های CSS را سریع‌تر می‌رساند و کمک می‌کند. اما اگر کندی از سرور، دیتابیس یا کد باشد، CDN آن را حل نمی‌کند.</p>

<h3>افزایش سرعت گران است؟</h3>
<p>نه لزوماً. بخش زیادی از بهبود سرعت با کارهای ساده‌ی بالا به دست می‌آید. فقط وقتی مشکل در ساختار سایت باشد، هزینه‌ی جدی‌تری لازم است.</p>

<h3>سرعت روی فروش اثر دارد یا فقط روی سئو؟</h3>
<p>هر دو. سرعت بخشی از تجربه‌ی کاربری است و مشتری‌ای که منتظر می‌ماند، همان مشتری‌ای است که سبد خریدش را نیمه‌کاره رها می‌کند. درباره‌ی نقش تجربه‌ی کاربری در فروش، مقاله‌ی <a href="{{uiux}}">تفاوت UI و UX</a> را هم ببینید.</p>

<h2>جمع‌بندی</h2>

<p>کندی سایت فروشگاهی معمولاً یک دلیل ندارد؛ ترکیبی از هاست، افزونه‌ها، تصاویر و منابع خارجی است. اول اندازه بگیرید، بعد از ساده‌ترین راه‌حل‌ها شروع کنید و دوباره بسنجید. اگر بعد از همه‌ی این‌ها سایت هنوز کند بود، مشکل در ساختار است و وقت تصمیم بزرگ‌تری رسیده.</p>

<p>اگر نمی‌دانید کندی فروشگاهتان از کجاست، <a href="/fa/contact">با ما در تماس باشید</a> تا بررسی کنیم و بگوییم با بهینه‌سازی درست می‌شود یا به بازسازی نیاز دارد.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>A customer clicks on your product, the page stays blank, they wait a few seconds and go back to the next Google result. You never see this in your reports; you only see that sales aren't growing the way they should.</strong></p>

<p>A slow store costs you twice: the customer who won't wait, and the rankings you lose, because speed and user experience are part of how Google ranks pages. The good news is that most causes of a slow store are well known, and many have simple fixes.</p>

<h2>First, measure it properly</h2>

<p>"My site is slow" is a feeling, not a number. Measure before you change anything:</p>
<ul>
<li><strong>Tools:</strong> Google PageSpeed Insights, GTmetrix, or Lighthouse in Chrome's developer tools.</li>
<li><strong>Test on mobile:</strong> most customers shop on a phone over mobile data, not on an office laptop with Wi-Fi.</li>
<li><strong>Don't test only the home page:</strong> measure a product page, a category page, the cart and the checkout too. The slowest page is usually the one where money changes hands.</li>
</ul>

<p>Google uses three key metrics called <strong>Core Web Vitals</strong>, and they are worth knowing:</p>

<table>
<thead>
<tr><th>Metric</th><th>What it measures</th><th>Good value</th></tr>
</thead>
<tbody>
<tr><td>LCP</td><td>How long the largest element (usually the product photo) takes to appear</td><td>2.5 seconds or less</td></tr>
<tr><td>INP</td><td>How quickly the page responds after a click or tap</td><td>200 milliseconds or less</td></tr>
<tr><td>CLS</td><td>How much the layout shifts while the page loads</td><td>0.1 or less</td></tr>
</tbody>
</table>

<h2>9 common causes of a slow online store</h2>

<h3>1. Cheap shared hosting</h3>
<p>On shared hosting, your site shares server resources with dozens or hundreds of other sites. When one of them gets busy, so does yours. For a store with real sales, cheap hosting is usually the most expensive saving.</p>
<p><strong>Fix:</strong> upgrade to a higher plan or a VPS with dedicated resources.</p>

<h3>2. Server location</h3>
<p>If most of your customers are in one country and your server is on another continent, every request travels further and is more exposed to network disruptions.</p>
<p><strong>Fix:</strong> host close to your customers.</p>

<h3>3. Heavy themes and page builders</h3>
<p>Multipurpose themes and page builders such as Elementor load a lot of code on every page in order to do everything, including code that is never used.</p>
<p><strong>Fix:</strong> a lighter theme, or at least disabling the theme features you don't use.</p>

<h3>4. Too many plugins</h3>
<p>Every plugin runs its own code, sometimes on every page, even pages that have nothing to do with it. The plugin installed once for a campaign and then forgotten is still slowing your site down.</p>
<p><strong>Fix:</strong> review your plugins and delete (not just deactivate) the ones you don't need. If several do the same job, keep one.</p>

<h3>5. Unoptimized images</h3>
<p>A product photo uploaded straight from a camera or phone can weigh several megabytes, while it is displayed as a small card.</p>
<p><strong>Fix:</strong> compress and resize images, use the WebP format, and lazy-load images further down the page.</p>

<h3>6. No caching</h3>
<p>Without caching, the server rebuilds every page for every visitor, even a page that hasn't changed in the last hour.</p>
<p><strong>Fix:</strong> enable page caching and browser caching. Keep in mind that the cart and checkout differ for every customer and can't be cached; their speed depends on the server and the code itself.</p>

<h3>7. Slow or blocked third-party resources</h3>
<p>Fonts loaded from external services, live-chat widgets, analytics and tracking tags, and any script that comes from another site. If one of these services is slow or blocked in your customers' region, the browser may wait several seconds before the page fully appears.</p>
<p><strong>Fix:</strong> host fonts and required files on your own server, and remove third-party scripts you don't need.</p>

<h3>8. A bloated database and heavy search</h3>
<p>Over time, the database fills with old orders, page revisions and temporary data. With many products and variants, product filters and search get heavy too.</p>
<p><strong>Fix:</strong> clean the database regularly and optimize search and filters. In larger stores, this usually takes a developer.</p>

<h3>9. Poor or patched-together code</h3>
<p>Custom changes added to the theme or plugins in a hurry, without a plan, are often the most hidden cause of slowness, and no automated tool will fix them.</p>
<p><strong>Fix:</strong> have a developer review the code and rewrite the slow parts.</p>

<h2>What you can do this week</h2>
<ol>
<li>Measure the home page, one product page and the checkout on mobile, and write the numbers down.</li>
<li>Compress your heaviest images.</li>
<li>Delete plugins you don't need.</li>
<li>Turn on caching.</li>
<li>Remove unnecessary external scripts and fonts.</li>
<li>Measure again and compare with your first numbers.</li>
</ol>

<p>These few steps make a noticeable difference for many stores.</p>

<h2>When optimizing is no longer enough</h2>

<p>Sometimes the problem isn't in the details but in the structure of the site itself. These signs suggest you have reached that point:</p>
<ul>
<li>You have done everything above and the site is still slow.</li>
<li>The site gets slower with every product category you add.</li>
<li>The cart and checkout are your slowest pages.</li>
<li>You keep upgrading hosting and paying more, but speed barely improves.</li>
<li>Every update breaks something, and you no longer dare change anything to improve speed.</li>
</ul>

<p>At that point, more patching usually costs more than rebuilding. Whether to rebuild on the same platform or go custom depends on your business; <a href="{{woo}}">WooCommerce or a custom store?</a> was written for exactly that decision.</p>

<h2>Frequently asked questions</h2>

<h3>Do I need a PageSpeed score of 100?</h3>
<p>No. A perfect score isn't the goal; the goal is that a real customer, on a real phone, sees the page quickly and can buy. If all three Core Web Vitals are in the good range, you are in good shape.</p>

<h3>Will a CDN fix it?</h3>
<p>A CDN delivers static files such as images, fonts and CSS faster, which helps. But if the slowness comes from the server, the database or the code, a CDN won't fix it.</p>

<h3>Is speeding up a store expensive?</h3>
<p>Not necessarily. Much of the improvement comes from the simple steps above. Serious cost only comes in when the problem is in the structure of the site.</p>

<h3>Does speed affect sales, or only SEO?</h3>
<p>Both. Speed is part of the user experience, and the customer who has to wait is the same customer who abandons their cart. For more on how user experience affects sales, see <a href="{{uiux}}">UI vs UX, explained simply</a>.</p>

<h2>Conclusion</h2>

<p>A slow store rarely has a single cause; it is usually a mix of hosting, plugins, images and third-party resources. Measure first, start with the simplest fixes, then measure again. If the site is still slow after all that, the problem is structural and a bigger decision is due.</p>

<p>Not sure where your store's slowness comes from? <a href="/en/contact">Get in touch</a> and we'll take a look and tell you whether optimizing will fix it or it needs a rebuild.</p>
HTML;
    }
}
