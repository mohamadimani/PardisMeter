<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\Concerns\ResolvesContentLinks;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddWooVsCustomStoreArticleSeeder
 *
 * «ووکامرس یا فروشگاه اختصاصی؟» — a buyer-intent article from the 90-day
 * roadmap: the reader already sells and is choosing a platform. It says
 * plainly when WooCommerce is the better choice; an honest comparison is
 * what makes the case for a custom store believable.
 *
 * Safe to run more than once: matched by its slugs and updated in place.
 */
class AddWooVsCustomStoreArticleSeeder extends Seeder
{
    use ResolvesContentLinks;

    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: ووکامرس یا فروشگاه اختصاصی؟';

    protected const SLUG_FA = 'ووکامرس-یا-فروشگاه-اختصاصی';

    protected const SLUG_EN = 'woocommerce-vs-custom-online-store';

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
            'cost' => [Article::class, ['hazine-tarahi-site', 'website-design-cost'], 'articles'],
            'basalam' => [Article::class, ['site-ya-basalam', 'own-site-or-marketplace'], 'articles'],
            'enamad' => [Article::class, ['اینماد-چیست', 'what-is-enamad'], 'articles'],
            'mahdiar' => [Project::class, ['mahdiar-watch', 'فروشگاه-ساعت-مهدیار'], 'projects'],
            'uniq' => [Project::class, ['uniq-electronic', 'فروشگاه-یونیک-الکترونیک'], 'projects'],
        ];

        $article->fill([
            'category_id' => $category->id,
            'user_id' => User::query()->oldest('id')->value('id'),

            'title' => [
                'fa' => 'ووکامرس یا فروشگاه اختصاصی؟ کدام برای برند شما مناسب‌تر است',
                'en' => 'WooCommerce or a Custom Online Store? Which Fits Your Brand',
            ],
            'slug' => [
                'fa' => self::SLUG_FA,
                'en' => self::SLUG_EN,
            ],
            'excerpt' => [
                'fa' => 'ووکامرس سریع و ارزان راه می‌افتد و برای خیلی از فروشگاه‌ها انتخاب درستی است؛ اما از یک جایی به بعد، کندی، افزونه‌های نال‌شده و منطق فروشی که در هیچ افزونه‌ای نیست، جلوی رشد را می‌گیرد. این مقاله صادقانه مقایسه می‌کند و یک چک‌لیست تصمیم به شما می‌دهد.',
                'en' => 'WooCommerce is quick and cheap to launch, and for many stores it is the right call. But past a certain point, slowness, plugin sprawl and sales logic no plugin covers start holding growth back. This article compares the two honestly and ends with a decision checklist.',
            ],

            'body' => [
                'fa' => $this->resolveLinks($this->bodyFa(), 'fa', $links),
                'en' => $this->resolveLinks($this->bodyEn(), 'en', $links),
            ],

            'featured_image_alt' => [
                'fa' => 'مقایسه‌ی ووکامرس و فروشگاه اینترنتی اختصاصی',
                'en' => 'WooCommerce compared with a custom-built online store',
            ],

            'meta_title' => [
                'fa' => 'ووکامرس یا فروشگاه اختصاصی؟ مقایسه‌ی کامل و صادقانه',
                'en' => 'WooCommerce vs Custom Online Store: An Honest Comparison',
            ],
            'meta_description' => [
                'fa' => 'ووکامرس یا سایت فروشگاهی اختصاصی؟ مقایسه‌ی هزینه، سرعت، امنیت و امکانات، اینکه ووکامرس کجا کافی است و کجا محدودتان می‌کند، به‌همراه چک‌لیست تصمیم.',
                'en' => 'WooCommerce or a custom online store? Compare cost, speed, security and features, see where WooCommerce is enough and where it holds you back, plus a checklist.',
            ],
            'meta_keywords' => [
                'fa' => 'ووکامرس یا فروشگاه اختصاصی، مقایسه ووکامرس، فروشگاه اینترنتی اختصاصی، طراحی سایت فروشگاهی اختصاصی، معایب ووکامرس، سایت فروشگاهی لاراول',
                'en' => 'WooCommerce vs custom store, custom online store, custom ecommerce website, WooCommerce limitations, Laravel ecommerce',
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
            ['fa' => 'ووکامرس', 'en' => 'WooCommerce'],
            ['fa' => 'طراحی سایت', 'en' => 'Web Design'],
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
<p><strong>اگر می‌خواهید فروشگاه اینترنتی راه بیندازید یا فروشگاه فعلی‌تان دیگر جواب نمی‌دهد، احتمالاً به این سؤال رسیده‌اید: ووکامرس کافی است یا باید فروشگاه اختصاصی ساخت؟ جواب درست برای همه یکی نیست، و هر کس فقط یکی از این دو را می‌فروشد، معمولاً فقط نیمی از ماجرا را می‌گوید.</strong></p>

<p>این مقاله هر دو طرف را صادقانه بررسی می‌کند: ووکامرس کجا بهترین انتخاب است، کجا جلوی رشد شما را می‌گیرد، و چطور برای کسب‌وکار خودتان تصمیم بگیرید.</p>

<h2>ووکامرس چیست؟</h2>

<p>ووکامرس (WooCommerce) یک افزونه‌ی رایگان برای وردپرس است که یک سایت وردپرسی را به فروشگاه تبدیل می‌کند. ظاهر فروشگاه را قالب تعیین می‌کند و هر امکان اضافه‌ای، از درگاه پرداخت تا فیلتر محصولات و کد تخفیف پیشرفته، معمولاً با یک افزونه‌ی دیگر اضافه می‌شود.</p>

<p>بزرگ‌ترین مزیت ووکامرس همین است: با یک قالب و چند افزونه، در مدت کوتاهی یک فروشگاه کامل دارید.</p>

<h2>فروشگاه اختصاصی یعنی چه؟</h2>

<p>فروشگاه اختصاصی برای همان کسب‌وکار ساخته می‌شود، نه برای «همه». معنی‌اش این نیست که همه‌چیز از صفر نوشته شود؛ معمولاً روی یک فریم‌ورک استاندارد و شناخته‌شده مثل Laravel ساخته می‌شود و فقط بخش‌هایی که کسب‌وکار شما نیاز دارد، دقیقاً به همان شکلی که نیاز دارد، پیاده می‌شود.</p>

<p>تفاوت اصلی در این است که در ووکامرس شما کسب‌وکارتان را با امکانات موجود تطبیق می‌دهید، و در فروشگاه اختصاصی، سایت با کسب‌وکار شما تطبیق داده می‌شود.</p>

<h2>مقایسه در یک نگاه</h2>

<table>
<thead>
<tr><th>موضوع</th><th>ووکامرس</th><th>فروشگاه اختصاصی</th></tr>
</thead>
<tbody>
<tr><td>هزینه‌ی اولیه</td><td>کمتر</td><td>بیشتر</td></tr>
<tr><td>زمان راه‌اندازی</td><td>چند روز تا چند هفته</td><td>چند هفته تا چند ماه</td></tr>
<tr><td>سرعت سایت</td><td>با افزایش افزونه‌ها و محصولات معمولاً کند می‌شود</td><td>فقط کد لازم اجرا می‌شود؛ قابل‌کنترل‌تر</td></tr>
<tr><td>امکانات خاص کسب‌وکار</td><td>محدود به افزونه‌های موجود</td><td>هر منطقی که لازم باشد</td></tr>
<tr><td>امنیت</td><td>وابسته به به‌روز بودن ده‌ها افزونه از سازنده‌های مختلف</td><td>سطح حمله‌ی کوچک‌تر، اما وابسته به کیفیت توسعه‌دهنده</td></tr>
<tr><td>نگهداری</td><td>به‌روزرسانی مداوم و رفع تداخل افزونه‌ها</td><td>قرارداد پشتیبانی با توسعه‌دهنده</td></tr>
<tr><td>وابستگی</td><td>به سازنده‌های افزونه‌ها</td><td>به توسعه‌دهنده (اگر کد استاندارد و مستند نباشد)</td></tr>
</tbody>
</table>

<h2>ووکامرس کجا انتخاب درستی است؟</h2>

<p>اگر این‌ها درباره‌ی شما صدق می‌کند، احتمالاً ووکامرس فعلاً بهترین گزینه است:</p>
<ul>
<li><strong>تازه شروع کرده‌اید</strong> و هنوز مطمئن نیستید محصولتان آنلاین فروش می‌رود.</li>
<li><strong>تعداد محصولات کم است</strong> و هر محصول یک قیمت و یک موجودی ساده دارد.</li>
<li><strong>روند خریدتان استاندارد است:</strong> سبد خرید، پرداخت، ارسال. بدون قاعده‌ی خاص.</li>
<li><strong>بودجه‌ی محدودی دارید</strong> و ترجیح می‌دهید پول را خرج تبلیغات و موجودی کنید.</li>
</ul>

<p>در این شرایط، ساختن فروشگاه اختصاصی مثل ساختن کارخانه پیش از اینکه بدانید محصولتان خریدار دارد یا نه. اول بازار را امتحان کنید.</p>

<h2>کجا ووکامرس شما را محدود می‌کند؟</h2>

<h3>۱. وقتی منطق فروشتان در هیچ افزونه‌ای نیست</h3>
<p>کد تخفیفی که هم سقف مبلغ دارد، هم فقط روی یک دسته اعمال می‌شود و هم یک بار برای هر مشتری قابل استفاده است. رزرو کالای ناموجود. محصولی که در چند ولتاژ و رنگ عرضه می‌شود و هر ترکیبش قیمت و موجودی جدا دارد. هماهنگ‌ماندن موجودی با غرفه‌ی باسلام. هرکدام از این‌ها یعنی یک افزونه‌ی دیگر، یا ترکیب چند افزونه که قرار نبوده با هم کار کنند.</p>

<h3>۲. وقتی سایت کند می‌شود</h3>
<p>هر افزونه کد خودش را در هر صفحه اجرا می‌کند. فروشگاهی که با ده افزونه سریع بود، با سی افزونه و چند هزار محصول معمولاً کند می‌شود، و سبد خرید و صفحه‌ی پرداخت که قابل کش‌کردن نیستند، کندتر از بقیه.</p>

<h3>۳. افزونه‌های نال‌شده</h3>
<p>این مشکل در ایران جدی‌تر است. خرید نسخه‌ی اصلی افزونه‌های حرفه‌ای به پرداخت ارزی نیاز دارد، برای همین خیلی از فروشگاه‌ها نسخه‌ی «نال‌شده» (کرک‌شده) نصب می‌کنند. این نسخه‌ها به‌روزرسانی امنیتی نمی‌گیرند و گاهی خودشان حاوی کد مخرب‌اند؛ یعنی دقیقاً روی سایتی که اطلاعات مشتری و پرداخت در آن است.</p>

<h3>۴. وقتی هر به‌روزرسانی یک چیزی را خراب می‌کند</h3>
<p>وردپرس، ووکامرس، قالب و هر افزونه جداگانه به‌روز می‌شوند. اگر به‌روز نکنید، امنیت در خطر است؛ اگر به‌روز کنید، ممکن است دو افزونه با هم تداخل پیدا کنند و صفحه‌ی پرداخت از کار بیفتد.</p>

<h3>۵. وقتی پنل مدیریت برای تیمتان گیج‌کننده است</h3>
<p>پنل ووکامرس برای همه‌ی فروشگاه‌های دنیا طراحی شده است. کارمندی که فقط باید سفارش‌ها را پیگیری کند، با ده‌ها منو روبه‌رو می‌شود که به کارش ربطی ندارند.</p>

<h2>هزینه‌ی واقعی را چطور مقایسه کنیم؟</h2>

<p>اشتباه رایج این است که فقط هزینه‌ی راه‌اندازی مقایسه شود. هزینه‌ی واقعی، جمع هزینه‌ها در دو سه سال است:</p>
<ul>
<li><strong>ووکامرس:</strong> قالب، افزونه‌های حرفه‌ای و تمدید سالانه‌ی لایسنس‌ها، ارتقای هاست وقتی سایت کند می‌شود، و ساعت‌هایی که صرف رفع تداخل‌ها و مشکلات به‌روزرسانی می‌شود.</li>
<li><strong>فروشگاه اختصاصی:</strong> هزینه‌ی اولیه‌ی بیشتر و قرارداد پشتیبانی ماهانه، اما معمولاً بدون هزینه‌های پراکنده و پیش‌بینی‌نشده.</li>
</ul>

<p>برای کسب‌وکاری که فروش ثابت دارد، یک ساعت از کار افتادن صفحه‌ی پرداخت، خودش یک هزینه است. برای جزئیات قیمت‌ها، مقاله‌ی <a href="{{cost}}">هزینه‌ی طراحی سایت در ۱۴۰۵</a> را ببینید یا <a href="/fa/pricing">هزینه‌ی پروژه‌ی خودتان را تخمین بزنید</a>.</p>

<h2>دو نمونه‌ی واقعی</h2>

<p>در <a href="{{mahdiar}}">فروشگاه ساعت مهدیار</a>، تمرکز روی ابزارهای فروش بود: کد تخفیف چندلایه با سقف مبلغ، حداقل سفارش و بازه‌ی زمانی، رزرو کالای ناموجود و پیشنهاد ویژه‌ی زمان‌دار. در <a href="{{uniq}}">فروشگاه یونیک الکترونیک</a>، چالش اصلی تنوع محصول بود: قطعه‌ای که در چند ولتاژ و ظرفیت عرضه می‌شود و هر ترکیبش قیمت و موجودی خودش را دارد، به‌همراه اتصال مستقیم به باسلام.</p>

<p>هر دو فروشگاه اختصاصی ساخته شدند، چون این منطق‌ها بخش اصلی کسب‌وکارشان بود، نه یک امکان جانبی.</p>

<h2>اشتباه‌های رایج در این انتخاب</h2>
<ol>
<li><strong>تصمیم فقط بر اساس قیمت اولیه:</strong> ارزان‌ترین گزینه‌ی امروز، لزوماً ارزان‌ترین گزینه‌ی دو سال بعد نیست.</li>
<li><strong>ساخت فروشگاه اختصاصی پیش از امتحان بازار:</strong> اگر هنوز نمی‌دانید چه چیزی فروش می‌رود، با ووکامرس شروع کنید.</li>
<li><strong>ووکامرس با چهل افزونه:</strong> اگر برای هر نیاز یک افزونه نصب کرده‌اید، احتمالاً دیگر از ووکامرس فراتر رفته‌اید.</li>
<li><strong>مالک نبودن سایت خودتان:</strong> در هر دو حالت، دامنه، دسترسی کامل هاست و پنل، و در فروشگاه اختصاصی کد منبع، باید به نام و در اختیار خودتان باشد.</li>
</ol>

<h2>چک‌لیست تصمیم</h2>

<p>به این شش سؤال جواب بدهید:</p>
<ol>
<li>فروش آنلاین شما ثابت و قابل‌پیش‌بینی است؟</li>
<li>منطق فروشتان (تخفیف، قیمت‌گذاری، تنوع محصول، ارسال) چیزی دارد که در فروشگاه‌های معمولی نیست؟</li>
<li>بیش از چند صد محصول یا ترکیب محصول دارید؟</li>
<li>در باسلام، دیجی‌کالا یا جای دیگری هم می‌فروشید و موجودی باید هماهنگ بماند؟</li>
<li>فروشگاه فعلی‌تان کند است یا با هر به‌روزرسانی مشکل پیدا می‌کند؟</li>
<li>چند نفر در تیمتان با پنل مدیریت کار می‌کنند؟</li>
</ol>

<p><strong>اگر به سه سؤال یا بیشتر جواب «بله» دادید</strong>، فروشگاه اختصاصی احتمالاً در دو سه سال آینده به‌صرفه‌تر است. اگر کمتر بود، با خیال راحت ووکامرس را انتخاب کنید و هر وقت به این نقطه رسیدید، دوباره فکر کنید.</p>

<h2>سؤالات متداول</h2>

<h3>اگر الان ووکامرس داشته باشم، بعداً می‌شود به فروشگاه اختصاصی رفت؟</h3>
<p>بله. محصولات، مشتریان و سفارش‌ها قابل انتقال‌اند. نکته‌ی مهم حفظ سئو است: آدرس صفحه‌های محصول باید با ریدایرکت دائمی (301) به آدرس‌های جدید منتقل شوند تا رتبه‌ی گوگل از دست نرود.</p>

<h3>آیا فروشگاه اختصاصی را خودم می‌توانم مدیریت کنم؟</h3>
<p>بله. افزودن محصول، مدیریت سفارش، کد تخفیف و گزارش‌ها همه از پنل مدیریت انجام می‌شود و به برنامه‌نویس نیازی ندارد. برنامه‌نویس فقط برای افزودن امکانات جدید لازم است.</p>

<h3>اگر توسعه‌دهنده در دسترس نباشد چه؟</h3>
<p>این ریسک واقعی است و راه‌حلش این است که فروشگاه روی یک فریم‌ورک رایج (مثل Laravel) و با کد خوانا ساخته شود و کد منبع به شما تحویل داده شود. در این صورت هر توسعه‌دهنده‌ی دیگری هم می‌تواند ادامه‌اش دهد.</p>

<h3>باسلام را چه کنم؟</h3>
<p>لازم نیست بین باسلام و سایت انتخاب کنید. این موضوع را در مقاله‌ی <a href="{{basalam}}">سایت اختصاصی داشته باشم یا باسلام؟</a> مفصل توضیح داده‌ایم.</p>

<h3>برای فروشگاه اختصاصی، اینماد و درگاه پرداخت چطور است؟</h3>
<p>دقیقاً مثل ووکامرس. درگاه‌های پرداخت ایرانی به هر دو وصل می‌شوند و اینماد هم به دامنه و کسب‌وکار شما داده می‌شود، نه به نوع سایت. جزئیاتش در مقاله‌ی <a href="{{enamad}}">اینماد چیست و چطور بگیریم؟</a> آمده است.</p>

<h2>جمع‌بندی</h2>

<p>ووکامرس برای شروع، امتحان بازار و فروشگاه‌های ساده انتخاب خوب و منطقی است. فروشگاه اختصاصی برای کسب‌وکاری است که فروش ثابت دارد و منطق فروشش آن‌قدر خاص است که با افزونه‌ها وصله‌پینه می‌شود. سؤال درست «کدام بهتر است؟» نیست؛ «کدام برای مرحله‌ای که الان در آن هستم مناسب است؟» است.</p>

<p>اگر مطمئن نیستید در کدام مرحله‌اید، <a href="/fa/contact">با ما در تماس باشید</a>. در یک گفت‌وگوی کوتاه می‌گوییم کدام گزینه برای شما منطقی‌تر است، حتی اگر جواب ووکامرس باشد.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>If you are about to launch an online store, or your current one isn't keeping up, you have probably asked yourself: is WooCommerce enough, or do I need a custom-built store? There is no single right answer, and anyone who only sells one of the two usually tells you half the story.</strong></p>

<p>This article looks at both sides honestly: where WooCommerce is the best choice, where it holds you back, and how to decide for your own business.</p>

<h2>What is WooCommerce?</h2>

<p>WooCommerce is a free WordPress plugin that turns a WordPress site into a store. A theme decides how the store looks, and almost every extra feature, from payment gateways to product filters to advanced discount codes, is added with yet another plugin.</p>

<p>That is its biggest strength: with one theme and a handful of plugins, you have a complete store in very little time.</p>

<h2>What does "custom store" mean?</h2>

<p>A custom store is built for one specific business, not for "everyone". That doesn't mean writing everything from scratch: it is usually built on a well-known, standard framework such as Laravel, and only the parts your business needs are implemented, exactly the way it needs them.</p>

<p>The key difference: with WooCommerce, you adapt your business to the features available. With a custom store, the site is adapted to your business.</p>

<h2>At a glance</h2>

<table>
<thead>
<tr><th>Aspect</th><th>WooCommerce</th><th>Custom store</th></tr>
</thead>
<tbody>
<tr><td>Upfront cost</td><td>Lower</td><td>Higher</td></tr>
<tr><td>Time to launch</td><td>Days to weeks</td><td>Weeks to months</td></tr>
<tr><td>Speed</td><td>Usually slows down as plugins and products grow</td><td>Only the code you need runs; easier to control</td></tr>
<tr><td>Business-specific features</td><td>Limited to existing plugins</td><td>Whatever logic you need</td></tr>
<tr><td>Security</td><td>Depends on dozens of plugins from different vendors staying updated</td><td>Smaller attack surface, but depends on the developer's quality</td></tr>
<tr><td>Maintenance</td><td>Constant updates and fixing plugin conflicts</td><td>A support contract with the developer</td></tr>
<tr><td>Dependency</td><td>On plugin vendors</td><td>On the developer (if the code isn't standard and documented)</td></tr>
</tbody>
</table>

<h2>When WooCommerce is the right choice</h2>

<p>If these describe you, WooCommerce is probably your best option for now:</p>
<ul>
<li><strong>You are just starting out</strong> and don't yet know whether your product sells online.</li>
<li><strong>You have few products</strong>, each with a single price and simple stock.</li>
<li><strong>Your checkout is standard:</strong> cart, payment, shipping. No special rules.</li>
<li><strong>Your budget is tight</strong> and you would rather spend it on marketing and inventory.</li>
</ul>

<p>In that situation, building a custom store is like building a factory before you know anyone wants the product. Test the market first.</p>

<h2>Where WooCommerce holds you back</h2>

<h3>1. When your sales logic isn't in any plugin</h3>
<p>A discount code with a maximum amount, valid for one category, usable once per customer. Reserving out-of-stock items. A product that comes in several voltages and colors, where each combination has its own price and stock. Keeping inventory in sync with a marketplace. Each of these means another plugin, or a combination of plugins that were never designed to work together.</p>

<h3>2. When the site slows down</h3>
<p>Every plugin runs its own code on every page. A store that was fast with ten plugins usually slows down with thirty plugins and a few thousand products, and the cart and checkout, which can't be cached, slow down the most.</p>

<h3>3. Unlicensed ("nulled") plugins</h3>
<p>When premium plugins are hard or expensive to buy, many stores install cracked copies. These never receive security updates and sometimes contain malicious code, on exactly the site that handles customer data and payments.</p>

<h3>4. When every update breaks something</h3>
<p>WordPress, WooCommerce, the theme and each plugin all update separately. Skip updates and security suffers; apply them and two plugins may conflict and take the checkout down.</p>

<h3>5. When the admin panel confuses your team</h3>
<p>The WooCommerce dashboard is designed for every store in the world. A staff member who only needs to process orders faces dozens of menus that have nothing to do with their job.</p>

<h2>How to compare the real cost</h2>

<p>The common mistake is comparing launch costs only. The real cost is the total over two or three years:</p>
<ul>
<li><strong>WooCommerce:</strong> theme, premium plugins and their yearly license renewals, hosting upgrades when the site slows down, and the hours spent fixing conflicts and update problems.</li>
<li><strong>Custom store:</strong> a higher upfront cost and a monthly support contract, but usually without scattered, unexpected expenses.</li>
</ul>

<p>For a business with steady sales, an hour of broken checkout is a cost in itself. For pricing details, see <a href="{{cost}}">how much a website costs</a>, or <a href="/en/pricing">estimate your own project</a>.</p>

<h2>Two real examples</h2>

<p>For <a href="{{mahdiar}}">Mahdiyar Watch</a>, the focus was sales tools: layered discount codes with caps, minimum order amounts and date ranges, reservation of out-of-stock items, and time-limited special offers. For <a href="{{uniq}}">Uniq Electronic</a>, the main challenge was product variety: a part that comes in several voltages and capacities, each combination with its own price and stock, plus a direct connection to the Basalam marketplace.</p>

<p>Both stores were built custom because that logic was the core of the business, not a side feature.</p>

<h2>Common mistakes when choosing</h2>
<ol>
<li><strong>Deciding on upfront price alone:</strong> the cheapest option today isn't necessarily the cheapest in two years.</li>
<li><strong>Building custom before testing the market:</strong> if you don't yet know what sells, start with WooCommerce.</li>
<li><strong>WooCommerce with forty plugins:</strong> if you have installed a plugin for every need, you have probably outgrown it.</li>
<li><strong>Not owning your own site:</strong> either way, the domain, full hosting and admin access, and for a custom store the source code, must be in your name and in your hands.</li>
</ol>

<h2>Decision checklist</h2>

<p>Answer these six questions:</p>
<ol>
<li>Are your online sales steady and predictable?</li>
<li>Does your sales logic (discounts, pricing, product variants, shipping) include something ordinary stores don't have?</li>
<li>Do you have more than a few hundred products or product combinations?</li>
<li>Do you also sell on marketplaces, with stock that has to stay in sync?</li>
<li>Is your current store slow, or does it break with updates?</li>
<li>Do several people on your team work in the admin panel?</li>
</ol>

<p><strong>Three or more "yes" answers</strong> mean a custom store will probably pay off over the next two or three years. Fewer than that, and WooCommerce is a perfectly good choice; revisit the question when you reach that point.</p>

<h2>Frequently asked questions</h2>

<h3>If I'm on WooCommerce now, can I move to a custom store later?</h3>
<p>Yes. Products, customers and orders can all be migrated. The key is protecting SEO: product URLs must be permanently redirected (301) to their new addresses so you don't lose your Google rankings.</p>

<h3>Can I manage a custom store myself?</h3>
<p>Yes. Adding products, handling orders, creating discount codes and viewing reports all happen in the admin panel, without a developer. You only need a developer to add new features.</p>

<h3>What if the developer is no longer available?</h3>
<p>That is a real risk. The answer is to build on a widely used framework (such as Laravel), with readable code, and to receive the source code. Then any other developer can pick it up.</p>

<h3>Do I have to give up my marketplace store?</h3>
<p>No, you don't have to choose. We explain how in <a href="{{basalam}}">own website or marketplace?</a></p>

<h2>Conclusion</h2>

<p>WooCommerce is a good, sensible choice for getting started, testing the market and running simple stores. A custom store is for businesses with steady sales and sales logic so specific that plugins only patch it together. The right question isn't "which is better?" but "which fits the stage I'm at right now?"</p>

<p>Not sure which stage you're at? <a href="/en/contact">Get in touch</a>. In a short conversation we'll tell you which option makes more sense for you, even if the answer is WooCommerce.</p>
HTML;
    }
}
