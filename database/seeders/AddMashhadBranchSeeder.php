<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

/**
 * php artisan db:seed --class=AddMashhadBranchSeeder
 *
 * The Mashhad representative office: its label and address in Settings
 * (shown in the footer and on the contact page, where Takestan becomes
 * «دفتر مرکزی»), and a «طراحی سایت در مشهد» page for people searching for a
 * web designer in Mashhad. The phone number is left for the panel
 * (Settings → اطلاعات تماس → نمایندگی / شعبه‌ی دوم).
 *
 * Safe to run more than once: a setting that already has a value and a page
 * that already exists are left as they are.
 */
class AddMashhadBranchSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمایندگی مشهد: آدرس در فوتر و صفحه‌ی تماس + صفحه‌ی «طراحی سایت در مشهد»';

    public function run(): void
    {
        $this->setting('branch_label', ['fa' => 'نمایندگی مشهد', 'en' => 'Mashhad office']);
        $this->setting('branch_address', [
            'fa' => 'مشهد، میدان تقی‌آباد، مجتمع تجاری زیست خاور',
            'en' => 'Zist Khavar Shopping Center, Taghiabad Square, Mashhad',
        ]);

        SiteSettings::flush();

        $this->page();
    }

    protected function setting(string $key, array $value): void
    {
        $current = SiteSettings::all()[$key] ?? null;

        if (filled(is_array($current) ? array_filter($current) : $current)) {
            $this->command?->info("{$key}: already set, left alone.");

            return;
        }

        SiteSettings::set($key, $value, 'contact', true);
        $this->command?->info("{$key}: set.");
    }

    protected function page(): void
    {
        $slug = 'طراحی-سایت-در-مشهد';

        if (Page::query()->where('slug->fa', $slug)->exists()) {
            $this->command?->info('Mashhad page: already exists, left alone.');

            return;
        }

        Page::query()->create([
            'title' => ['fa' => 'طراحی سایت در مشهد'],
            'slug' => ['fa' => $slug],
            'excerpt' => ['fa' => 'سایت فروشگاهی، شرکتی و خدماتی، اختصاصی و از پایه؛ با نمایندگی حضوری در مشهد، میدان تقی‌آباد.'],
            'body' => ['fa' => $this->body()],
            'template' => 'default',
            'is_published' => true,
            'published_at' => now(),
            'sort_order' => 50,
            'meta_title' => ['fa' => 'طراحی سایت در مشهد | فروشگاهی، شرکتی و پزشکی | بامبو وب'],
            'meta_description' => ['fa' => 'طراحی سایت اختصاصی در مشهد: فروشگاه اینترنتی، سایت شرکتی و سایت پزشک با نوبت‌دهی آنلاین. مشاوره‌ی حضوری در نمایندگی مشهد، میدان تقی‌آباد، مجتمع زیست خاور.'],
            'is_indexable' => true,
        ]);

        $this->command?->info('Mashhad page created: /fa/' . $slug);
    }

    protected function body(): string
    {
        $quote = route('quote', ['locale' => 'fa']);
        $pricing = route('pricing', ['locale' => 'fa']);
        $projects = route('projects.index', ['locale' => 'fa']);
        $contact = route('contact', ['locale' => 'fa']);
        $matabyar = route('matabyar', ['locale' => 'fa']);

        return <<<HTML
<p>اگر در مشهد کسب‌وکار داری و دنبال سایتی هستی که واقعاً مشتری بیاورد، نه فقط یک ویترین زیبا، جای درستی آمده‌ای. بامبو وب سایت را <strong>اختصاصی و از پایه</strong> می‌سازد، متناسب با همان روشی که تو کار می‌کنی و می‌فروشی. برای این‌که بتوانی حضوری هم درباره‌ی پروژه صحبت کنی، در مشهد نمایندگی داریم: <strong>میدان تقی‌آباد، مجتمع تجاری زیست خاور</strong>.</p>

<h2>چه سایت‌هایی برای مشهدی‌ها می‌سازیم</h2>
<ul>
<li><strong>فروشگاه اینترنتی</strong>: برای وقتی که فروشت از دایرکت اینستاگرام بزرگ‌تر شده؛ با درگاه پرداخت، کد تخفیف، مدیریت موجودی و امکان اتصال به باسلام و ترب.</li>
<li><strong>سایت شرکتی و خدماتی</strong>: معرفی حرفه‌ای کسب‌وکار، خدمات، نمونه‌کارها و فرم درخواست؛ با پنلی که خودت محتوا را عوض کنی.</li>
<li><strong>سایت پزشک و مطب</strong>: سایت اختصاصی با نوبت‌دهی و پرداخت آنلاین، ورود پیامکی بیمار و پنل منشی. <a href="{$matabyar}">با مطب یار آشنا شو</a>.</li>
<li><strong>سامانه‌های اختصاصی</strong>: CRM، پنل مدیریت و نرم‌افزار تحت وب برای کارهایی که با اکسل و کاغذ دیگر جمع نمی‌شوند.</li>
</ul>

<h2>چرا بامبو وب</h2>
<ul>
<li><strong>بدون قالب آماده</strong>: سایت برای کسب‌وکار تو ساخته می‌شود، نه این‌که کسب‌وکارت در یک قالب عمومی جا داده شود.</li>
<li><strong>سریع و سئوپسند</strong>: سرعت بالا روی موبایل و ساختار درست برای دیده‌شدن در گوگل، از روز اول.</li>
<li><strong>مدیریت بدون برنامه‌نویس</strong>: متن، عکس، محصول و مقاله را خودت از پنل عوض می‌کنی.</li>
<li><strong>پشتیبانی بعد از تحویل</strong>: بعد از راه‌اندازی هم کنارت هستیم؛ برای نگهداری، به‌روزرسانی و توسعه‌ی بعدی.</li>
</ul>
<p>نمونه‌ی کارهایمان، از جمله سایت یک مطب تخصصی در مشهد، را در <a href="{$projects}">صفحه‌ی نمونه‌کارها</a> ببین.</p>

<h2>چطور شروع کنیم</h2>
<ol>
<li><strong>گفتگو</strong>: تلفنی، یا حضوری در نمایندگی مشهد (با هماهنگی قبلی)، درباره‌ی هدف و نیاز پروژه صحبت می‌کنیم.</li>
<li><strong>پیشنهاد و قیمت</strong>: بر اساس امکاناتی که لازم داری، قیمت و زمان‌بندی را مشخص می‌کنیم. برآورد اولیه را خودت هم می‌توانی با <a href="{$pricing}">ماشین‌حساب قیمت</a> بگیری.</li>
<li><strong>طراحی و توسعه</strong>: در طول کار پیشرفت پروژه را می‌بینی.</li>
<li><strong>تحویل و آموزش</strong>: سایت را تحویل می‌گیری و کار با پنل را یاد می‌گیری.</li>
</ol>

<h2>نمایندگی مشهد</h2>
<p>مشهد، میدان تقی‌آباد، مجتمع تجاری زیست خاور. برای دیدار حضوری، اول از <a href="{$contact}">صفحه‌ی تماس</a> هماهنگ کن.</p>
<p><a href="{$quote}"><strong>همین حالا درخواست پروژه‌ات را ثبت کن</strong></a>؛ معمولاً کمتر از ۲۴ ساعت تماس می‌گیریم.</p>
HTML;
    }
}
