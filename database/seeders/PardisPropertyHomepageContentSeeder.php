<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Prepare visible homepage content for Pardis Meter.
 *
 * Run only when the owner wants the sample content:
 * php artisan db:seed --class=PardisPropertyHomepageContentSeeder
 *
 * Safe to re-run: articles are matched by their Persian slug and testimonials
 * by their explicit demo name. Existing article images and dates are preserved.
 *
 * IMPORTANT: testimonials are visibly labelled demo content, not endorsements
 * from real customers. Replace or delete them before presenting the website
 * as having genuine customer reviews.
 */
class PardisPropertyHomepageContentSeeder extends Seeder
{
    public const LABEL = 'محتوای نمایشی صفحه اصلی: سه مقاله و سه نظر نمونه';

    public function run(): void
    {
        $category = Category::query()
            ->type('article')
            ->where('slug->fa', 'rahnamaye-sarmayegozari-melki')
            ->first();

        if (! $category) {
            $category = Category::create([
                'type' => 'article',
                'name' => [
                    'fa' => 'راهنمای سرمایه‌گذاری ملکی',
                    'en' => 'Property Investment Guides',
                ],
                'slug' => [
                    'fa' => 'rahnamaye-sarmayegozari-melki',
                    'en' => 'property-investment-guides',
                ],
                'description' => [
                    'fa' => 'مقاله‌های آموزشی برای شناخت بهتر پروژه‌های ملکی و بررسی آگاهانه پیش از ثبت درخواست.',
                    'en' => 'Educational articles to help readers understand property projects and review them carefully before making an enquiry.',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ]);
        }

        $authorId = User::query()->where('is_admin', true)->oldest('id')->value('id');

        foreach ($this->articles() as $index => $item) {
            $article = Article::query()
                ->where('slug->fa', $item['slug']['fa'])
                ->first() ?? new Article();

            $article->fill([
                'category_id' => $category->id,
                'user_id' => $article->user_id ?: $authorId,
                'title' => $item['title'],
                'slug' => $item['slug'],
                'excerpt' => $item['excerpt'],
                'body' => $item['body'],
                'featured_image_alt' => $item['featured_image_alt'],
                'meta_title' => $item['meta_title'],
                'meta_description' => $item['meta_description'],
                'meta_keywords' => $item['meta_keywords'],
                'is_published' => true,
                'is_featured' => false,
                'is_indexable' => true,
            ]);

            // Set a date only on first creation; re-running the seeder must not
            // change an editor's publication date or overwrite their image.
            $article->published_at ??= now()->subDays(3 - $index);
            $article->save();

            $this->command?->info('مقاله آماده شد: ' . $item['title']['fa']);
        }

        foreach ($this->demoTestimonials() as $item) {
            $testimonial = Testimonial::query()
                ->where('name', $item['name'])
                ->first() ?? new Testimonial();

            $testimonial->fill([
                'name' => $item['name'],
                'role' => [
                    'fa' => 'نمونهٔ نمایشی — مشتری واقعی نیست',
                    'en' => 'Demo sample — not a real customer',
                ],
                'quote' => $item['quote'],
                'rating' => 5, // Visual sample only; the copy explicitly labels it as demo.
                'is_active' => true,
                'sort_order' => $item['sort_order'],
            ]);

            $testimonial->save();
        }

        $this->command?->info('۳ مقاله و ۳ نظر نمایشی ذخیره شدند.');
        $this->command?->warn('نظرها محتوای آزمایشی‌اند و نباید به‌عنوان تجربهٔ مشتری واقعی معرفی شوند.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function articles(): array
    {
        return [
            [
                'title' => [
                    'fa' => 'سرمایه‌گذاری متری ملک چیست؟ راهنمای شروع و نکاتی که باید بدانید',
                    'en' => 'What Is Meter-Based Property Investment? A Practical Starter Guide',
                ],
                'slug' => [
                    'fa' => 'sarmayegozari-metri-melk-chist',
                    'en' => 'what-is-meter-based-property-investment',
                ],
                'excerpt' => [
                    'fa' => 'خرید یا سرمایه‌گذاری بر مبنای متراژ چه مفهومی دارد؟ با تفاوت سهم مشاع، واحد مشخص، شیوه ارزش‌گذاری، هزینه‌ها و مهم‌ترین پرسش‌هایی آشنا شوید که پیش از هر تصمیم باید پاسخ روشن آن‌ها را بگیرید.',
                    'en' => 'Learn what a property investment based on area can mean, how it differs from owning a defined unit, and which questions about valuation, fees and legal rights deserve clear answers before you proceed.',
                ],
                'body' => [
                    'fa' => $this->articleOneFa(),
                    'en' => $this->articleOneEn(),
                ],
                'featured_image_alt' => [
                    'fa' => 'نمایی از ساختمان مسکونی مدرن برای مقاله آموزش سرمایه‌گذاری متری ملک',
                    'en' => 'Modern residential building illustrating a guide to meter-based property investment',
                ],
                'meta_title' => [
                    'fa' => 'سرمایه‌گذاری متری ملک چیست؟ | راهنمای شروع',
                    'en' => 'What Is Meter-Based Property Investment? | Starter Guide',
                ],
                'meta_description' => [
                    'fa' => 'با مفهوم سرمایه‌گذاری متری ملک، تفاوت سهم مشاع و واحد مشخص، روش ارزش‌گذاری، هزینه‌ها و نکات حقوقی مهم پیش از ثبت درخواست آشنا شوید.',
                    'en' => 'Understand area-based property investment, fractional interests, defined units, valuation, fees and key legal questions before making an enquiry.',
                ],
                'meta_keywords' => [
                    'fa' => 'سرمایه‌گذاری متری ملک، خرید متری ملک، سهم مشاع، سرمایه‌گذاری املاک، بررسی پروژه ملکی',
                    'en' => 'meter-based property investment, fractional property, real estate investment, property due diligence',
                ],
            ],
            [
                'title' => [
                    'fa' => 'چک‌لیست بررسی پروژه ساختمانی؛ قبل از ثبت درخواست این موارد را ببینید',
                    'en' => 'Property Project Due Diligence: A Checklist Before You Enquire',
                ],
                'slug' => [
                    'fa' => 'checklist-barrasi-proje-sakhtemani',
                    'en' => 'property-project-due-diligence-checklist',
                ],
                'excerpt' => [
                    'fa' => 'ظاهر جذاب و موقعیت خوب برای انتخاب پروژه کافی نیست. این چک‌لیست کمک می‌کند مدارک مالکیت، مجوزها، قرارداد، سازنده، زمان‌بندی، هزینه‌های جانبی و شرایط خروج را منظم و مستند بررسی کنید.',
                    'en' => 'A good location and attractive render are not enough. Use this checklist to review title, permits, contracts, developer history, schedule, extra costs and exit terms in an orderly way.',
                ],
                'body' => [
                    'fa' => $this->articleTwoFa(),
                    'en' => $this->articleTwoEn(),
                ],
                'featured_image_alt' => [
                    'fa' => 'نقشه و مدارک یک پروژه ساختمانی روی میز برای بررسی پیش از سرمایه‌گذاری',
                    'en' => 'Building plans and documents being reviewed before a property investment',
                ],
                'meta_title' => [
                    'fa' => 'چک‌لیست بررسی پروژه ساختمانی پیش از سرمایه‌گذاری',
                    'en' => 'Property Project Due Diligence Checklist',
                ],
                'meta_description' => [
                    'fa' => 'پیش از انتخاب پروژه ملکی، مالکیت، مجوزها، قرارداد، سابقه سازنده، زمان‌بندی، هزینه‌های جانبی و شرایط انتقال یا خروج را بررسی کنید.',
                    'en' => 'Review ownership, permits, contracts, developer history, construction schedule, extra costs and transfer or exit terms before choosing a property project.',
                ],
                'meta_keywords' => [
                    'fa' => 'بررسی پروژه ساختمانی، مدارک پروژه ملکی، مجوز ساخت، قرارداد مشارکت در ساخت، اعتبار سازنده',
                    'en' => 'property project checklist, building permits, property contract, developer due diligence',
                ],
            ],
            [
                'title' => [
                    'fa' => '۸ سؤال مهم درباره قیمت، متراژ و قرارداد پیش از سرمایه‌گذاری ملکی',
                    'en' => '8 Questions About Price, Area and Contracts Before Property Investment',
                ],
                'slug' => [
                    'fa' => 'soalat-ghabl-az-sarmayegozari-melki',
                    'en' => 'questions-before-property-investment',
                ],
                'excerpt' => [
                    'fa' => 'پیش از پرداخت یا امضای هر توافق، دقیقاً بدانید چه حقی دریافت می‌کنید، قیمت چگونه محاسبه می‌شود، چه هزینه‌هایی جداست و انتقال سهم یا انصراف چه شرایطی دارد. این ۸ سؤال را همراه قرارداد بررسی کنید.',
                    'en' => 'Before signing or paying, understand exactly what right you receive, how the price is calculated, which fees are separate and what happens if you transfer your interest or withdraw. Take these eight questions to the contract.',
                ],
                'body' => [
                    'fa' => $this->articleThreeFa(),
                    'en' => $this->articleThreeEn(),
                ],
                'featured_image_alt' => [
                    'fa' => 'ماشین‌حساب، نقشه معماری و اسناد مالی برای بررسی هزینه و متراژ ملک',
                    'en' => 'Calculator, architectural plan and financial documents for reviewing property costs and area',
                ],
                'meta_title' => [
                    'fa' => '۸ سؤال مهم درباره قیمت و قرارداد سرمایه‌گذاری ملکی',
                    'en' => '8 Questions About Property Investment Price and Contracts',
                ],
                'meta_description' => [
                    'fa' => 'با ۸ سؤال ضروری درباره ماهیت سهم، متراژ، مبنای قیمت‌گذاری، هزینه‌های جانبی، زمان تحویل، انتقال و انصراف آشنا شوید.',
                    'en' => 'Ask eight essential questions about the interest you receive, area, valuation, additional fees, delivery, transfer and withdrawal.',
                ],
                'meta_keywords' => [
                    'fa' => 'قیمت ملک، متراژ ملک، قرارداد سرمایه‌گذاری ملکی، هزینه جانبی ملک، انتقال سهم ملکی',
                    'en' => 'property price, property area, real estate investment contract, property fees, transfer property interest',
                ],
            ],
        ];
    }

    private function demoTestimonials(): array
    {
        return [
            [
                'name' => 'نظر نمونه ۱ (نمایشی)',
                'sort_order' => 1,
                'quote' => [
                    'fa' => 'این یک متن نمونه برای پیش‌نمایش بخش نظرات پردیس متر است، نه تجربهٔ یک مشتری واقعی. پس از دریافت بازخورد واقعی و کسب اجازه از صاحب نظر، متن و نام این بخش را جایگزین کنید.',
                    'en' => 'This is placeholder copy for previewing the Pardis Meter testimonials section, not a real customer experience. Replace it with an authentic review only after receiving the reviewer’s permission.',
                ],
            ],
            [
                'name' => 'نظر نمونه ۲ (نمایشی)',
                'sort_order' => 2,
                'quote' => [
                    'fa' => 'متن نمایشی دوم برای نشان دادن حالت اسلایدر و طول متفاوت دیدگاه‌هاست. این نوشته تأیید مشتری، نتیجهٔ سرمایه‌گذاری یا تضمین بازدهی محسوب نمی‌شود.',
                    'en' => 'A second demo text to show the slider layout and a different review length. It is not a customer endorsement, an investment result or a promise of return.',
                ],
            ],
            [
                'name' => 'نظر نمونه ۳ (نمایشی)',
                'sort_order' => 3,
                'quote' => [
                    'fa' => 'این جایگاه برای نمایش نمونهٔ دیدگاه در طراحی سایت ایجاد شده است. لطفاً پیش از انتشار عمومی به‌عنوان نظر مشتری، آن را با بازخورد مستند و مورد تأیید مشتری جایگزین کنید.',
                    'en' => 'This placeholder demonstrates the testimonial design. Before presenting it as customer feedback, replace it with a documented review approved by the actual customer.',
                ],
            ],
        ];
    }

    private function articleOneFa(): string
    {
        return <<<'HTML'
<p><strong>وقتی از «سرمایه‌گذاری متری ملک» صحبت می‌کنیم، معمولاً منظور این است که مشارکت مالی فرد بر اساس مقدار مشخصی از مساحت یا سهمی متناسب با آن محاسبه می‌شود؛ اما این عبارت به‌تنهایی نوع مالکیت یا حق حقوقی خریدار را مشخص نمی‌کند.</strong> مهم‌ترین نکته این است که بدانید در قرارداد دقیقاً چه چیزی دریافت می‌کنید: سهم مشاع از ملک، حق نسبت به یک واحد مشخص، طلب قراردادی از مجری پروژه یا شکل دیگری از مشارکت.</p>

<h2>سرمایه‌گذاری متری چه معنایی دارد؟</h2>
<p>در یک مثال فرضی، ممکن است ارزش مشارکت بر مبنای هر مترمربع اعلام شود و متقاضی بتواند برای مقدار مشخصی از متراژ درخواست ثبت کند. این روش می‌تواند مقایسه مبلغ‌های مختلف را ساده‌تر کند؛ بااین‌حال، «متر» در محاسبه مالی الزاماً به معنی مالکیت مستقل و قابل ثبت همان مقدار مساحت نیست.</p>
<p>برای نمونه، اگر در معرفی پروژه قیمت هر مترمربع درج شده باشد، باید روشن شود این عدد به چه چیزی مربوط است: سهمی از عرصه و اعیان، زیربنای مفید، متراژ ناخالص، یک حق قراردادی یا صرفاً مبنای محاسبه آورده. تعریف هرکدام می‌تواند آثار متفاوتی داشته باشد.</p>

<h2>تفاوت سهم مشاع با واحد مشخص</h2>
<ul>
<li><strong>سهم مشاع:</strong> فرد در کل ملک، به نسبت سهم خود، شریک است؛ نه اینکه الزاماً بخش فیزیکی جداگانه‌ای از ساختمان به او اختصاص یافته باشد.</li>
<li><strong>واحد مشخص:</strong> موضوع توافق یک واحد معین با مشخصات، طبقه، مساحت و حدود معلوم است. باید دید تخصیص آن در چه مرحله‌ای و با چه سندی قطعی می‌شود.</li>
<li><strong>حق قراردادی:</strong> ممکن است قرارداد فقط تعهداتی میان سرمایه‌گذار و مجری ایجاد کند. چنین حقی را نباید بدون بررسی، معادل سند مالکیت دانست.</li>
</ul>
<p>عنوان تبلیغاتی یا عبارت «خرید متری» جای متن قرارداد و استعلام ثبتی را نمی‌گیرد. ماهیت حق باید صریح، قابل فهم و قابل پیگیری باشد.</p>

<h2>قیمت هر متر چگونه محاسبه می‌شود؟</h2>
<p>از ارائه‌دهنده پروژه بخواهید مبنای قیمت را به‌صورت مکتوب توضیح دهد. آیا قیمت بر اساس ارزش زمین، هزینه ساخت، امکانات، موقعیت، زمان برآورد یا ترکیبی از این عوامل تعیین شده است؟ آیا قیمت در طول اجرای پروژه ثابت می‌ماند یا امکان بازنگری دارد؟ هزینه‌های نقل‌وانتقال، مالیات، انشعابات، مشاعات و خدمات در عدد اعلامی لحاظ شده‌اند یا جداگانه دریافت می‌شوند؟</p>

<h2>پیش از تصمیم چه مدارکی را بخواهیم؟</h2>
<ol>
<li>مدرک مالکیت یا اختیار قانونی شخص یا شرکتی که قرارداد را امضا می‌کند.</li>
<li>مجوزهای مرتبط با زمین و ساخت، متناسب با مرحله پروژه.</li>
<li>مشخصات دقیق موضوع قرارداد و تعریف متراژ مبنای محاسبه.</li>
<li>برنامه پرداخت، هزینه‌های جانبی و ضابطه تغییر مبلغ.</li>
<li>زمان‌بندی اجرا، تعهدات طرفین و پیامد تأخیر.</li>
<li>شرایط انتقال سهم، فسخ، انصراف یا تسویه.</li>
</ol>

<h2>آیا سرمایه‌گذاری متری بدون ریسک است؟</h2>
<p>خیر. مانند سایر تصمیم‌های مرتبط با ملک و ساخت‌وساز، احتمال تأخیر، افزایش هزینه، اختلاف قراردادی، تغییر شرایط بازار و دشواری نقدشوندگی وجود دارد. ارزش ملک یا امکان فروش در آینده تضمین‌شده نیست و هیچ برآوردی را نباید وعده سود قطعی تلقی کرد.</p>
<p>قبل از واریز وجه، اسناد و قرارداد را مستقل بررسی کنید و در صورت ابهام از وکیل یا کارشناس رسمی مرتبط کمک بگیرید. اطلاعات معرفی‌شده در وب‌سایت، جای بررسی مدارک اصلی و مشاوره تخصصی را نمی‌گیرد.</p>

<h2>جمع‌بندی</h2>
<p>سرمایه‌گذاری متری می‌تواند شیوه‌ای برای محاسبه و مقایسه مشارکت در پروژه‌های ملکی باشد؛ اما معیار تصمیم، عنوان آن نیست. ابتدا ماهیت حق، سند، قرارداد، شیوه قیمت‌گذاری و شرایط خروج را روشن کنید. هرجا پاسخ مکتوب و قابل راستی‌آزمایی وجود ندارد، پیش از تعهد مالی مکث کنید.</p>
HTML;
    }

    private function articleOneEn(): string
    {
        return <<<'HTML'
<p><strong>Meter-based property investment usually means that a financial contribution is calculated by reference to a stated area or a proportional interest. The phrase alone, however, does not define the legal right a participant receives.</strong> The agreement might concern an undivided ownership share, a defined unit, a contractual claim against a project operator or another form of participation. These are not interchangeable.</p>
<h2>What does “per square metre” mean?</h2>
<p>In a hypothetical example, a project may publish a price per square metre and allow an enquiry for a chosen amount of area. This can make different contribution sizes easier to compare. It does not automatically mean that the same area is separately owned or registered in the participant’s name.</p>
<p>Ask whether the stated area refers to land, gross construction area, usable floor area, a proportional share or only a pricing formula. The contract should define the measurement and the rights attached to it.</p>
<h2>Shared interest, defined unit or contract right?</h2>
<ul>
<li><strong>Undivided interest:</strong> a proportional interest in the property as a whole; it does not necessarily give exclusive use of a physical part of the building.</li>
<li><strong>Defined unit:</strong> a particular unit with identified floor, area and specifications. Ask when and how its allocation becomes binding.</li>
<li><strong>Contractual right:</strong> a set of obligations between the parties. Do not treat it as registered ownership unless the relevant records confirm that status.</li>
</ul>
<h2>Questions about valuation and fees</h2>
<p>Ask how the price is calculated and whether it can change during construction. Clarify whether taxes, utilities, shared facilities, transfer costs and service charges are included or billed separately. Request the payment schedule and a written explanation of any adjustment mechanism.</p>
<h2>Documents to review</h2>
<ol>
<li>Evidence of title or legal authority to enter into the agreement.</li>
<li>Relevant land-use and construction permits for the project’s current stage.</li>
<li>A precise definition of the contractual subject and area calculation.</li>
<li>Payment terms, additional fees and price-adjustment rules.</li>
<li>Construction schedule, each party’s obligations and delay provisions.</li>
<li>Transfer, cancellation, withdrawal and settlement conditions.</li>
</ol>
<h2>Is it risk-free?</h2>
<p>No. Property and construction-related commitments can involve delays, cost increases, contractual disputes, market changes and limited liquidity. Future value and resale opportunities are not guaranteed. Treat projections as estimates, not promises of profit.</p>
<p>Before paying, have the original documents and agreement independently reviewed. A website summary is useful for orientation, but it does not replace title checks, legal review or professional advice.</p>
<h2>In summary</h2>
<p>Area-based pricing can be one way to describe or calculate participation in a property project. The decisive questions are what legal right is being offered, how the price is determined, what documents support it and how the participant can transfer or exit. Pause whenever an important answer cannot be verified in writing.</p>
HTML;
    }

    private function articleTwoFa(): string
    {
        return <<<'HTML'
<p><strong>انتخاب پروژه ساختمانی فقط با دیدن رندر زیبا، موقعیت روی نقشه یا قیمت اعلام‌شده کامل نمی‌شود.</strong> برای مقایسه آگاهانه باید مدارک، توان اجرایی، قرارداد و هزینه‌های احتمالی را کنار هم قرار دهید. این چک‌لیست برای مرتب کردن سؤال‌هاست؛ وضعیت هر پروژه باید با اسناد همان پروژه بررسی شود.</p>

<h2>۱. مالکیت زمین و اختیار امضاکننده</h2>
<p>نام مالک یا مالکان، مشخصات ثبتی زمین و نسبت آن با شرکت سازنده یا مجری را بررسی کنید. اگر قرارداد را نماینده یا شرکت دیگری امضا می‌کند، مدرک اختیار قانونی او را بخواهید. صرف درج نام یک مجموعه در بروشور، اثبات‌کننده مالکیت یا اختیار فروش نیست.</p>

<h2>۲. کاربری زمین و مجوزها</h2>
<p>کاربری مصوب، پروانه ساخت و مشخصات مجاز پروژه را با اطلاعات معرفی‌شده تطبیق دهید. تعداد طبقات، سطح اشغال، کاربری واحدها و تغییرات احتمالی باید با مدارک رسمی سازگار باشند. اگر پروژه هنوز مجوز نهایی ندارد، دقیقاً بپرسید در چه مرحله‌ای است و ادامه کار به چه تأییدهایی وابسته است.</p>

<h2>۳. قرارداد و موضوع تعهد</h2>
<p>قرارداد باید روشن کند طرفین چه کسانی هستند، آورده هر طرف چیست، در مقابل پرداخت چه حق یا تعهدی ایجاد می‌شود و موضوع توافق چگونه اندازه‌گیری یا تخصیص داده می‌شود. اصطلاحات مبهمی مثل «سهم»، «متر» یا «واحد» باید تعریف قراردادی دقیق داشته باشند.</p>

<h2>۴. سابقه و توان اجرایی سازنده</h2>
<p>پروژه‌های قبلی سازنده را فقط از روی تصاویر تبلیغاتی قضاوت نکنید. تا جای ممکن، پروژه تکمیل‌شده را از نزدیک ببینید، درباره زمان واقعی تحویل و کیفیت اجرا سؤال کنید و از کارفرمایان یا مراجع مستقل اطلاعات بگیرید. ظرفیت مالی، تیم اجرایی و پیمانکاران اصلی نیز اهمیت دارند.</p>

<h2>۵. زمان‌بندی و پیشرفت واقعی</h2>
<p>برنامه زمان‌بندی باید نقاط قابل سنجش داشته باشد: شروع عملیات، پایان اسکلت، تأسیسات، نازک‌کاری، اخذ پایان‌کار و تحویل. از مجری بخواهید آخرین گزارش پیشرفت را همراه تاریخ و مستندات ارائه کند. عکس بدون تاریخ یا درصد پیشرفت بدون روش اندازه‌گیری، برای ارزیابی کافی نیست.</p>

<h2>۶. هزینه‌های کامل، نه فقط مبلغ اولیه</h2>
<p>هزینه‌های نقل‌وانتقال، مالیات، انشعابات، پارکینگ و انباری، مشاعات، نگهداری و خدمات را مشخص کنید. همچنین بپرسید افزایش هزینه ساخت یا تغییر نقشه بر عهده چه کسی است و آیا امکان مطالبه وجه اضافه وجود دارد.</p>

<h2>۷. تأخیر، اختلاف و شرایط خروج</h2>
<p>اگر پروژه دیرتر از موعد آماده شود چه اتفاقی می‌افتد؟ جریمه یا وجه التزام چگونه محاسبه می‌شود؟ در صورت اختلاف، مرجع حل اختلاف کجاست؟ آیا امکان انتقال حق به شخص دیگر وجود دارد و چه مراحلی لازم است؟ اگر فرد بخواهد انصراف دهد، فرایند و زمان تسویه چیست؟</p>

<h2>۸. مسیر پرداخت و رسیدها</h2>
<p>پرداخت باید مطابق قرارداد و به حسابی انجام شود که ذی‌نفع آن روشن است. شماره حساب، نام صاحب حساب، شناسه پرداخت، زمان‌بندی اقساط و رسید رسمی را کنترل کنید. از پرداخت به حساب اشخاص نامرتبط یا بر اساس پیام شفاهی خودداری کنید.</p>

<h2>جدول خلاصه برای مقایسه</h2>
<table>
<thead><tr><th>موضوع</th><th>مدرک یا پاسخ موردنیاز</th><th>وضعیت بررسی</th></tr></thead>
<tbody>
<tr><td>مالکیت و اختیار</td><td>سند و مدرک نمایندگی</td><td>تکمیل / نیازمند بررسی</td></tr>
<tr><td>مجوزها</td><td>پروانه و کاربری</td><td>تکمیل / نیازمند بررسی</td></tr>
<tr><td>قرارداد</td><td>تعریف حق، تعهد و متراژ</td><td>تکمیل / نیازمند بررسی</td></tr>
<tr><td>سازنده</td><td>سوابق قابل استعلام</td><td>تکمیل / نیازمند بررسی</td></tr>
<tr><td>هزینه و زمان</td><td>برآورد مکتوب و برنامه اجرا</td><td>تکمیل / نیازمند بررسی</td></tr>
<tr><td>انتقال و خروج</td><td>شرایط دقیق در قرارداد</td><td>تکمیل / نیازمند بررسی</td></tr>
</tbody>
</table>

<h2>چه زمانی باید دست نگه دارید؟</h2>
<ul>
<li>مدارک مالکیت یا اختیار امضاکننده ارائه نمی‌شود.</li>
<li>برای تصمیم سریع یا پرداخت فوری فشار وارد می‌شود.</li>
<li>هزینه نهایی، موضوع قرارداد یا شیوه تخصیص سهم مبهم است.</li>
<li>وعده سود قطعی یا بازگشت بدون ریسک داده می‌شود.</li>
<li>اطلاعات شفاهی با مدارک رسمی یا متن قرارداد همخوانی ندارد.</li>
</ul>

<p>در چنین شرایطی تا زمان دریافت پاسخ روشن و بررسی مستقل، تعهد مالی ندهید. برای بررسی حقوقی قرارداد یا اسناد ثبتی از وکیل و متخصص واجد صلاحیت کمک بگیرید.</p>

<h2>جمع‌بندی</h2>
<p>یک پروژه مناسب فقط پروژه‌ای نیست که تصویر جذابی دارد؛ باید مدارک، مجوزها، سازنده، زمان‌بندی، هزینه‌ها و شرایط قرارداد آن قابل بررسی باشد. این فهرست را برای هر پروژه جداگانه تکمیل کنید تا مقایسه شما بر اساس اطلاعات قابل اتکا باشد، نه صرفاً تبلیغات.</p>
HTML;
    }

    private function articleTwoEn(): string
    {
        return <<<'HTML'
<p><strong>A polished rendering, a convenient location or an attractive quoted price is not enough to assess a construction project.</strong> A careful review brings together documents, delivery capability, contractual terms and possible additional costs. This checklist helps organise questions; each project still needs to be assessed against its own records.</p>
<h2>1. Land title and authority to sign</h2>
<p>Check the registered owner, the land details and the relationship between the owner, developer and project operator. If another company or representative signs the agreement, request evidence of their legal authority. A name in a brochure does not prove title or authority to sell.</p>
<h2>2. Land use and permits</h2>
<p>Compare the approved use, building permit and authorised project specifications with the published description. Floors, permitted use and later changes should be consistent with official records. If final permission has not yet been issued, ask which stage remains and what approvals are outstanding.</p>
<h2>3. Contract and the right being offered</h2>
<p>The agreement should identify the parties, each contribution, the right or obligation created by payment and the way the subject is measured or allocated. Terms such as “share”, “metre” or “unit” need precise contractual definitions.</p>
<h2>4. Developer track record</h2>
<p>Do not rely only on promotional images. Where possible, visit completed projects, ask about actual delivery dates and construction quality, and seek independent references. Financial capacity, the delivery team and key contractors also matter.</p>
<h2>5. Schedule and verified progress</h2>
<p>Look for measurable milestones: groundwork, structure, utilities, finishing, completion approval and handover. Ask for the latest progress report with a date and supporting records. An undated photo or an unexplained percentage is not enough to assess progress.</p>
<h2>6. Total costs</h2>
<p>Clarify transfer charges, taxes, utilities, parking, storage, shared facilities, maintenance and services. Ask who bears construction cost increases or plan changes and whether additional contributions can be required.</p>
<h2>7. Delay, disputes and exit</h2>
<p>What happens if delivery is late? How are penalties calculated? Where are disputes handled? Can the interest be transferred, and what steps are required? If a participant withdraws, what is the settlement process and timeline?</p>
<h2>8. Payment route and receipts</h2>
<p>Payments should follow the agreement and go to an account whose beneficiary is clear. Verify the account name, payment reference, instalment schedule and official receipts. Avoid payments to unrelated individuals or based only on verbal instructions.</p>
<h2>When should you pause?</h2>
<ul>
<li>Title or signing authority cannot be documented.</li>
<li>You are pressured to pay immediately.</li>
<li>The final cost, contractual subject or allocation method is unclear.</li>
<li>A guaranteed return or risk-free outcome is promised.</li>
<li>Verbal claims conflict with official documents or the contract.</li>
</ul>
<p>Do not make a financial commitment until the questions are answered and independently checked. Use a qualified lawyer or relevant professional for legal and registry matters.</p>
<h2>Summary</h2>
<p>A suitable project is not simply one with attractive images. Its title, permits, developer, schedule, costs and contract terms should be reviewable. Complete this checklist for each project separately so your comparison is based on verifiable information rather than promotion alone.</p>
HTML;
    }

    private function articleThreeFa(): string
    {
        return <<<'HTML'
<p><strong>در معرفی پروژه‌های ملکی معمولاً چند عدد به چشم می‌آید: قیمت هر متر، متراژ، مبلغ اولیه و زمان تحویل. اما همین عددها بدون تعریف دقیق می‌توانند برداشت اشتباه ایجاد کنند.</strong> پیش از امضای قرارداد یا پرداخت، این هشت سؤال را مکتوب بپرسید و پاسخ‌ها را با متن توافق تطبیق دهید.</p>

<h2>۱. دقیقاً چه حقی دریافت می‌کنم؟</h2>
<p>آیا موضوع توافق مالکیت رسمی، سهم مشاع، حق نسبت به واحد معین یا تعهد قراردادی است؟ نام حقوقی این حق، نحوه ایجاد و مدرک اثبات آن چیست؟ این سؤال از همه مهم‌تر است؛ چون «خرید متری» به‌تنهایی نوع حق را مشخص نمی‌کند.</p>

<h2>۲. متراژ بر چه اساسی محاسبه می‌شود؟</h2>
<p>متراژ مفید، ناخالص، عرصه، زیربنا یا سهمی از کل پروژه؟ آیا مشاعات، دیوارها، پارکینگ و انباری در عدد لحاظ می‌شوند؟ روش اندازه‌گیری و مرجع تأیید آن باید روشن باشد.</p>

<h2>۳. قیمت اعلام‌شده شامل چه مواردی است؟</h2>
<p>بپرسید آیا عدد اعلامی فقط آورده اصلی است یا هزینه‌های دیگری مانند مالیات، نقل‌وانتقال، انشعابات، مشاعات، خدمات و هزینه‌های اداری هم در آن دیده شده‌اند. فهرست هزینه‌های احتمالی را کتبی دریافت کنید.</p>

<h2>۴. قیمت ثابت است یا تغییر می‌کند؟</h2>
<p>اگر هزینه مصالح یا اجرا افزایش یابد، چه کسی آن را پرداخت می‌کند؟ آیا قیمت هر متر در طول پروژه قابل بازنگری است؟ فرمول افزایش مبلغ، زمان اعمال آن و سقف احتمالی باید در قرارداد مشخص باشد؛ عبارت کلی «طبق هزینه روز» پاسخ کافی نیست.</p>

<h2>۵. پرداخت‌ها به چه حسابی و در چه زمان‌هایی انجام می‌شود؟</h2>
<p>نام صاحب حساب باید با طرف قرارداد یا ذی‌نفع قانونی قابل تطبیق باشد. زمان هر قسط، شرط پرداخت، شناسه و رسید رسمی را مشخص کنید. پرداخت نقدی یا واریز به حساب شخص نامرتبط، بدون مستندات روشن، ریسک اضافی ایجاد می‌کند.</p>

<h2>۶. زمان تحویل و معیار تکمیل چیست؟</h2>
<p>تاریخ تحویل را با نقاط میانی برنامه ساخت مقایسه کنید. «آماده شدن پروژه» باید تعریف داشته باشد: پایان عملیات ساختمانی، تکمیل تأسیسات، اخذ مجوزهای لازم، امکان بهره‌برداری و تحویل کلید ممکن است زمان‌های متفاوتی داشته باشند.</p>

<h2>۷. آیا می‌توانم سهم یا حق خود را منتقل کنم؟</h2>
<p>شرایط انتقال به شخص دیگر، نیاز به موافقت مجری یا سایر شرکا، هزینه انتقال و مدارک لازم را بپرسید. امکان انتقال در قرارداد به معنی وجود خریدار یا نقدشوندگی فوری نیست؛ برای فروش احتمالی نباید بدون مدرک برنامه‌ریزی قطعی کرد.</p>

<h2>۸. اگر بخواهم انصراف بدهم یا اختلافی پیش بیاید چه می‌شود؟</h2>
<p>شرایط فسخ، جریمه‌ها، زمان و روش تسویه، کسورات احتمالی و مرجع حل اختلاف را دقیق بخوانید. اگر پاسخ این بخش فقط وعده شفاهی است، آن را کافی ندانید.</p>

<h2>یک روش ساده برای ثبت پاسخ‌ها</h2>
<p>برای هر سؤال، سه ستون بسازید: «پاسخ ارائه‌دهنده»، «مدرک پشتیبان» و «وضعیت بررسی مستقل». تا وقتی مدرک را ندیده‌اید، پاسخ را تأییدشده علامت نزنید. نسخه قرارداد، پیوست‌ها، رسیدها و مکاتبات را با تاریخ نگه دارید.</p>

<h2>یادآوری مهم درباره بازدهی</h2>
<p>افزایش قیمت ملک، سود ساخت یا امکان فروش آینده قطعی نیست. هزینه‌ها، وضعیت بازار، زمان تکمیل، مقررات و شرایط قرارداد می‌توانند نتیجه را تغییر دهند. هرگونه برآورد باید مفروضات و محدودیت‌های خود را داشته باشد و نباید به‌عنوان تضمین سود معرفی شود.</p>

<p>این مقاله محتوای آموزشی عمومی است و توصیه حقوقی یا مالی برای یک پروژه مشخص نیست. پیش از امضا یا پرداخت، اسناد همان پروژه را با کمک متخصص مستقل بررسی کنید.</p>

<h2>جمع‌بندی</h2>
<p>قیمت و متراژ تنها بخشی از تصویر هستند. نوع حق، تعریف مساحت، هزینه کامل، شیوه پرداخت، زمان تحویل، انتقال و انصراف را هم‌زمان بررسی کنید. پاسخ روشن و مستند به این هشت سؤال، پایه تصمیم آگاهانه‌تری خواهد بود.</p>
HTML;
    }

    private function articleThreeEn(): string
    {
        return <<<'HTML'
<p><strong>Property project listings often highlight a few numbers: price per square metre, area, initial contribution and expected delivery. Without clear definitions, those numbers can be misleading.</strong> Before signing or paying, ask these eight questions in writing and compare the answers with the agreement.</p>
<h2>1. What exact right will I receive?</h2>
<p>Is it registered ownership, an undivided share, a right to a defined unit or a contractual claim? What is the legal name of the right, how is it created and what document proves it? “Buying by the metre” does not answer this question by itself.</p>
<h2>2. How is the area measured?</h2>
<p>Does it mean usable area, gross area, land area, total construction area or a proportional share? Are shared spaces, walls, parking and storage included? The measurement method and the party responsible for confirming it should be clear.</p>
<h2>3. What is included in the quoted price?</h2>
<p>Ask whether the amount covers only the main contribution or also taxes, transfer charges, utilities, shared facilities, services and administrative costs. Request a written list of possible additional fees.</p>
<h2>4. Can the price change?</h2>
<p>Who pays if materials or construction costs rise? Can the price per square metre be revised during the project? The formula, timing and any limit should be stated in the agreement. “At current cost” is not a sufficient explanation.</p>
<h2>5. Where and when are payments made?</h2>
<p>The account beneficiary should match the contractual party or a clearly identified legal recipient. Confirm instalment dates, payment conditions, references and official receipts. Unclear payments to unrelated individuals add avoidable risk.</p>
<h2>6. What counts as delivery?</h2>
<p>Compare the delivery date with intermediate construction milestones. “Project completion” needs a definition: building works, utilities, required approvals, readiness for use and key handover may occur at different times.</p>
<h2>7. Can I transfer my interest?</h2>
<p>Ask about consent requirements, transfer fees and documents. A contractual right to transfer does not guarantee that a buyer will be available or that the interest can be sold immediately.</p>
<h2>8. What if I withdraw or a dispute occurs?</h2>
<p>Read the cancellation terms, penalties, settlement method and timing, possible deductions and dispute-resolution forum. A verbal assurance is not a substitute for written terms.</p>
<h2>A simple way to record the answers</h2>
<p>Create three columns for each question: “provider’s answer”, “supporting document” and “independently checked”. Do not mark an answer as verified until you have reviewed the evidence. Keep dated copies of the agreement, appendices, receipts and correspondence.</p>
<h2>A note on returns</h2>
<p>Property appreciation, construction profit and future resale are not certain. Costs, market conditions, completion time, regulations and contract terms can all affect the outcome. Any projection should state its assumptions and limitations and must not be presented as a guarantee.</p>
<p>This is general educational content, not legal or financial advice for a specific project. Have the relevant project documents independently reviewed before signing or paying.</p>
<h2>Summary</h2>
<p>Price and area are only part of the picture. Review the legal right, area definition, total costs, payment route, delivery, transfer and withdrawal terms together. Documented answers to these eight questions support a more informed decision.</p>
HTML;
    }
}
