<?php

/*
|------------------------------------------------------------------------------
| Deployment check for the pricing feature
|------------------------------------------------------------------------------
|
| Answers one question: which parts of the pricing feature actually reached this
| server, and which step is the one that still needs running.
|
| Run from the project root:   php check-pricing.php
|
| Read-only. It changes nothing. Delete it whenever you like.
|
*/

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ok = fn (bool $b) => $b ? "\033[32m OK \033[0m" : "\033[31mMISSING\033[0m";
$line = fn () => print(str_repeat('-', 62) . PHP_EOL);

echo PHP_EOL . "بررسی استقرار صفحه قیمت" . PHP_EOL;
$line();

// 1) Files — did the deploy carry the new code up at all?
echo "۱) فایل‌ها" . PHP_EOL;
$files = [
    'app/Http/Controllers/PricingController.php',
    'app/Models/PricingTab.php',
    'app/Filament/Resources/PricingTabResource.php',
    'app/Filament/Resources/PricingRequestResource.php',
    'resources/views/pages/pricing.blade.php',
    'database/seeders/PricingSeeder.php',
    'database/seeders/PricingExtraModulesSeeder.php',
    'config/pricing-icons.php',
];
$filesOk = true;
foreach ($files as $f) {
    $exists = file_exists(__DIR__ . '/' . $f);
    $filesOk = $filesOk && $exists;
    echo '   ' . $ok($exists) . '  ' . $f . PHP_EOL;
}

// 2) Route — registered, and is the cached route table stale?
$line();
echo "۲) مسیر (route)" . PHP_EOL;
$hasRoute = Illuminate\Support\Facades\Route::has('pricing');
echo '   ' . $ok($hasRoute) . "  route('pricing')" . PHP_EOL;

$cachedRoutes = file_exists($app->getCachedRoutesPath());
echo '   کش مسیرها: ' . ($cachedRoutes ? "\033[33mفعال است\033[0m" : 'غیرفعال') . PHP_EOL;
if ($cachedRoutes && ! $hasRoute) {
    echo "      \033[31m→ کش قدیمی است. optimize:clear لازم است.\033[0m" . PHP_EOL;
}

// 3) Tables
$line();
echo "۳) جدول‌ها" . PHP_EOL;
$tablesOk = true;
foreach (['pricing_tabs', 'pricing_feature_groups', 'pricing_features', 'pricing_feature_pricing_tab', 'pricing_requests'] as $t) {
    $exists = Illuminate\Support\Facades\Schema::hasTable($t);
    $tablesOk = $tablesOk && $exists;
    echo '   ' . $ok($exists) . '  ' . $t . PHP_EOL;
}
$hasCustom = $tablesOk && Illuminate\Support\Facades\Schema::hasColumn('pricing_requests', 'custom_features');
echo '   ' . $ok((bool) $hasCustom) . '  ستون custom_features' . PHP_EOL;

// 4) Data
$line();
echo "۴) داده‌ها" . PHP_EOL;
$tabCount = $groupCount = $featureCount = $extraCount = 0;
if ($tablesOk) {
    $tabCount = App\Models\PricingTab::count();
    $groupCount = App\Models\PricingFeatureGroup::count();
    $featureCount = App\Models\PricingFeature::count();
    $extraCount = App\Models\PricingFeature::where('sort_order', '>=', 2000)->count();

    echo "   تب‌ها            : {$tabCount}" . ($tabCount ? '' : "  \033[31m← PricingSeeder اجرا نشده\033[0m") . PHP_EOL;
    echo "   دسته‌ها          : {$groupCount}" . PHP_EOL;
    echo "   کل ماژول‌ها      : {$featureCount}" . PHP_EOL;
    echo "   ماژول‌های تازه   : {$extraCount} از ۱۳"
        . ($extraCount >= 13 ? '' : "  \033[31m← PricingExtraModulesSeeder اجرا نشده\033[0m") . PHP_EOL;

    if ($tabCount) {
        app()->setLocale('fa');
        foreach (App\Models\PricingTab::orderBy('sort_order')->get() as $tab) {
            echo sprintf("      %-12s %2d ماژول، پایه %s%s" . PHP_EOL,
                $tab->slug, $tab->allFeatures()->count(), number_format($tab->base_price),
                $tab->is_active ? '' : '  (غیرفعال)');
        }
    }
} else {
    echo "   \033[31mجدول‌ها نیستند — migrate لازم است\033[0m" . PHP_EOL;
}

// 5) Caches that hide new Filament resources
$line();
echo "۵) کش‌ها" . PHP_EOL;
foreach ([
    'config' => $app->getCachedConfigPath(),
    'routes' => $app->getCachedRoutesPath(),
    'events' => $app->getCachedEventsPath(),
] as $label => $path) {
    echo '   ' . str_pad($label, 8) . (file_exists($path) ? "\033[33mکش شده\033[0m" : 'پاک') . PHP_EOL;
}
$views = glob(storage_path('framework/views/*.php')) ?: [];
echo '   ' . str_pad('views', 8) . count($views) . ' فایل کامپایل‌شده' . PHP_EOL;

// Verdict
$line();
echo "کاری که باید انجام شود:" . PHP_EOL;
$steps = [];
if (! $filesOk) {
    $steps[] = 'دیپلوی کامل نشده — فایل‌های بالا که MISSING هستند بالا نرفته‌اند.';
} else {
    if (! $tablesOk || ! $hasCustom) $steps[] = 'php artisan migrate --force';
    if ($tablesOk && $tabCount === 0) $steps[] = 'php artisan db:seed --class=PricingSeeder';
    if ($tablesOk && $tabCount > 0 && $extraCount < 13) $steps[] = 'php artisan db:seed --class=PricingExtraModulesSeeder';
    if (! $hasRoute || $cachedRoutes || file_exists($app->getCachedConfigPath())) {
        array_unshift($steps, 'php artisan optimize:clear');
    }
}
echo $steps
    ? '   ' . implode(PHP_EOL . '   ', $steps) . PHP_EOL
    : "   \033[32mهمه‌چیز سر جایش است.\033[0m" . PHP_EOL;
$line();
