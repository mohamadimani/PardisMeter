<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddGoogleMapsArticleSeeder
 *
 * «ثبت مغازه در گوگل مپ با گوشی» — a how-to for shop owners, aimed at a
 * search phrase people really use ("ثبت مغازه در گوگل مپ", "… با گوشی",
 * "… رایگان"). Its readers own businesses, which is who the site sells to.
 *
 * Kept deliberately cautious: app menu labels change between versions, and
 * Business Profile verification may not be available to businesses in Iran,
 * so the article leads with "Add a missing place", which works for anyone,
 * and covers Neshan and Balad, the map apps many Iranians actually use.
 *
 * Safe to run more than once: matched by its Persian slug and updated in
 * place; the category and tags are reused if they exist.
 */
class AddGoogleMapsArticleSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'مقاله: ثبت مغازه در گوگل مپ با گوشی';

    protected const SLUG = 'ثبت-مغازه-در-گوگل-مپ-با-گوشی';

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
                'fa' => 'ثبت مغازه در گوگل مپ با گوشی؛ آموزش رایگان و قدم‌به‌قدم',
                'en' => 'How to Add Your Shop to Google Maps from Your Phone (Free, Step by Step)',
            ],
            'slug' => [
                'fa' => self::SLUG,
                'en' => 'add-your-shop-to-google-maps',
            ],
            'excerpt' => [
                'fa' => 'وقتی کسی توی شهرت دنبال کاری مثل کار تو می‌گرده، اول نقشه رو نگاه می‌کنه. این آموزش قدم‌به‌قدم نشون می‌ده چطور مغازه‌ت رو با گوشی و رایگان توی گوگل مپ ثبت کنی، چه چیزهایی باعث تأیید و دیده شدن بیشترش می‌شه، و چرا نباید نشان و بلد رو فراموش کنی.',
                'en' => 'When people nearby look for a business like yours, they check the map first. This step-by-step guide shows how to add your shop to Google Maps from your phone for free, what gets a listing approved and seen, and why local map apps matter too.',
            ],

            'body' => [
                'fa' => $this->bodyFa(),
                'en' => $this->bodyEn(),
            ],

            // Used once a featured image is uploaded from the admin panel.
            'featured_image_alt' => [
                'fa' => 'ثبت مغازه در گوگل مپ با گوشی',
                'en' => 'Adding a shop to Google Maps on a phone',
            ],

            'meta_title' => [
                'fa' => 'ثبت مغازه در گوگل مپ با گوشی (رایگان) | آموزش قدم‌به‌قدم',
                'en' => 'Add Your Shop to Google Maps from Your Phone | Free Guide',
            ],
            'meta_description' => [
                'fa' => 'آموزش رایگان ثبت مغازه و کسب‌وکار در گوگل مپ با گوشی: دو روش ثبت، اطلاعات لازم، نکته‌های تأیید و دیده شدن، دلایل رد شدن، و ثبت در نشان و بلد.',
                'en' => 'A free guide to adding your shop to Google Maps from your phone: the two ways to do it, what to prepare, tips for approval and visibility, common rejection reasons, and local map apps.',
            ],
            'meta_keywords' => [
                'fa' => 'ثبت مغازه در گوگل مپ، ثبت در گوگل مپ با گوشی، ثبت مکان در گوگل مپ رایگان، ثبت لوکیشن در گوگل مپ، ثبت آدرس در گوگل مپ، ثبت در نشان، ثبت در بلد',
                'en' => 'add business to Google Maps, add shop to Google Maps, add a place on Google Maps, Google Business Profile, local SEO, Google Maps listing',
            ],

            'is_published' => true,
            'is_featured' => false,
            'is_indexable' => true,
        ]);

        // Keep the original date when the seeder is run again.
        $article->published_at ??= now();

        $article->save();

        $tags = collect([
            ['fa' => 'گوگل مپ', 'en' => 'Google Maps'],
            ['fa' => 'سئو محلی', 'en' => 'Local SEO'],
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
<p><strong>وقتی کسی توی شهرت دنبال «نزدیک‌ترین تعمیرگاه»، «شیرینی‌فروشی» یا هر کاری مثل کار تو می‌گرده، اول نقشه رو نگاه می‌کنه. اگه مغازه‌ت روی نقشه نباشه، برای اون مشتری اصلاً وجود نداره.</strong></p>

<p>خبر خوب اینه که ثبت مغازه در گوگل مپ رایگانه و با همون گوشی‌ای که دستته انجام می‌شه. توی این آموزش قدم‌به‌قدم می‌گیم چطور، چه چیزهایی باعث تأیید و دیده شدن بیشتر می‌شه، و چرا نباید نقشه‌های ایرانی رو فراموش کنی.</p>

<h2>قبل از شروع، این‌ها رو آماده کن</h2>
<ul>
<li><strong>اسم دقیق کسب‌وکار:</strong> همونی که روی تابلوی مغازه نوشته شده.</li>
<li><strong>آدرس کامل</strong> و اینکه دقیقاً کجای خیابون هستی.</li>
<li><strong>شماره‌ی تماس</strong> که جواب داده می‌شه.</li>
<li><strong>ساعت کاری</strong> برای همه‌ی روزهای هفته.</li>
<li><strong>چند عکس واقعی:</strong> نمای بیرون با تابلو، داخل مغازه و محصولات.</li>
<li><strong>آدرس سایت یا پیج</strong>، اگه داری.</li>
</ul>
<p>بهترین کار اینه که ثبت رو <strong>جلوی خود مغازه</strong> انجام بدی؛ این‌طوری موقعیت روی نقشه دقیق‌تر انتخاب می‌شه.</p>

<h2>دو راه برای ثبت در گوگل مپ</h2>
<ol>
<li><strong>افزودن مکان:</strong> هر کسی می‌تونه یه مکانی که روی نقشه نیست رو اضافه کنه. مغازه‌ت روی نقشه دیده می‌شه، ولی مدیریتش دست تو نیست.</li>
<li><strong>پروفایل کسب‌وکار گوگل (Google Business Profile):</strong> مالکیت مکان رو می‌گیری و خودت اطلاعات، عکس‌ها و جواب نظرها رو مدیریت می‌کنی. این روش به تأیید مالکیت نیاز داره.</li>
</ol>
<p>برای کسب‌وکارهای داخل ایران، تأیید مالکیت پروفایل کسب‌وکار ممکنه به‌خاطر محدودیت‌ها در دسترس نباشه. اگه این‌طور بود نگران نباش: با روش اول هم مغازه‌ت روی نقشه پیدا می‌شه.</p>

<h2>روش اول: افزودن مکان با گوشی، قدم‌به‌قدم</h2>
<ol>
<li>برنامه‌ی <strong>Google Maps</strong> رو باز کن و مطمئن شو به‌روزه.</li>
<li>از نوار پایین وارد بخش <strong>«مشارکت» (Contribute)</strong> شو.</li>
<li>گزینه‌ی <strong>«افزودن مکان» (Add place)</strong> رو بزن.</li>
<li>اسم کسب‌وکار، <strong>دسته‌بندی</strong> (مثلاً «شیرینی‌فروشی» یا «تعمیرگاه موبایل») و آدرس رو وارد کن.</li>
<li>نشانگر رو روی نقشه <strong>دقیقاً روی ورودی مغازه</strong> بذار، نه وسط خیابون.</li>
<li>شماره‌ی تماس، ساعت کاری و آدرس سایت رو اضافه کن.</li>
<li>عکس‌ها رو بارگذاری کن و ثبت رو بزن.</li>
</ol>
<p>بعد از ثبت، گوگل اطلاعات رو بررسی می‌کنه. این بررسی ممکنه از چند روز تا چند هفته طول بکشه. اسم و جای گزینه‌ها بسته به نسخه‌ی برنامه و زبان گوشی ممکنه کمی فرق کنه؛ اگه گزینه‌ای رو پیدا نکردی، توی منوی پروفایل یا با نگه داشتن انگشت روی نقشه دنبالش بگرد.</p>

<h2>روش دوم: پروفایل کسب‌وکار گوگل</h2>
<ol>
<li>توی Google Maps روی <strong>عکس پروفایلت</strong> بزن و گزینه‌ی مربوط به کسب‌وکار (مثل «افزودن کسب‌وکار») رو انتخاب کن. از مرورگر هم می‌شه از business.google.com شروع کرد.</li>
<li>اطلاعات کسب‌وکار رو مثل روش اول وارد کن.</li>
<li><strong>تأیید مالکیت:</strong> گوگل یکی از روش‌های تأیید (مثل تماس، پیامک، ایمیل یا ضبط ویدیو از مغازه) رو پیشنهاد می‌ده. اینکه کدوم روش در دسترس باشه رو خود گوگل تعیین می‌کنه.</li>
</ol>
<p>بعد از تأیید، می‌تونی پست بذاری، عکس‌ها رو مدیریت کنی و به نظر مشتری‌ها جواب بدی.</p>

<h2>نکته‌هایی که باعث تأیید و دیده شدن بیشتر می‌شه</h2>
<ul>
<li><strong>اسم رو دقیقاً مثل تابلو بنویس.</strong> اضافه کردن کلمه‌های تبلیغاتی مثل «بهترین شیرینی‌فروشی تاکستان» خلاف قوانین گوگله و ممکنه باعث رد شدن بشه.</li>
<li><strong>دسته‌بندی درست</strong> رو انتخاب کن؛ گوگل بر اساس همین تصمیم می‌گیره تو رو برای چه جستجوهایی نشون بده.</li>
<li><strong>ساعت کاری رو به‌روز نگه دار</strong>، مخصوصاً تعطیلات. هیچ چیز بدتر از مشتری‌ای نیست که پشت در بسته بمونه.</li>
<li><strong>عکس واقعی</strong> بذار و هر چند وقت یک‌بار عکس تازه اضافه کن.</li>
<li><strong>از مشتری‌های راضی بخواه نظر بنویسن</strong> و به نظرها، چه خوب چه بد، با احترام جواب بده. نظر خریدنی یا ساختگی نذار؛ هم خلاف قوانینه و هم مشتری‌ها معمولاً متوجه می‌شن.</li>
<li><strong>اطلاعات همه‌جا یکی باشه:</strong> اسم، آدرس و تلفن روی گوگل، نشان، بلد، سایت و پیج اینستاگرام باید عین هم باشن.</li>
</ul>

<h2>چرا ثبت مکان رد می‌شه؟</h2>
<ul>
<li>اسم با کلمه‌های اضافه و تبلیغاتی</li>
<li>موقعیت اشتباه روی نقشه</li>
<li>تکراری بودن؛ یعنی مغازه قبلاً ثبت شده (اول جستجو کن، شاید فقط لازمه اطلاعاتش رو اصلاح کنی)</li>
<li>آدرسی که مشتری واقعاً نمی‌تونه بهش مراجعه کنه</li>
</ul>

<h2>نشان و بلد رو فراموش نکن</h2>
<p>خیلی از مردم توی ایران، از جمله قزوین و تاکستان، برای مسیریابی از <strong>نشان</strong> و <strong>بلد</strong> استفاده می‌کنن. هر دو برنامه امکان ثبت مکان دارن و ثبت در اون‌ها هم رایگانه. برای دیده شدن توی شهر خودت، ثبت در این دو تا به اندازه‌ی گوگل مپ مهمه. فقط حواست باشه اطلاعات توی هر سه جا یکی باشه.</p>

<h2>نقشه پیدات می‌کنه، سایت می‌فروشه</h2>
<p>ثبت در نقشه باعث می‌شه مشتری تو رو پیدا کنه و تا در مغازه بیاد. ولی خیلی از مشتری‌ها قبل از اومدن، دنبال قیمت، محصولات و نمونه‌کارهات هم می‌گردن. لینک سایت توی پروفایل نقشه کمک می‌کنه همون‌جا تصمیمشون رو بگیرن، و اگه اهل فروش آنلاین باشی، حتی بدون اومدن به مغازه خرید کنن.</p>
<p>اگه هنوز سایت نداری، مقاله‌ی <a href="/fa/articles/طراحی-سایت-برای-پیج-اینستاگرام">طراحی سایت برای پیج اینستاگرام</a> رو ببین. اگه توی تاکستان هستی، <a href="/fa/articles/طراحی-سایت-در-تاکستان">طراحی سایت در تاکستان</a> رو هم بخون.</p>

<h2>پرسش‌های رایج</h2>

<h3>ثبت در گوگل مپ هزینه داره؟</h3>
<p>نه. هم افزودن مکان و هم ساخت پروفایل کسب‌وکار در گوگل رایگانه.</p>

<h3>چقدر طول می‌کشه تا مغازه‌م روی نقشه بیاد؟</h3>
<p>بستگی به بررسی گوگل داره؛ معمولاً از چند روز تا چند هفته.</p>

<h3>کسب‌وکار من مغازه نداره و آنلاین یا در منزل کار می‌کنم. می‌تونم ثبت کنم؟</h3>
<p>«افزودن مکان» برای جاهاییه که مشتری بتونه بهش مراجعه کنه؛ آدرس ساختگی یا آدرس منزلی که مشتری نمی‌پذیره ثبت نکن. پروفایل کسب‌وکار گوگل برای کسب‌وکارهایی که خودشون پیش مشتری می‌رن، امکان پنهان کردن آدرس و تعیین محدوده‌ی خدمات رو داره.</p>

<h3>مغازه‌م قبلاً ثبت شده ولی اطلاعاتش اشتباهه. چی‌کار کنم؟</h3>
<p>صفحه‌ی مکان رو توی نقشه باز کن و گزینه‌ی <strong>«پیشنهاد ویرایش»</strong> رو بزن. اطلاعات درست رو وارد کن تا گوگل بررسیش کنه.</p>

<h2>جمع‌بندی</h2>
<p>ثبت مغازه در گوگل مپ رایگان، ساده و با گوشی انجام می‌شه، و یکی از مؤثرترین کارهاییه که برای دیده شدن توی شهر خودت می‌تونی بکنی. اطلاعات دقیق، عکس واقعی و نظر مشتری‌ها کمک می‌کنه بیشتر دیده بشی. نشان و بلد رو هم فراموش نکن.</p>
<p>ما در بامبو وب، از تاکستان قزوین، برای کسب‌وکارها سایت و فروشگاه اینترنتی اختصاصی می‌سازیم. اگه می‌خوای مشتری‌هایی که روی نقشه پیدات می‌کنن به خریدار تبدیل بشن، <a href="/fa/quote">درخواست مشاوره بده</a>.</p>
HTML;
    }

    protected function bodyEn(): string
    {
        return <<<'HTML'
<p><strong>When someone nearby looks for "the nearest repair shop", "a bakery" or any business like yours, the first thing they check is the map. If your shop isn't on it, as far as that customer is concerned, it doesn't exist.</strong></p>

<p>The good news is that adding your shop to Google Maps is free and can be done from the phone in your hand. This step-by-step guide covers how, what helps a listing get approved and seen, and why local map apps matter too.</p>

<h2>Before you start, have these ready</h2>
<ul>
<li><strong>Your exact business name:</strong> the one on your shop sign.</li>
<li><strong>Your full address</strong>, and exactly where on the street you are.</li>
<li><strong>A phone number</strong> that gets answered.</li>
<li><strong>Opening hours</strong> for every day of the week.</li>
<li><strong>A few real photos:</strong> the outside with your sign, the inside and your products.</li>
<li><strong>Your website or social page</strong>, if you have one.</li>
</ul>
<p>It's best to do this <strong>standing in front of your shop</strong>, so the pin lands in exactly the right place.</p>

<h2>Two ways to get on Google Maps</h2>
<ol>
<li><strong>Add a missing place:</strong> anyone can add a place that isn't on the map yet. Your shop becomes visible, but you don't manage the listing.</li>
<li><strong>Google Business Profile:</strong> you claim the place and manage its details, photos and replies to reviews yourself. This requires verifying that you own the business.</li>
</ol>
<p>In some countries — Iran among them — ownership verification may not be available. If that applies to you, don't worry: the first method still puts your shop on the map.</p>

<h2>Method 1: add a place from your phone, step by step</h2>
<ol>
<li>Open the <strong>Google Maps</strong> app and make sure it's up to date.</li>
<li>Go to the <strong>Contribute</strong> tab in the bottom bar.</li>
<li>Tap <strong>Add place</strong>.</li>
<li>Enter the business name, its <strong>category</strong> (for example "Bakery" or "Mobile phone repair shop") and the address.</li>
<li>Drag the pin to <strong>exactly your shop's entrance</strong>, not the middle of the street.</li>
<li>Add your phone number, opening hours and website.</li>
<li>Upload your photos and submit.</li>
</ol>
<p>Google then reviews the details, which can take anywhere from a few days to a few weeks. Menu names and positions vary a little between app versions and languages; if you can't find an option, look in your profile menu or long-press on the map.</p>

<h2>Method 2: Google Business Profile</h2>
<ol>
<li>In Google Maps, tap your <strong>profile picture</strong> and choose the business option (such as "Add your business"). You can also start from business.google.com in a browser.</li>
<li>Enter your business details as in method 1.</li>
<li><strong>Verify ownership:</strong> Google offers one of several verification methods (such as a phone call, text, email or a short video of your shop). Which ones you get is up to Google.</li>
</ol>
<p>Once verified, you can post updates, manage photos and reply to reviews.</p>

<h2>Tips for approval and visibility</h2>
<ul>
<li><strong>Write the name exactly as it is on your sign.</strong> Adding promotional words like "Best Bakery in Town" breaks Google's rules and can get the listing rejected.</li>
<li><strong>Pick the right category</strong>; Google uses it to decide which searches to show you for.</li>
<li><strong>Keep your hours up to date</strong>, especially on holidays. Nothing is worse than a customer at a locked door.</li>
<li><strong>Use real photos</strong>, and add fresh ones from time to time.</li>
<li><strong>Ask happy customers to leave a review</strong>, and reply politely to every review, good or bad. Never buy or fake reviews: it's against the rules, and customers usually notice.</li>
<li><strong>Keep your details identical everywhere:</strong> name, address and phone should match on Google, other map apps, your website and your social pages.</li>
</ul>

<h2>Why do listings get rejected?</h2>
<ul>
<li>Extra or promotional words in the name</li>
<li>The pin in the wrong place</li>
<li>A duplicate — the shop is already listed (search first; you may only need to correct its details)</li>
<li>An address customers can't actually visit</li>
</ul>

<h2>Don't forget local map apps</h2>
<p>Google isn't the only map people use. In Iran, for example, most people navigate with <strong>Neshan</strong> and <strong>Balad</strong>, and both let you add a place for free. Wherever you are, find out which map apps your local customers rely on and list your shop there too — with the same details everywhere.</p>

<h2>The map finds you; your website sells</h2>
<p>Being on the map helps customers find you and walk through your door. But many of them look up your prices, products or past work before they come. A website link on your map listing lets them decide right there — and if you sell online, buy without visiting at all.</p>
<p>If you don't have a website yet, read <a href="/en/articles/website-for-your-instagram-shop">a website for your Instagram shop</a>, or, if you're in Takestan, <a href="/en/articles/web-design-in-takestan">web design in Takestan</a>.</p>

<h2>Frequently asked questions</h2>

<h3>Does it cost anything?</h3>
<p>No. Adding a place and creating a Google Business Profile are both free.</p>

<h3>How long until my shop shows up?</h3>
<p>It depends on Google's review — usually a few days to a few weeks.</p>

<h3>I don't have a shop; I work online or from home. Can I still be listed?</h3>
<p>"Add a place" is for locations customers can visit, so don't list a made-up address or a home address you don't receive customers at. Google Business Profile lets businesses that travel to their customers hide their address and set a service area instead.</p>

<h3>My shop is already listed, but the details are wrong. What should I do?</h3>
<p>Open the place on the map and tap <strong>Suggest an edit</strong>. Enter the correct details for Google to review.</p>

<h2>Summary</h2>
<p>Adding your shop to Google Maps is free, simple and done from your phone — and it's one of the most effective things you can do to be found locally. Accurate details, real photos and customer reviews help you show up more. And don't forget the map apps your local customers actually use.</p>
<p>At Bambo Web, based in Takestan, Qazvin, we build custom websites and online stores. If you'd like the customers who find you on the map to become buyers, <a href="/en/quote">ask us for a consultation</a>.</p>
HTML;
    }
}
