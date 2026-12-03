<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * php artisan db:seed --class=AddUiRefreshContentSeeder
 *
 * Content for the home page refresh:
 *
 *  - The one-line "outcome" on each portfolio card (projects.outcome), taken
 *    from the result section of each project's story. Projects are matched by
 *    a word in their Persian title, since several were renamed in the panel.
 *    A project that already has an outcome is left alone, so edits made in
 *    the panel survive a second run.
 *
 *  - The about page rewritten from "I" to "we", now that Bambo Web is a team.
 *    Only replaced while it is still the original first-person text (it starts
 *    with «سلام! من»); the old text is saved to storage/app/seeder-backups.
 */
class AddUiRefreshContentSeeder extends Seeder
{
    /** Shown on the admin panel's Database Tools page. */
    public const LABEL = 'صفحه‌ی اصلی: خط «نتیجه» روی کارت نمونه‌کارها و بازنویسی «درباره ما» با لحن «ما»';

    protected const OUTCOMES = [
        // [title contains (fa), fa, en]
        ['مهدیار', 'سفارش‌ها از دایرکت به سایت آمد؛ خرید بدون ثبت‌نام و قسطی', 'Orders moved from DMs to the site, with guest and instalment checkout'],
        ['یونیک', 'فروشگاه اختصاصی، بدون از دست دادن غرفه‌ی باسلام', 'A store of its own, without giving up its Basalam shop'],
        ['شبانی', 'نوبت و پرداخت شبانه‌روزی، با یادآوری خودکار پیامکی', 'Round-the-clock booking and payment, with automatic SMS reminders'],
        ['کافه', 'صفحه‌ی ۶۲ کیلوبایتی که در ۰٫۲۸ ثانیه بالا می‌آید و میز رزرو می‌کند', 'A 62 KB page, ready in 0.28 s, that books real tables'],
        ['تاکستان', 'بایگانی جست‌وجوپذیر خطبه‌ها؛ اداره‌ی کل سایت بدون برنامه‌نویس', 'A searchable sermon archive, run entirely without a developer'],
        ['آموزشگاه', 'ثبت‌نام، پرداخت، صدور مدرک و کاریابی در یک سامانه', 'Enrolment, payment, certificates and job placement in one system'],
        ['نوبت‌یار', 'نوبت‌دهی آنلاین از سایت و بله؛ کار منشی سبک‌تر شد', 'Online booking on the site and in Bale, with less work for the front desk'],
        ['100', 'کل مسابقه از یک لپ‌تاپ اداره می‌شود، حتی بدون اینترنت', 'A whole tournament run from one laptop, even offline'],
        ['۱۰۰', 'کل مسابقه از یک لپ‌تاپ اداره می‌شود، حتی بدون اینترنت', 'A whole tournament run from one laptop, even offline'],
    ];

    protected array $backup = [];

    public function run(): void
    {
        $this->outcomes();
        $this->about();
        $this->saveBackup();
    }

    protected function outcomes(): void
    {
        foreach (self::OUTCOMES as [$needle, $fa, $en]) {
            $projects = Project::query()->where('title->fa', 'like', '%' . $needle . '%')->get();

            foreach ($projects as $project) {
                if (filled($project->getTranslation('outcome', 'fa', false))) {
                    continue;
                }

                $project->setTranslation('outcome', 'fa', $fa);
                $project->setTranslation('outcome', 'en', $en);
                $project->save();

                $this->command?->info("Outcome set: {$project->getTranslation('title', 'fa')}");
            }
        }
    }

    protected function about(): void
    {
        $page = Page::query()->where('template', 'about')->first();

        if (! $page) {
            $this->command?->warn('About page: not found, skipped.');

            return;
        }

        $changed = false;

        foreach (['fa' => ['سلام! من', $this->aboutFa()], 'en' => ["Hi! I'm", $this->aboutEn()]] as $locale => [$marker, $text]) {
            $current = (string) $page->getTranslation('body', $locale, false);

            if (! str_contains(strip_tags($current), $marker)) {
                continue;
            }

            $this->backup["about.{$locale}"] = $current;
            $page->setTranslation('body', $locale, $text);
            $changed = true;
        }

        if ($changed) {
            $page->save();
            $this->command?->info('About page rewritten in the first person plural.');
        } else {
            $this->command?->info('About page: already rewritten or edited by hand, left alone.');
        }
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

        $this->command?->info('Previous text saved to storage/app/seeder-backups/' . basename($file));
    }

    protected function aboutFa(): string
    {
        return <<<'HTML'
<p><strong>بامبو وب</strong> یک تیم طراحی و برنامه‌نویسی است که <strong>مهدی محمدی</strong>، برنامه‌نویس فول‌استک و طراح سامانه‌های نرم‌افزاری، بنیانش را گذاشته. باور داریم یک وب‌سایت یا نرم‌افزار خوب باید هم زیبا و کاربرپسند باشد و هم بر زیرساختی سریع، امن و قابل‌اتکا بنا شود؛ چیزی که سال‌ها بدون دردسر کنار کسب‌وکارت بماند.</p>
<p>تمرکز ما ساختن محصولاتی سریع، امن و قابل‌نگهداری است؛ ایده‌ی کسب‌وکارها را قدم‌به‌قدم به نرم‌افزاری واقعی و قابل‌استفاده تبدیل می‌کنیم. هدف ما فقط «تحویل یک پروژه» نیست؛ ساختن ابزاری است که واقعاً به رشد کارت کمک کند و ماه‌ها و سال‌ها بعد هم قابل‌توسعه بماند.</p>
<h2>تخصص‌های ما</h2>
<ul>
<li><strong>طراحی و توسعه‌ی وب‌سایت</strong> — فروشگاهی، شرکتی، شخصی و خدماتی؛ متناسب با هویت برند و نیاز واقعی کسب‌وکارت.</li>
<li><strong>سامانه‌های اختصاصی CRM</strong> — مدیریت ارتباط با مشتری، پیگیری فروش و خودکارسازی فرایندها، دقیقاً مطابق گردش‌کار مجموعه‌ات.</li>
<li><strong>سیستم‌های مدیریت محتوا (CMS)</strong> — پنل‌های مدیریت ساده و قدرتمند تا خودت بدون وابستگی به برنامه‌نویس، محتوای سایت را مدیریت کنی.</li>
<li><strong>بک‌اند، پایگاه‌داده و API</strong> — طراحی معماری اصولی، پایگاه‌داده‌ی بهینه و APIهای پایدار برای اتصال به اپلیکیشن‌ها و سرویس‌های دیگر.</li>
</ul>
<h2>چطور کار می‌کنیم</h2>
<p>به یک فرایند شفاف و مرحله‌به‌مرحله پایبندیم تا در هر گام دقیقاً بدانی پروژه کجاست:</p>
<ul>
<li><strong>گفتگو و نیازسنجی</strong> — اول هدف، مخاطب و نیازهای واقعی پروژه را می‌شناسیم تا بهترین راه‌حل انتخاب شود.</li>
<li><strong>طراحی و معماری</strong> — ساختار فنی و تجربه‌ی کاربری را طوری طراحی می‌کنیم که هم برای امروز مناسب باشد و هم برای رشد آینده.</li>
<li><strong>توسعه</strong> — پیاده‌سازی با کد تمیز، اصولی و تست‌شده، همراه با گزارش پیشرفت در طول مسیر.</li>
<li><strong>تحویل و پشتیبانی</strong> — بعد از راه‌اندازی هم کنارت هستیم؛ نگهداری، به‌روزرسانی و توسعه‌ی بعدی.</li>
</ul>
<h2>چرا می‌توانی به ما اعتماد کنی</h2>
<p>به <strong>کد تمیز، امنیت، سئو و ارتباط شفاف</strong> اهمیت می‌دهیم و به تعهدهایمان پایبندیم. تلاش می‌کنیم پروژه‌ها را <strong>سر وقت</strong> و مطابق آنچه توافق کرده‌ایم تحویل بدهیم و در تمام مسیر پاسخ‌گو باشیم؛ تا خیالت هم از کیفیت کار راحت باشد و هم از آینده‌ی پروژه.</p>
<p>اگر ایده یا پروژه‌ای در ذهن داری، خوشحال می‌شویم درباره‌اش صحبت کنیم. کافی است پیام بدهی تا با هم بهترین مسیر را برای تبدیل ایده‌ات به یک محصول حرفه‌ای پیدا کنیم.</p>
HTML;
    }

    protected function aboutEn(): string
    {
        return <<<'HTML'
<p><strong>Bamboo Web</strong> is a design and development team founded by <strong>Mehdi Mohammadi</strong>, a full-stack developer and software systems designer. We believe a great website or application should be both beautiful and easy to use, and built on a fast, secure and reliable foundation — something that serves your business smoothly for years.</p><p>We focus on building products that are fast, secure and maintainable, turning business ideas into real, usable software step by step. Our goal isn't just to "deliver a project" — it's to build a tool that genuinely helps your business grow and stays extensible for years to come.</p><h2>What we do</h2><ul><li><strong>Website design &amp; development</strong> — e-commerce, corporate, personal and service websites, tailored to your brand identity and real business needs.</li><li><strong>Custom CRM systems</strong> — customer relationship management, sales tracking and process automation built around your organization's exact workflow.</li><li><strong>Content Management Systems (CMS)</strong> — simple yet powerful admin panels so you can manage your content yourself, with no dependence on a developer.</li><li><strong>Backend, databases &amp; APIs</strong> — solid architecture, optimized databases and stable APIs to connect with other apps and services.</li></ul><h2>How we work</h2><p>We follow a clear, step-by-step process so you always know exactly where your project stands:</p><ul><li><strong>Discovery &amp; requirements</strong> — we start by understanding your goals, audience and real needs to choose the best solution.</li><li><strong>Design &amp; architecture</strong> — we design the technical structure and user experience to fit both today and future growth.</li><li><strong>Development</strong> — implementation with clean, well-structured, tested code, and progress updates along the way.</li><li><strong>Delivery &amp; support</strong> — after launch we stay by your side for maintenance, updates and further development.</li></ul><h2>Why you can trust working with us</h2><p>We care about <strong>clean code, security, SEO and transparent communication</strong>, and we stand by our commitments. We do our best to deliver <strong>on time</strong> and exactly as agreed, staying responsive throughout — so you can feel confident about both the quality and the future of your project.</p><p>If you have an idea or a project in mind, we'd be glad to talk about it. Just send a message and we'll find the best path to turn your idea into a professional product together.</p>
HTML;
    }
}
