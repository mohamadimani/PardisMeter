<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddTorobListingArticleSeeder
 *
 * «ثبت فروشگاه در ترب» — real searches ("شرایط ثبت سایت در ترب", "هزینه ثبت
 * فروشگاه در ترب", "ثبت فروشگاه در ترب بدون سایت"), read by store owners.
 *
 * Torob's rules change, so the article explains the shape of the process and
 * how to prepare a site, states no fees or exact requirements as fact, and
 * points to Torob's own guide. The one first-hand claim — TorobPay instalments
 * on the Mahdiyar Watch store — is in that store's code (watchShop repo,
 * TorobPayService); nothing says that store is listed on Torob.
 *
 * Safe to run more than once: matched by its Persian slug and updated in
 * place; the category and tags are reused if they exist.
 */
class AddTorobListingArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: ثبت فروشگاه در ترب';

    protected const SLUG = 'ثبت-فروشگاه-در-ترب';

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
                'fa' => 'ثبت فروشگاه در ترب؛ شرایط، مراحل و آماده کردن سایت',
                'en' => 'Listing Your Store on Torob: Requirements, Steps and Getting Your Site Ready',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'list-your-store-on-torob',
            ],
            'excerpt' => [
                'fa' => 'خریدارهای زیادی قبل از خرید، قیمت رو توی ترب مقایسه می‌کنن. این راهنما می‌گه ترب چطور کار می‌کنه، برای ثبت فروشگاه در ترب معمولاً چه چیزهایی لازمه، سایتت رو چطور آماده کنی که محصولاتش درست دیده بشن، و آیا بدون سایت هم می‌شه توی ترب بود یا نه.',
                'en' => 'Many Iranian shoppers compare prices on Torob before they buy. This guide explains how Torob works, what listing a store usually requires, how to get your website ready so its products show up properly, and whether you can be on Torob without a website.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            // Used once a featured image is uploaded from the admin panel.
            'featured_image_alt' => [
                'fa' => 'ثبت فروشگاه اینترنتی در ترب',
                'en' => 'Listing an online store on Torob',
            ],

            'meta_title' => [
                'fa' => 'ثبت فروشگاه در ترب | شرایط، مراحل و آماده‌سازی سایت',
                'en' => 'Listing Your Store on Torob | Requirements, Steps & Site Prep',
            ],
            'meta_description' => [
                'fa' => 'ثبت فروشگاه و سایت در ترب: ترب چطور کار می‌کنه، شرایط معمول ثبت، مراحل کلی، آماده کردن صفحه‌های محصول، ترب‌پی، اشتباه‌های رایج و جواب این سؤال که آیا بدون سایت هم می‌شه.',
                'en' => 'How to list your store on Torob, Iran’s price-comparison search engine: how it works, usual requirements, the process, preparing product pages, TorobPay, common mistakes and whether you need a website.',
            ],
            'meta_keywords' => [
                'fa' => 'ثبت فروشگاه در ترب، ثبت سایت در ترب، شرایط ثبت سایت در ترب، نحوه ثبت فروشگاه در ترب، ثبت فروشگاه در ترب بدون سایت، ترب پی',
                'en' => 'Torob, list store on Torob, Torob seller, Iranian price comparison, TorobPay, selling online in Iran',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'ترب', 'en' => 'Torob'],
            ['fa' => 'فروش اینترنتی', 'en' => 'Online Selling'],
            ['fa' => 'طراحی سایت فروشگاهی', 'en' => 'E-commerce Design'],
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
<p><strong>خیلی از خریدارها قبل از اینکه چیزی بخرن، اسمش رو توی ترب جستجو می‌کنن تا ببینن کدوم فروشگاه ارزون‌تر یا مطمئن‌تر می‌فروشه. اگه فروشگاهت اونجا نباشه، این خریدارها که دقیقاً آماده‌ی خریدن، اصلاً تو رو نمی‌بینن.</strong></p>

<p>توی این راهنما می‌گیم ترب چطور کار می‌کنه، برای ثبت فروشگاه در ترب معمولاً چه چیزهایی لازمه، سایتت رو چطور آماده کنی که محصولاتش درست دیده بشن، و آیا بدون سایت هم می‌شه توی ترب بود.</p>

<blockquote>
<p>این راهنما در مهر ۱۴۰۵ نوشته شده. شرایط و مراحل ترب ممکنه تغییر کنه؛ برای جزئیات به‌روز، همیشه راهنمای رسمی خود ترب برای فروشگاه‌ها رو ببین.</p>
</blockquote>

<h2>ترب چطور کار می‌کنه؟</h2>
<p>ترب یک موتور جستجو و مقایسه‌ی قیمته. خریدار اسم محصول رو جستجو می‌کنه و ترب قیمت اون محصول رو در فروشگاه‌های مختلف کنار هم نشون می‌ده. وقتی خریدار روی یک فروشگاه کلیک می‌کنه، <strong>به صفحه‌ی همون محصول در سایت فروشنده</strong> می‌ره و خرید رو اونجا انجام می‌ده.</p>
<p>یعنی ترب جای فروشگاهت نیست؛ مشتری رو به فروشگاهت می‌فرسته. برای همین، کیفیت سایت خودت تعیین می‌کنه اون کلیک به خرید تبدیل بشه یا نه.</p>

<h2>چرا فروشگاهت باید توی ترب باشه؟</h2>
<ul>
<li><strong>خریدار آماده:</strong> کسی که توی ترب قیمت مقایسه می‌کنه، معمولاً تصمیم خریدش رو گرفته و فقط دنبال فروشنده‌ست.</li>
<li><strong>دیده شدن کنار فروشگاه‌های بزرگ:</strong> یه فروشگاه کوچیک با قیمت و خدمات خوب، کنار اسم‌های بزرگ دیده می‌شه.</li>
<li><strong>مشتری مستقیم به سایت خودت میاد:</strong> نه به غرفه‌ای در یک بازارچه.</li>
</ul>

<h2>شرایط معمول برای ثبت فروشگاه در ترب</h2>
<p>شرایط دقیق رو خود ترب تعیین می‌کنه، ولی معمولاً این‌ها رو از فروشگاه‌ها انتظار داره:</p>
<ul>
<li><strong>یک سایت فروشگاهی فعال</strong> که خریدار بتونه توش سفارش بده.</li>
<li><strong>برای هر محصول یک صفحه‌ی جدا</strong> با اسم دقیق، قیمت و وضعیت موجودی مشخص.</li>
<li><strong>نماد اعتماد الکترونیکی (اینماد)</strong>؛ اگه هنوز نداری، مقاله‌ی <a href="/fa/articles/اینماد-چیست">اینماد چیست و چطور بگیریم؟</a> رو ببین.</li>
<li><strong>اطلاعات تماس و قوانین خرید</strong> روی سایت.</li>
<li><strong>قیمت‌ها و موجودی به‌روز</strong>، که با چیزی که خریدار توی سایت می‌بینه یکی باشه.</li>
</ul>

<h2>مراحل کلی ثبت</h2>
<ol>
<li><strong>ثبت‌نام</strong> در بخش فروشگاه‌های ترب و وارد کردن اطلاعات فروشگاه و آدرس سایت.</li>
<li><strong>بررسی</strong> سایت و اطلاعات توسط ترب.</li>
<li><strong>معرفی محصولات به ترب:</strong> ترب اطلاعات محصولات (اسم، قیمت، موجودی، عکس) رو از سایتت می‌خونه؛ اینکه این کار از روی صفحه‌های محصول انجام بشه یا از راهی که خود ترب مشخص می‌کنه، به شرایط به‌روز ترب بستگی داره.</li>
<li><strong>نمایش</strong> محصولات در نتایج ترب و به‌روز ماندنشون با تغییر قیمت و موجودی در سایت.</li>
</ol>

<h2>سایتت رو برای ترب آماده کن</h2>
<p>بیشترین تفاوت بین فروشگاهی که از ترب فروش می‌گیره و فروشگاهی که فقط دیده می‌شه، همین‌جاست:</p>
<ul>
<li><strong>آدرس ثابت برای هر محصول:</strong> اگه آدرس صفحه‌ی محصول عوض بشه، لینک ترب خراب می‌شه.</li>
<li><strong>اسم دقیق محصول:</strong> برند و مدل رو کامل بنویس؛ ترب با همین اسم محصولت رو کنار فروشگاه‌های دیگه می‌ذاره.</li>
<li><strong>قیمت و موجودی دقیق و قابل‌خواندن:</strong> قیمت و وضعیت موجودی باید توی صفحه واضح باشه. اگه خریدار با یه قیمت از ترب بیاد و توی سایت قیمت دیگه‌ای ببینه، اعتمادش رو از دست می‌دی.</li>
<li><strong>داده‌ی ساخت‌یافته‌ی محصول (Schema):</strong> اطلاعاتی که به زبان قابل‌فهم برای ماشین‌ها، اسم و قیمت و موجودی رو توضیح می‌ده و خواندن صفحه رو برای موتورهای جستجو دقیق‌تر می‌کنه.</li>
<li><strong>عکس واقعی و باکیفیت.</strong></li>
<li><strong>سرعت روی موبایل:</strong> بیشتر کلیک‌های ترب از گوشی میاد؛ صفحه‌ی کند یعنی کلیکی که به خرید نمی‌رسه.</li>
<li><strong>خرید بی‌دردسر:</strong> سبد خرید ساده، پرداخت آنلاین و حتی امکان خرید بدون ثبت‌نام.</li>
</ul>

<h2>ترب‌پی؛ خرید اقساطی</h2>
<p>ترب سرویس خرید اقساطی <strong>ترب‌پی</strong> رو هم داره که فروشگاه‌ها می‌تونن به‌عنوان یک روش پرداخت به سایتشون اضافه کنن. برای محصولات گرون‌تر، امکان پرداخت قسطی می‌تونه تصمیم خرید رو راحت‌تر کنه.</p>
<p>ما ترب‌پی رو در <a href="/fa/projects/فروشگاه-ساعت-مهدیار">فروشگاه ساعت مهدیار</a> پیاده کردیم: کنار درگاه معمول، اگه مبلغ سفارش برای خرید اقساطی واجد شرایط باشه، گزینه‌ی ترب‌پی به خریدار نشون داده می‌شه. شرایط پذیرش فروشگاه در ترب‌پی رو هم از خود ترب بپرس.</p>

<h2>اشتباه‌های رایج</h2>
<ul>
<li>قیمت قدیمی، یا تخفیفی که توی سایت تموم شده ولی هنوز نمایش داده می‌شه</li>
<li>محصولی که تموم شده ولی «موجود» نشون داده می‌شه</li>
<li>اسم‌های مبهم مثل «ساعت مردانه‌ی شیک» به‌جای برند و مدل</li>
<li>سایت کند یا خرابی سبد خرید روی موبایل</li>
<li>نبودن اینماد، اطلاعات تماس یا قوانین خرید</li>
</ul>

<h2>پرسش‌های رایج</h2>

<h3>بدون سایت هم می‌شه فروشگاه رو در ترب ثبت کرد؟</h3>
<p>ترب خریدار رو به صفحه‌ی محصول در سایت فروشنده می‌فرسته؛ پس در حالت معمول برای ثبت فروشگاه به سایت نیاز داری. ممکنه محصولات بعضی بازارچه‌ها از طریق خود بازارچه در ترب دیده بشن، ولی در اون صورت خریدار به غرفه‌ی بازارچه می‌ره، نه به سایت تو. اگه از اینستاگرام می‌فروشی، مقاله‌ی <a href="/fa/articles/طراحی-سایت-برای-پیج-اینستاگرام">طراحی سایت برای پیج اینستاگرام</a> رو ببین.</p>

<h3>ثبت فروشگاه در ترب هزینه داره؟</h3>
<p>شرایط هزینه و امکانات تبلیغاتی رو ترب تعیین می‌کنه و ممکنه تغییر کنه؛ پیش از ثبت، از راهنمای رسمی ترب مطمئن شو.</p>

<h3>چقدر طول می‌کشه تا محصولاتم توی ترب بیاد؟</h3>
<p>بستگی به بررسی ترب و آماده بودن سایتت داره. هر چی صفحه‌های محصول کامل‌تر و دقیق‌تر باشن، کار سریع‌تر و بی‌دردسرتر پیش می‌ره.</p>

<h3>سایتم برای ترب آماده‌ست؟</h3>
<p>فهرست بخش «سایتت رو برای ترب آماده کن» رو چک کن. اگه هنوز سایت فروشگاهی نداری یا سایتت این‌ها رو نداره، با <a href="/fa/pricing?tab=shop">محاسبه‌گر قیمت</a> امکانات لازم رو ببین.</p>

<h2>جمع‌بندی</h2>
<p>ترب خریدارهایی رو به سایتت می‌فرسته که آماده‌ی خریدن. برای اینکه از این خریدارها سهم داشته باشی، به یک سایت فروشگاهی کامل با صفحه‌های محصول دقیق، قیمت و موجودی به‌روز، اینماد و خرید سریع روی موبایل نیاز داری.</p>
<p>ما در بامبو وب، از تاکستان قزوین، فروشگاه اینترنتی اختصاصی می‌سازیم که از روز اول برای ترب، اینماد و درگاه پرداخت آماده‌ست. برای شروع، <a href="/fa/quote">درخواست مشاوره بده</a>.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>Many Iranian shoppers look an item up on Torob before they buy, to see which store sells it cheaper or more reliably. If your store isn’t there, those shoppers — people ready to buy — never see you.</strong></p>

<p>This guide explains how Torob works, what listing a store usually requires, how to get your website ready so its products show up properly, and whether you can be on Torob without a website.</p>

<blockquote>
<p>This guide was written in October 2026. Torob’s requirements and process may change; for current details, always check Torob’s own guide for stores.</p>
</blockquote>

<h2>How does Torob work?</h2>
<p>Torob is an Iranian search engine for comparing prices. A shopper searches for a product and Torob shows its price at different stores side by side. When they click a store, they go <strong>to that product’s page on the seller’s website</strong> and buy there.</p>
<p>So Torob doesn’t replace your store — it sends customers to it. That’s why the quality of your own website decides whether the click turns into a sale.</p>

<h2>Why should your store be on Torob?</h2>
<ul>
<li><strong>Ready-to-buy shoppers:</strong> someone comparing prices on Torob has usually already decided to buy and is only choosing a seller.</li>
<li><strong>Seen alongside big stores:</strong> a small store with good prices and service appears next to the big names.</li>
<li><strong>Customers come straight to your website:</strong> not to a shop on a marketplace.</li>
</ul>

<h2>Usual requirements for listing on Torob</h2>
<p>Torob sets the exact requirements, but it usually expects:</p>
<ul>
<li><strong>A live online store</strong> where customers can place orders.</li>
<li><strong>A separate page for every product</strong>, with an exact name, price and clear stock status.</li>
<li><strong>eNamad</strong>, Iran’s e-commerce trust seal — see <a href="/en/articles/what-is-enamad">what is eNamad?</a> if you don’t have it yet.</li>
<li><strong>Contact details and terms of purchase</strong> on the site.</li>
<li><strong>Up-to-date prices and stock</strong> that match what shoppers see on your site.</li>
</ul>

<h2>The process, in outline</h2>
<ol>
<li><strong>Register</strong> in Torob’s section for stores, entering your store’s details and website address.</li>
<li><strong>Review</strong> of your site and details by Torob.</li>
<li><strong>Getting your products to Torob:</strong> Torob reads your products’ details (name, price, stock, photos) from your website — whether from your product pages or through a method Torob specifies depends on its current rules.</li>
<li><strong>Listing</strong> — your products appear in Torob’s results and stay updated as prices and stock change on your site.</li>
</ol>

<h2>Get your website ready for Torob</h2>
<p>This is where most of the difference lies between a store that gets sales from Torob and one that merely appears there:</p>
<ul>
<li><strong>A permanent address for every product:</strong> if a product page’s URL changes, Torob’s link breaks.</li>
<li><strong>Exact product names:</strong> include the brand and model in full; Torob uses the name to match your product with other stores’.</li>
<li><strong>Accurate, readable price and stock:</strong> they should be clear on the page. If a shopper arrives from Torob expecting one price and sees another, you lose their trust.</li>
<li><strong>Product structured data (schema):</strong> machine-readable details of name, price and availability that help search engines read your pages accurately.</li>
<li><strong>Real, good-quality photos.</strong></li>
<li><strong>Speed on mobile:</strong> most clicks from Torob come from phones, and a slow page is a click that never becomes a sale.</li>
<li><strong>Effortless checkout:</strong> a simple cart, online payment, and ideally the option to buy without registering.</li>
</ul>

<h2>TorobPay: buying in instalments</h2>
<p>Torob also runs <strong>TorobPay</strong>, an instalment-payment service that stores can add to their websites as a payment method. For pricier products, the option to pay in instalments can make the decision easier.</p>
<p>We integrated TorobPay into the <a href="/en/projects/mahdiyar-watch-a-custom-e-commerce-platform">Mahdiyar Watch store</a>: alongside the usual gateway, the TorobPay option is shown when the order total qualifies for instalments. Ask Torob directly about the conditions for stores to join TorobPay.</p>

<h2>Common mistakes</h2>
<ul>
<li>Old prices, or a discount that has ended on the site but still shows</li>
<li>A product that has sold out but is still shown as in stock</li>
<li>Vague names like “stylish men’s watch” instead of brand and model</li>
<li>A slow site, or a cart that breaks on mobile</li>
<li>No eNamad, contact details or terms of purchase</li>
</ul>

<h2>Frequently asked questions</h2>

<h3>Can I list my store on Torob without a website?</h3>
<p>Torob sends shoppers to the product page on the seller’s website, so normally you need a website to list your store. Products from some marketplaces may appear on Torob through the marketplace itself, but then shoppers go to your marketplace shop, not to your own site. If you sell through Instagram, see <a href="/en/articles/website-for-your-instagram-shop">a website for your Instagram shop</a>.</p>

<h3>Does listing on Torob cost anything?</h3>
<p>Torob sets its own fees and advertising options, and they may change; check Torob’s official guide before you register.</p>

<h3>How long until my products appear?</h3>
<p>It depends on Torob’s review and how ready your site is. The more complete and accurate your product pages, the faster and smoother it goes.</p>

<h3>Is my site ready for Torob?</h3>
<p>Go through the “Get your website ready” list above. If you don’t have an online store yet, or yours is missing these, see the features in our <a href="/en/pricing?tab=shop">price calculator</a>.</p>

<h2>Summary</h2>
<p>Torob sends your website shoppers who are ready to buy. To win your share of them, you need a complete online store: accurate product pages, up-to-date prices and stock, eNamad, and fast checkout on mobile.</p>
<p>At Bambo Web, based in Takestan, Qazvin, we build custom online stores that are ready for Torob, eNamad and online payments from day one. To get started, <a href="/en/quote">ask us for a consultation</a>.</p>
HTML;
    }
}
