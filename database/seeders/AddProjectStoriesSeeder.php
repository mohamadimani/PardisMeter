<?php

namespace Database\Seeders;

use App\Models\Project;
use DOMDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * php artisan db:seed --class=AddProjectStoriesSeeder
 *
 * Rewrites the two online-shop projects (Mahdiyar Watch, Uniq Electronic) as a
 * challenge → solution → result story, in the customer's language rather than
 * the developer's, and removes the block of the Takestan project's Persian
 * description that had been pasted in three times.
 *
 * Only the description field is touched: titles, slugs, images, gallery,
 * links and ordering stay as they are in the panel. Projects are looked up by
 * slug and are never created; one that cannot be found is reported and
 * skipped. Every description is saved to storage/app/seeder-backups before it
 * is changed, so an edit can be undone by hand.
 *
 * Safe to run more than once: text that is already in place is left alone,
 * and the de-duplication only ever removes an exact, back-to-back repeat.
 */
class AddProjectStoriesSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'نمونه‌کارها: بازنویسی مهدیار و یونیک (چالش ← راه‌حل ← نتیجه) و رفع تکرار متن تاکستان';

    /** Old descriptions, written to a backup file at the end of the run. */
    protected array $backup = [];

    public function run(): void
    {
        $this->rewrite(
            'Mahdiyar Watch',
            fa: ['فروشگاه-ساعت-مهدیار', 'mahdiar-watch'],
            en: ['mahdiyar-watch-a-custom-e-commerce-platform'],
            description: ['fa' => $this->mahdiyarFa(), 'en' => $this->mahdiyarEn()],
        );

        $this->rewrite(
            'Uniq Electronic',
            fa: ['فروشگاه-یونیک-الکترونیک', 'uniq-electronic'],
            en: ['uniq-electronic'],
            description: ['fa' => $this->uniqFa(), 'en' => $this->uniqEn()],
        );

        $this->dedupe(
            'Takestan',
            fa: ['پایگاه-اطلاع-رسانی-امام-جمعه-شهر-تاکستان'],
            en: ['friday-imam-of-takestan-news-portal'],
        );

        $this->saveBackup();
    }

    /* --------------------------------------------------------------------- */

    protected function find(array $fa, array $en): ?Project
    {
        return Project::query()
            ->where(fn ($q) => $q->whereIn('slug->fa', $fa)->orWhereIn('slug->en', $en))
            ->first();
    }

    protected function rewrite(string $name, array $fa, array $en, array $description): void
    {
        $project = $this->find($fa, $en);

        if (! $project) {
            $this->command?->warn("{$name}: not found, skipped.");

            return;
        }

        $changed = [];

        foreach ($description as $locale => $html) {
            $current = $project->getTranslation('description', $locale, false);

            if ($current === $html) {
                continue;
            }

            $this->backup[$name][$locale] = $current;
            $project->setTranslation('description', $locale, $html);
            $changed[] = $locale;
        }

        if ($changed) {
            $project->save();
            $this->command?->info("{$name}: description rewritten (" . implode(', ', $changed) . ').');
        } else {
            $this->command?->info("{$name}: already up to date.");
        }
    }

    protected function dedupe(string $name, array $fa, array $en): void
    {
        $project = $this->find($fa, $en);

        if (! $project) {
            $this->command?->warn("{$name}: not found, skipped.");

            return;
        }

        $changed = [];

        foreach (array_keys($project->getTranslations('description')) as $locale) {
            $current = (string) $project->getTranslation('description', $locale, false);
            [$clean, $removed] = static::removeRepeatedRuns($current);

            if ($removed === 0) {
                continue;
            }

            $this->backup[$name][$locale] = $current;
            $project->setTranslation('description', $locale, $clean);
            $changed[] = "{$locale}: {$removed} repeated blocks removed";
        }

        if ($changed) {
            $project->save();
            $this->command?->info("{$name}: " . implode('; ', $changed) . '.');
        } else {
            $this->command?->info("{$name}: no repeated text found.");
        }
    }

    /**
     * Removes runs of top-level blocks that repeat back to back (A B C A B C →
     * A B C). Only runs of two or more identical blocks count, so a single
     * repeated element — two empty paragraphs, say — is never touched.
     *
     * Returns the cleaned HTML and how many blocks were removed. When nothing
     * repeats the original string is returned unchanged, byte for byte.
     *
     * @return array{0: string, 1: int}
     */
    public static function removeRepeatedRuns(string $html): array
    {
        if (trim($html) === '') {
            return [$html, 0];
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="dedupe-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('dedupe-root');
        if (! $root) {
            return [$html, 0];
        }

        $nodes = [];
        foreach ($root->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE && trim($child->textContent) === '') {
                continue;
            }
            $nodes[] = $child;
        }

        // Compared by tag and visible text, whitespace collapsed and a closing
        // punctuation mark ignored: pasted copies of the same block turned out
        // to differ only in the empty lines the editor left at their end and,
        // in one copy, a missing full stop. The first copy is the one kept.
        $key = fn ($node) => $node->nodeName . ':' . preg_replace(
            '/[\s.،,!؟?:؛;]+$/u',
            '',
            preg_replace('/\s+/u', ' ', trim($node->textContent)),
        );
        $keys = array_map($key, $nodes);
        $removed = 0;

        do {
            $found = false;
            $count = count($keys);

            for ($length = intdiv($count, 2); $length >= 2 && ! $found; $length--) {
                for ($i = 0; $i + 2 * $length <= $count; $i++) {
                    if (array_slice($keys, $i, $length) !== array_slice($keys, $i + $length, $length)) {
                        continue;
                    }

                    foreach (array_slice($nodes, $i + $length, $length) as $node) {
                        $root->removeChild($node);
                    }
                    array_splice($nodes, $i + $length, $length);
                    array_splice($keys, $i + $length, $length);
                    $removed += $length;
                    $found = true;
                    break;
                }
            }
        } while ($found);

        if ($removed === 0) {
            return [$html, 0];
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        // Collapse the blank lines left where the removed blocks used to be.
        return [trim(preg_replace("/\n{3,}/", "\n\n", $out)), $removed];
    }

    protected function saveBackup(): void
    {
        if (! $this->backup) {
            return;
        }

        $dir = storage_path('app/seeder-backups');
        File::ensureDirectoryExists($dir);

        $file = $dir . '/' . class_basename(static::class) . '-' . now()->format('Y-m-d-His') . '.json';
        File::put($file, json_encode($this->backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $this->command?->info('Previous descriptions saved to storage/app/seeder-backups/' . basename($file));
    }

    /* Texts ----------------------------------------------------------------- */

    protected function mahdiyarFa(): string
    {
        return <<<'HTML'
<p>گالری ساعت مهدیار یک فروشگاه اینترنتی تخصصی ساعت است که از پایه و اختصاصی برای همین کسب‌وکار ساخته شد؛ بدون قالب و افزونه‌ی آماده‌ی فروشگاهی.</p>

<h3>چالش</h3>
<p>ساعت کالای گران‌قیمتی است و خریدارش حساس: نمی‌خواهد برای یک خرید فرم ثبت‌نام طولانی پر کند، خیلی‌ها ترجیح می‌دهند قسطی بخرند، و مدل‌های پرطرفدار زود ناموجود می‌شوند. اگر فروشگاه در هر کدام از این لحظه‌ها کم بیاورد، مشتری همان‌جا می‌رود. از طرف دیگر، کدهای تخفیف باید دقیق کار کنند: نه بیشتر از سقفشان مصرف شوند و نه با یک سبد خرید رهاشده هدر بروند.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>خرید بدون ثبت‌نام</strong> — مشتری مستقیم خرید می‌کند و حسابش هنگام تسویه خودکار ساخته می‌شود.</li>
<li><strong>دو روش پرداخت</strong> — درگاه زرین‌پال و خرید اقساطی ترب‌پی. اگر پرداختی نیمه‌کاره بماند، مشتری بعداً روی همان سفارش برمی‌گردد و تسویه می‌کند.</li>
<li><strong>رزرو کالای ناموجود</strong> — به‌جای بن‌بستِ «ناموجود»، مشتری درخواست رزرو ثبت می‌کند و مدیر در پنل پیگیری‌اش می‌کند.</li>
<li><strong>سیستم کد تخفیف کامل</strong> — درصدی یا مبلغ ثابت، با سقف تخفیف، حداقل مبلغ خرید، محدودیت تعداد استفاده (کلی و برای هر نفر) و بازه‌ی اعتبار با تقویم شمسی. ظرفیت کد فقط با پرداخت موفق کم می‌شود.</li>
<li><strong>موجودی دقیق</strong> — انبار فقط پس از پرداخت موفق کم می‌شود؛ حتی اگر درگاه تأییدیه‌ی پرداخت را دو بار بفرستد، چیزی دو بار کسر نمی‌شود.</li>
<li><strong>پنل مدیریت فارسی</strong> — محصولات و گالری تصاویر، دسته‌بندی، برند، رنگ، سفارش‌ها، پرداخت‌ها، مشتریان، رزروها و کدهای تخفیف از یک‌جا؛ همراه با گزارش فروش روزانه، هفتگی و ماهانه، و انتخاب محصولات «پرفروش» و «پیشنهاد ویژه»ی صفحه‌ی اصلی.</li>
</ul>

<h3>نتیجه</h3>
<p>فروشگاهی که در لحظه‌های حساس خرید، مشتری را از دست نمی‌دهد: خریدار بدون ثبت‌نام و حتی قسطی خرید می‌کند، کالای ناموجود به‌جای یک خرید ازدست‌رفته به یک رزرو تبدیل می‌شود، و پرداخت نیمه‌کاره قابل ادامه است. مدیر فروشگاه هم کل کار را — از موجودی و تخفیف تا گزارش فروش — بدون نیاز به دانش فنی، از یک پنل اداره می‌کند.</p>

<p><small>فناوری: Laravel 12، Livewire 3 و MySQL؛ همراه با ۱۱۱ تست خودکار برای اطمینان از درستی سفارش، پرداخت و تخفیف.</small></p>
HTML;
    }

    protected function mahdiyarEn(): string
    {
        return <<<'HTML'
<p>Mahdiyar Watch is a specialist online watch store, built from the ground up for this one business — no off-the-shelf e-commerce template or plugins.</p>

<h3>The challenge</h3>
<p>Watches are expensive and their buyers are careful. They don't want a long sign-up form standing between them and a purchase, many prefer to pay in instalments, and the popular models sell out fast. Wherever a store falls short in one of those moments, the customer leaves. Discount codes had to be exact as well: never used beyond their limits, and never wasted on a cart that was abandoned.</p>

<h3>The solution</h3>
<ul>
<li><strong>Checkout without registering</strong> — customers simply buy; an account is created for them at checkout.</li>
<li><strong>Two ways to pay</strong> — the ZarinPal gateway and TorobPay instalments. If a payment is left unfinished, the customer can come back to the same order later and complete it.</li>
<li><strong>Reservations for sold-out items</strong> — instead of a dead end, customers request the item and the owner follows up from the panel.</li>
<li><strong>A complete discount system</strong> — percentage or fixed-amount codes with a maximum discount, a minimum order value, overall and per-customer usage limits, and a validity window set on the Persian calendar. A code's quota is only used up when a payment succeeds.</li>
<li><strong>Accurate stock</strong> — stock is only reduced after a successful payment, and nothing is deducted twice even if the gateway confirms the same payment twice.</li>
<li><strong>A Persian admin panel</strong> — products and image galleries, categories, brands, colours, orders, payments, customers, reservations and discount codes in one place, with daily, weekly and monthly sales reports, and control over which products appear as “Best Sellers” and “Special Offers” on the homepage.</li>
</ul>

<h3>The result</h3>
<p>A store that doesn't lose customers at the critical moments of a purchase: shoppers buy without registering and even in instalments, a sold-out item becomes a reservation instead of a lost sale, and an unfinished payment can be picked up again. The owner runs everything — stock, discounts and sales reports — from a single panel, with no technical knowledge needed.</p>

<p><small>Built with Laravel 12, Livewire 3 and MySQL, with 111 automated tests covering orders, payments and discounts.</small></p>
HTML;
    }

    protected function uniqFa(): string
    {
        return <<<'HTML'
<p>یونیک الکترونیک یک فروشگاه اینترنتی کامل برای قطعات و لوازم الکترونیک است که از صفر و اختصاصی برای همین فروشگاه ساخته شد.</p>

<h3>چالش</h3>
<p>دو مشکل اصلی وجود داشت. اول، تنوع محصول: یک قطعه‌ی الکترونیکی ممکن است در چند ولتاژ، ظرفیت یا رنگ عرضه شود و هر ترکیب قیمت و موجودی جداگانه‌ی خودش را دارد؛ تعریف هر ترکیب به‌عنوان یک محصول جدا یعنی تکرار چندباره‌ی یک اطلاعات. دوم، باسلام: فروشگاه از قبل در باسلام غرفه داشت و فروش آن‌جا نباید آسیب می‌دید، اما وارد کردن هر محصول در دو جا یعنی دو برابر کار دستی.</p>

<h3>راه‌حل</h3>
<ul>
<li><strong>سیستم ویژگی و نوع محصول</strong> — هر محصول یک‌بار تعریف می‌شود و بعد فقط ترکیب‌هایش (مثلاً ولتاژ و رنگ) با قیمت و موجودی خودشان ساخته می‌شوند.</li>
<li><strong>اتصال دوطرفه به باسلام</strong> — محصولات غرفه‌ی باسلام به فروشگاه وارد می‌شوند و محصولات فروشگاه هم به‌صورت گروهی در باسلام منتشر می‌شوند.</li>
<li><strong>چرخه‌ی کامل سفارش</strong> — از سبد خرید تا پرداخت با زرین‌پال و پیگیری وضعیت سفارش؛ ارسال بر اساس استان تعریف می‌شود و تاریخ‌ها همه‌جا شمسی‌اند.</li>
<li><strong>پنل مدیریت فارسی و سریع</strong> — دسته‌بندی، برند، گالری تصاویر، سفارش‌ها، اسلایدر صفحه‌ی اصلی، نظرات مشتریان و تنظیمات سایت از یک‌جا و بدون بارگذاری دوباره‌ی صفحه، همراه با آمار بازدید هر محصول.</li>
</ul>

<h3>نتیجه</h3>
<p>مدیر فروشگاه هر محصول را فقط یک‌بار وارد می‌کند: ترکیب‌های مختلف بدون تکرار اطلاعات ساخته می‌شوند و محصولات بین سایت و غرفه‌ی باسلام جابه‌جا می‌شوند، بی‌آن‌که چیزی دو بار تایپ شود. فروشگاه حالا سایت اختصاصی خودش را دارد، بدون این‌که غرفه‌ی باسلامش را کنار بگذارد، و از آمار بازدید می‌بیند کدام محصول بیشتر دیده می‌شود.</p>

<p><small>فناوری: Laravel، Livewire و MySQL، با درگاه زرین‌پال و API باسلام.</small></p>
HTML;
    }

    protected function uniqEn(): string
    {
        return <<<'HTML'
<p>Uniq Electronic is a complete online store for electronic components and accessories, designed and built from scratch for this one shop.</p>

<h3>The challenge</h3>
<p>There were two main problems. First, product variation: one component can come in several voltages, capacities or colours, and every combination has its own price and stock — setting each combination up as a separate product meant entering the same information again and again. Second, Basalam: the shop already had a store on the Basalam marketplace and its sales there could not suffer, but entering every product in two places meant twice the manual work.</p>

<h3>The solution</h3>
<ul>
<li><strong>Attributes and product variants</strong> — each product is defined once, and then only its combinations (voltage and colour, for example) are created, each with its own price and stock.</li>
<li><strong>Two-way Basalam integration</strong> — products from the Basalam store are imported into the shop, and the shop's products can be published to Basalam in bulk.</li>
<li><strong>The full order cycle</strong> — from cart to payment through ZarinPal and order tracking; shipping is set per province and every date is on the Persian calendar.</li>
<li><strong>A fast Persian admin panel</strong> — categories, brands, image galleries, orders, the homepage slider, customer reviews and site settings in one place, without page reloads, plus view statistics for every product.</li>
</ul>

<h3>The result</h3>
<p>The owner enters each product only once: combinations are created without repeating anything, and products move between the website and the Basalam store without anything being typed twice. The shop now has a website of its own without giving up its Basalam store, and the view statistics show which products people look at most.</p>

<p><small>Built with Laravel, Livewire and MySQL, with the ZarinPal gateway and the Basalam API.</small></p>
HTML;
    }
}
