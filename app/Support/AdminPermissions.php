<?php

namespace App\Support;

use App\Filament\Pages;
use App\Filament\Resources;
use App\Models\User;

/**
 * The admin panel's sections a colleague can be given access to.
 *
 * One key can cover several Filament classes: the three pricing resources are
 * edited together, and the traffic page and the raw visits list show the same
 * data. A class listed in SUPER_ADMIN_ONLY is never grantable — whoever manages
 * users could otherwise hand themselves everything.
 */
class AdminPermissions
{
    /** key => [label, group, classes] */
    public const SECTIONS = [


        'contact_messages' => ['پیام‌های تماس', 'ارتباطات', [Resources\ContactMessageResource::class]],
        'quote_requests' => ['درخواست‌های مشاوره', 'ارتباطات', [Resources\QuoteRequestResource::class]],
        'pricing_requests' => ['درخواست‌های قیمت', 'ارتباطات', [Resources\PricingRequestResource::class]],
        'festivals' => ['جشنواره', 'جشنواره', [Resources\FestivalResource::class, Resources\FestivalOrderResource::class]],

        'articles' => ['مقالات', 'محتوا', [Resources\ArticleResource::class]],
        'categories' => ['دسته‌بندی‌ها', 'محتوا', [Resources\CategoryResource::class]],
        'tags' => ['برچسب‌ها', 'محتوا', [Resources\TagResource::class]],
        'pages' => ['صفحات', 'محتوا', [Resources\PageResource::class]],
        'services' => ['خدمات', 'محتوا', [Resources\ServiceResource::class]],
        'projects' => ['نمونه‌کارها', 'محتوا', [Resources\ProjectResource::class]],
        'testimonials' => ['نظرات مشتریان', 'محتوا', [Resources\TestimonialResource::class]],
        'team_members' => ['اعضای تیم', 'محتوا', [Resources\TeamMemberResource::class]],

        'gallery' => ['گالری تصاویر', 'محتوا', [Resources\GalleryImageResource::class]],
        'menus' => ['منوها', 'محتوا', [Resources\MenuResource::class]],

        'pricing' => ['تب‌ها، گروه‌ها و ویژگی‌های قیمت', 'قیمت‌گذاری', [
            Resources\PricingTabResource::class,
            Resources\PricingFeatureGroupResource::class,
            Resources\PricingFeatureResource::class,
        ]],

        'analytics' => ['آمار بازدید', 'آمار و تحلیل', [Pages\Analytics::class, Resources\VisitResource::class, Resources\CampaignLinkResource::class]],

        'settings' => ['تنظیمات سایت', 'تنظیمات', [Pages\ManageSettings::class]],
        'social_links' => ['شبکه‌های اجتماعی', 'تنظیمات', [Resources\SocialLinkResource::class]],
    ];

    /** Only a super admin, never grantable. */
    public const SUPER_ADMIN_ONLY = [
        Pages\AssistantChat::class,
        Pages\MorningReport::class,
        Pages\WorkManagerDashboard::class,
        Pages\WorkCalendar::class,
        Pages\WorkReports::class,
        Resources\ClientResource::class,
        Resources\WorkProjectResource::class,
        Resources\WorkTaskResource::class,
        Resources\WorkReminderResource::class,
        Resources\WorkTransactionResource::class,
        Resources\UserResource::class,
        Resources\ActivityLogResource::class,
        Pages\DatabaseTools::class,
    ];

    /** Ready-made sets for the user form, so common roles are one click. */
    public const PRESETS = [
        'writer' => ['نویسنده‌ی محتوا', ['articles', 'categories', 'tags', 'gallery']],
        'content' => ['مدیر محتوا', ['articles', 'categories', 'tags', 'pages', 'services', 'projects', 'testimonials', 'team_members', 'gallery', 'menus']],
        'sales' => ['پشتیبان فروش', ['contact_messages', 'quote_requests', 'pricing_requests']],
    ];

    /** @return array<string, string> key => label, for a CheckboxList */
    public static function options(): array
    {
        return array_map(fn (array $s) => $s[0], self::SECTIONS);
    }

    /** @return array<string, string> key => group, shown under each checkbox */
    public static function groups(): array
    {
        return array_map(fn (array $s) => $s[1], self::SECTIONS);
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::SECTIONS);
    }

    /**
     * Whether the signed-in user may open the given Filament class.
     * Classes not listed anywhere (Dashboard, Profile) are open to every
     * panel user.
     */
    public static function allows(string $class, ?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (in_array($class, self::SUPER_ADMIN_ONLY, true)) {
            return false;
        }

        $key = self::keyFor($class);

        return $key === null || $user->hasPermission($key);
    }

    public static function keyFor(string $class): ?string
    {
        foreach (self::SECTIONS as $key => [, , $classes]) {
            if (in_array($class, $classes, true)) {
                return $key;
            }
        }

        return null;
    }
}
