<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddBasalamSyncArticleSeeder
 *
 * «اتصال سایت به باسلام» — real searches ("نحوه اتصال سایت به باسلام",
 * "اتصال سایت وردپرس به باسلام", "افزونه اتصال سایت به باسلام") and the one
 * thing the site can back with its own work: the Uniq Electronic store.
 *
 * Every claim about that store comes from its code (uniqElectronic repo,
 * BasalamImportService and friends): products come IN from Basalam — single
 * or bulk, with variants and images — and prices and stock can be re-synced
 * from Basalam. Nothing is sent TO Basalam, so the article never says the
 * connection is two-way; publishing to Basalam is described only as something
 * possible, not something done.
 *
 * Safe to run more than once: matched by its Persian slug and updated in
 * place; the category and tags are reused if they exist.
 */
class AddBasalamSyncArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: اتصال سایت به باسلام';

    protected const SLUG = 'اتصال-سایت-به-باسلام';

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
                'fa' => 'اتصال سایت به باسلام؛ سایت خودت رو داشته باش، بدون اینکه غرفه‌ت رو از دست بدی',
                'en' => 'Connecting Your Website to Basalam: Your Own Store Without Losing Your Marketplace Shop',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'connect-your-website-to-basalam',
            ],
            'excerpt' => [
                'fa' => 'توی باسلام فروش داری و می‌خوای سایت خودت رو هم داشته باشی، ولی حوصله‌ی وارد کردن دوباره‌ی صدها محصول و هماهنگ نگه داشتن قیمت و موجودی رو نداری؟ این مقاله می‌گه اتصال سایت به باسلام چه شکل‌هایی داره، چه چیزهایی رو می‌شه خودکار کرد و یک اتصال واقعی در عمل چطور کار می‌کنه.',
                'en' => 'Selling on Basalam and want a website of your own, without re-entering hundreds of products or keeping prices and stock in step by hand? This article covers the ways a website can connect to Basalam, what can be automated, and how one real connection works in practice.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            // Used once a featured image is uploaded from the admin panel.
            'featured_image_alt' => [
                'fa' => 'اتصال سایت فروشگاهی به غرفه‌ی باسلام',
                'en' => 'Connecting an online store to a Basalam shop',
            ],

            'meta_title' => [
                'fa' => 'اتصال سایت به باسلام | ورود محصولات و همگام‌سازی قیمت و موجودی',
                'en' => 'Connecting Your Website to Basalam | Import Products, Sync Price & Stock',
            ],
            'meta_description' => [
                'fa' => 'نحوه‌ی اتصال سایت به باسلام: ورود محصولات غرفه به سایت، همگام‌سازی قیمت و موجودی، افزونه یا اتصال اختصاصی، و یک نمونه‌ی واقعی از فروشگاهی که به باسلام وصل شده.',
                'en' => 'How a website connects to Basalam: importing a shop’s products, syncing prices and stock, plugin or custom integration, and a real store that is connected.',
            ],
            'meta_keywords' => [
                'fa' => 'اتصال سایت به باسلام، نحوه اتصال سایت به باسلام، اتصال سایت فروشگاهی به باسلام، اتصال سایت وردپرس به باسلام، افزونه اتصال سایت به باسلام، باسلام',
                'en' => 'Basalam, connect website to Basalam, Basalam integration, Basalam product import, sync stock with marketplace, Iranian marketplace',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'باسلام', 'en' => 'Basalam'],
            ['fa' => 'طراحی سایت فروشگاهی', 'en' => 'E-commerce Design'],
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
<p><strong>توی باسلام غرفه داری، مشتری داری و فروش داری. حالا می‌خوای سایت خودت رو هم داشته باشی، ولی دو تا نگرانی جدی داری: اول اینکه صدها محصول رو باید دوباره یکی‌یکی وارد کنی، و دوم اینکه بعدش قیمت و موجودی رو توی دو جا هماهنگ نگه داری.</strong></p>

<p>خبر خوب اینه که لازم نیست بین سایت و باسلام یکی رو انتخاب کنی. سایت رو می‌شه به غرفه‌ی باسلام وصل کرد تا بخش زیادی از این کارها خودکار انجام بشه. توی این مقاله می‌گیم اتصال سایت به باسلام چه شکل‌هایی داره، چه چیزهایی رو می‌شه خودکار کرد، و یک اتصال واقعی در عمل چطور کار می‌کنه.</p>

<p>اگه هنوز بین سایت اختصاصی و فروش در بازارچه‌ها مردّدی، اول مقاله‌ی <a href="/fa/articles/site-ya-basalam">سایت اختصاصی داشته باشم یا باسلام؟</a> رو بخون.</p>

<h2>چرا سایت رو به باسلام وصل کنیم؟</h2>
<ul>
<li><strong>دو بار وارد نکردن محصول:</strong> محصولاتی که توی غرفه داری، با عکس‌ها و مدل‌هاشون، وارد سایت می‌شن.</li>
<li><strong>هماهنگ ماندن قیمت و موجودی:</strong> وقتی قیمت یا موجودی توی باسلام عوض می‌شه، سایت هم به‌روز می‌شه و مشتری کالایی رو نمی‌خره که تموم شده.</li>
<li><strong>از دست ندادن فروش باسلام:</strong> غرفه سر جاش می‌مونه و همچنان مشتری‌های خودش رو داره؛ سایت یه کانال فروش اضافه‌ست، نه جایگزین.</li>
<li><strong>سایتی که از روز اول پُره:</strong> به‌جای سایتی با چند محصول، از همون اول کل کاتالوگت روی سایته.</li>
</ul>

<h2>اتصال سایت به باسلام چه شکل‌هایی داره؟</h2>
<ol>
<li><strong>ورود محصولات از باسلام به سایت:</strong> اطلاعات محصولات غرفه (اسم، قیمت، تخفیف، موجودی، عکس‌ها، مدل‌ها و مشخصات) خونده می‌شه و توی سایت ثبت می‌شه. این پایه‌ی همه‌ی اتصال‌هاست.</li>
<li><strong>همگام‌سازی قیمت و موجودی:</strong> برای محصولاتی که از باسلام اومدن، قیمت و موجودی دوباره از باسلام خونده و توی سایت به‌روز می‌شه؛ با یه دکمه یا به‌صورت زمان‌بندی‌شده.</li>
<li><strong>ارسال محصول از سایت به باسلام:</strong> مسیر برعکس، یعنی ساختن یا به‌روز کردن محصول در غرفه از روی سایت. این کار به ابزارهایی بستگی داره که خود باسلام در اختیار فروشنده‌ها و توسعه‌دهنده‌ها می‌ذاره؛ پیش از برنامه‌ریزی براش، از امکانات و شرایط به‌روز باسلام مطمئن شو.</li>
</ol>
<p>برای بیشتر فروشنده‌ها، دو مورد اول همون چیزیه که واقعاً لازم دارن: غرفه همون مرجع اصلی محصولات می‌مونه و سایت ازش تغذیه می‌شه.</p>

<h2>افزونه‌ی آماده یا اتصال اختصاصی؟</h2>
<p>اگه سایتت وردپرسیه، افزونه‌هایی برای اتصال وردپرس به باسلام هست. برای شروع و نیازهای ساده می‌تونن کافی باشن. ولی قبل از انتخاب، این سؤال‌ها رو بپرس:</p>
<ul>
<li>مدل‌ها (رنگ، سایز و…) با قیمت و موجودی جدا درست منتقل می‌شن؟</li>
<li>عکس‌ها روی سرور خودت ذخیره می‌شن، یا فقط به فایل‌های باسلام لینک داده می‌شه؟ اگه فایل‌ها اونجا جابه‌جا یا حذف بشن، عکس‌های سایت از کار می‌افتن.</li>
<li>همگام‌سازی، ویرایش‌هایی رو که خودت توی سایت کردی (مثل توضیحات بهتر) پاک نمی‌کنه؟</li>
<li>اگه یه محصول رو عمداً از سایت حذف کردی، دفعه‌ی بعد دوباره برنمی‌گرده؟</li>
<li>دسته‌بندی‌های باسلام با دسته‌بندی‌های سایتت یکی نیستن؛ امکان انتخاب دسته‌ی مقصد هست؟</li>
</ul>
<p>هر جا جواب این سؤال‌ها «نه» بود، اتصال اختصاصی که برای منطق فروشگاه خودت ساخته بشه، ارزشش رو داره.</p>

<h2>یک نمونه‌ی واقعی: یونیک الکترونیک</h2>
<p><a href="/fa/projects/فروشگاه-یونیک-الکترونیک">یونیک الکترونیک</a>، فروشگاه قطعات الکترونیک، از قبل در باسلام غرفه داشت و نمی‌خواست فروش اونجا آسیب ببینه. اتصالی که براش ساختیم این‌طور کار می‌کنه:</p>
<ul>
<li><strong>ورود تکی:</strong> مدیر لینک یک محصول باسلام رو وارد می‌کنه، پیش‌نمایشش رو می‌بینه، دسته و برند رو انتخاب می‌کنه و قیمت رو بازبینی می‌کنه؛ بعد محصول ثبت می‌شه.</li>
<li><strong>ورود گروهی:</strong> با لینک یکی از محصولات، کل غرفه پیدا می‌شه و محصولاتش ۵۰ تا ۵۰ تا نمایش داده می‌شن تا مدیر انتخاب کنه کدوم‌ها وارد بشن.</li>
<li><strong>مدل‌ها با قیمت و موجودی خودشون</strong> منتقل می‌شن و <strong>عکس‌ها روی سرور خود سایت</strong> ذخیره می‌شن.</li>
<li><strong>همگام‌سازی با یک دکمه:</strong> قیمت و موجودی همه‌ی محصولاتی که از باسلام اومدن، دوباره از باسلام خونده می‌شه؛ بدون اینکه عکس‌ها و توضیحاتی که مدیر توی سایت ویرایش کرده دست بخورن.</li>
<li><strong>بدون تکرار:</strong> محصولی که قبلاً وارد شده دوباره ساخته نمی‌شه، و محصولی که مدیر عمداً حذف کرده با ورود گروهی برنمی‌گرده.</li>
</ul>
<p>از زبان خودشون:</p>
<blockquote>
<p>«بزرگ‌ترین نگرانی‌مون این بود که با راه‌اندازی سایت، فروش باسلاممون رو از دست بدیم. مهدی سایت رو مستقیم به باسلام وصل کرد و موجودی هر دو هماهنگه. دقیقاً همون چیزی شد که می‌خواستیم.»</p>
</blockquote>

<h2>قبل از اتصال، این‌ها رو بدون</h2>
<ul>
<li><strong>یک مرجع اصلی تعیین کن:</strong> معمولاً غرفه‌ی باسلام مرجع قیمت و موجودیه و سایت ازش به‌روز می‌شه. اگه قیمت رو هم توی سایت و هم توی باسلام دستی عوض کنی، معلوم نیست کدوم درسته.</li>
<li><strong>قیمت‌ها رو بازبینی کن:</strong> ممکنه بخوای قیمت سایت با باسلام فرق داشته باشه (مثلاً به‌خاطر کارمزد بازارچه). اتصال باید این امکان رو بده.</li>
<li><strong>اتصال‌ها به تغییرات باسلام وابسته‌ان:</strong> اگه باسلام شیوه‌ی ارائه‌ی اطلاعاتش رو عوض کنه، اتصال هم باید به‌روز بشه. اتصال خوب در این حالت پیغام روشن می‌ده و سایت رو خراب نمی‌کنه، و پشتیبانی ماهانه یعنی کسی هست که سریع درستش کنه.</li>
</ul>

<h2>پرسش‌های رایج</h2>

<h3>با اتصال سایت، غرفه‌ی باسلامم آسیبی می‌بینه؟</h3>
<p>نه. در اتصالی که محصولات رو از باسلام می‌خونه، چیزی توی غرفه تغییر نمی‌کنه؛ غرفه همون‌طور به فروشش ادامه می‌ده.</p>

<h3>قیمت و موجودی چقدر وقت یک‌بار به‌روز می‌شه؟</h3>
<p>بستگی به نحوه‌ی ساخت اتصال داره: با دکمه، هر وقت مدیر بخواد، یا به‌صورت خودکار در فاصله‌های مشخص.</p>

<h3>سایتم وردپرسیه؛ باید عوضش کنم؟</h3>
<p>نه لزوماً. اول ببین افزونه‌ها نیازت رو پوشش می‌دن یا نه (سؤال‌های بالا رو بپرس). اگه سایت کند یا ناپایدار شده، یا منطق فروشت خاصه، اون وقت سایت اختصاصی رو بررسی کن. <a href="/fa/articles/ecommerce-website-design-guide">راهنمای طراحی سایت فروشگاهی</a> کمکت می‌کنه.</p>

<h3>ساخت اتصال چقدر هزینه داره؟</h3>
<p>بستگی به تعداد محصولات، مدل‌ها و نوع همگام‌سازی داره. با <a href="/fa/pricing?tab=shop">محاسبه‌گر قیمت</a> امکانات فروشگاه رو ببین، یا برای اتصال به باسلام <a href="/fa/quote">درخواست مشاوره بده</a>.</p>

<h2>جمع‌بندی</h2>
<p>لازم نیست بین سایت خودت و غرفه‌ی باسلام یکی رو انتخاب کنی. با اتصال سایت به باسلام، محصولات یک‌بار وارد می‌شن، قیمت و موجودی هماهنگ می‌مونه، و غرفه همچنان فروش خودش رو داره؛ سایت هم یه کانال فروش اضافه و مستقل برات می‌سازه.</p>
<p>ما در بامبو وب، از تاکستان قزوین، فروشگاه اینترنتی اختصاصی می‌سازیم و تجربه‌ی واقعی اتصال به باسلام رو داریم. اگه می‌خوای ببینی برای غرفه‌ی تو چه اتصالی مناسبه، <a href="/fa/quote">درخواست مشاوره بده</a>.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>You have a shop on Basalam — one of Iran’s largest online marketplaces for independent sellers — with customers and steady sales. Now you want a website of your own, but two things worry you: re-entering hundreds of products one by one, and then keeping prices and stock in step in two places.</strong></p>

<p>The good news is that you don’t have to choose between a website and Basalam. A website can be connected to your Basalam shop so that much of this work happens automatically. This article covers the ways a website can connect to Basalam, what can be automated, and how one real connection works in practice.</p>

<p>If you’re still deciding between your own website and selling on marketplaces, start with <a href="/en/articles/own-site-or-marketplace">your own website or a marketplace?</a></p>

<h2>Why connect your website to Basalam?</h2>
<ul>
<li><strong>No entering products twice:</strong> the products in your shop come into the website, with their photos and variants.</li>
<li><strong>Prices and stock stay in step:</strong> when a price or stock level changes on Basalam, the website follows, so nobody buys something that has sold out.</li>
<li><strong>You keep your Basalam sales:</strong> the shop stays where it is, with its own customers; the website is an extra sales channel, not a replacement.</li>
<li><strong>A website that is full from day one:</strong> instead of a handful of products, your whole catalogue is online from the start.</li>
</ul>

<h2>What kinds of connection are there?</h2>
<ol>
<li><strong>Importing products from Basalam into the website:</strong> each product’s details — name, price, discount, stock, photos, variants and specifications — are read and created on the website. Every connection starts here.</li>
<li><strong>Syncing prices and stock:</strong> for products that came from Basalam, prices and stock are read again and updated on the website — at the press of a button or on a schedule.</li>
<li><strong>Sending products from the website to Basalam:</strong> the reverse direction — creating or updating products in your Basalam shop from the website. This depends on the tools Basalam itself offers sellers and developers; check what is currently available before planning for it.</li>
</ol>
<p>For most sellers, the first two are what they actually need: the Basalam shop stays the main source of product data, and the website is fed from it.</p>

<h2>A ready-made plugin or a custom connection?</h2>
<p>If your site runs on WordPress, there are plugins for connecting it to Basalam, and for a simple setup they may be enough. Before choosing one, ask:</p>
<ul>
<li>Are variants (colour, size and so on) carried over correctly, each with its own price and stock?</li>
<li>Are photos stored on your own server, or only linked to Basalam’s files? If those files move or disappear, your site’s images break.</li>
<li>Will syncing overwrite changes you’ve made on the website, such as better descriptions?</li>
<li>If you deliberately delete a product from the website, does it stay deleted?</li>
<li>Basalam’s categories won’t match yours; can you choose where each product goes?</li>
</ul>
<p>Wherever the answer is “no”, a custom connection built around how your store works is worth it.</p>

<h2>A real example: Uniq Electronic</h2>
<p><a href="/en/projects/uniq-electronic">Uniq Electronic</a>, an electronic components store, already had a Basalam shop and didn’t want its sales there to suffer. The connection we built works like this:</p>
<ul>
<li><strong>Single import:</strong> the owner pastes a Basalam product link, previews it, picks a category and brand and reviews the price; then the product is created.</li>
<li><strong>Bulk import:</strong> from the link of any one product, the whole shop is found and its products are listed 50 at a time for the owner to choose which to bring in.</li>
<li><strong>Variants keep their own price and stock</strong>, and <strong>photos are stored on the store’s own server</strong>.</li>
<li><strong>One-click sync:</strong> prices and stock for every product that came from Basalam are read again — without touching photos or descriptions the owner has edited on the website.</li>
<li><strong>No duplicates:</strong> a product already imported is never created twice, and one the owner deliberately deleted doesn’t come back with a bulk import.</li>
</ul>
<p>In their own words (translated from Persian):</p>
<blockquote>
<p>“Our biggest worry was that launching a website would cost us our Basalam sales. Mahdi connected the site straight to Basalam and stock is in sync on both. It turned out exactly as we wanted.”</p>
</blockquote>

<h2>Before you connect, know this</h2>
<ul>
<li><strong>Pick one source of truth:</strong> usually the Basalam shop is the reference for price and stock, and the website updates from it. If you change prices by hand in both places, nobody knows which is right.</li>
<li><strong>Review your prices:</strong> you may want website prices to differ from Basalam’s — for example because of marketplace fees. The connection should allow for that.</li>
<li><strong>Connections depend on Basalam’s changes:</strong> if Basalam changes how it provides its data, the connection has to be updated too. A good connection gives a clear message rather than breaking the site — and monthly support means someone is there to fix it quickly.</li>
</ul>

<h2>Frequently asked questions</h2>

<h3>Will connecting a website harm my Basalam shop?</h3>
<p>No. With a connection that reads products from Basalam, nothing in the shop changes; it keeps selling as before.</p>

<h3>How often are prices and stock updated?</h3>
<p>It depends on how the connection is built: at the press of a button whenever the owner wants, or automatically at set intervals.</p>

<h3>My site runs on WordPress. Do I need to replace it?</h3>
<p>Not necessarily. First see whether a plugin covers your needs (ask the questions above). If the site has become slow or unstable, or your selling has its own logic, then consider a custom build — our <a href="/en/articles/ecommerce-website-design-guide">guide to e-commerce website design</a> can help.</p>

<h3>What does a connection cost?</h3>
<p>It depends on the number of products and variants and the kind of sync. See the store features in our <a href="/en/pricing?tab=shop">price calculator</a>, or <a href="/en/quote">ask us for a consultation</a> about connecting to Basalam.</p>

<h2>Summary</h2>
<p>You don’t have to choose between your own website and your Basalam shop. Connected, your products are entered once, prices and stock stay in step, and the shop keeps its own sales — while the website gives you an extra, independent sales channel.</p>
<p>At Bambo Web, based in Takestan, Qazvin, we build custom online stores and have real experience connecting them to Basalam. To see what connection suits your shop, <a href="/en/quote">ask us for a consultation</a>.</p>
HTML;
    }
}
