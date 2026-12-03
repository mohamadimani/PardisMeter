<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing a panel user did. See App\Support\ActivityLogger, which writes
 * these, and the migration for the columns.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public const EVENT_LABELS = [
        'login' => 'ورود',
        'logout' => 'خروج',
        'login_failed' => 'ورود ناموفق',
        'created' => 'ایجاد',
        'updated' => 'ویرایش',
        'deleted' => 'حذف',
        'impersonate_start' => 'ورود با دسترسی کاربر',
        'impersonate_stop' => 'بازگشت از دسترسی کاربر',
    ];

    public const EVENT_COLORS = [
        'login' => 'success',
        'logout' => 'gray',
        'login_failed' => 'danger',
        'created' => 'info',
        'updated' => 'warning',
        'deleted' => 'danger',
        'impersonate_start' => 'warning',
        'impersonate_stop' => 'gray',
    ];

    /** Persian names for the kinds of record that show up in the log. */
    public const SUBJECT_LABELS = [
        Article::class => 'مقاله',
        Project::class => 'نمونه‌کار',
        Service::class => 'خدمت',
        Page::class => 'صفحه',
        Category::class => 'دسته‌بندی',
        Tag::class => 'برچسب',
        Testimonial::class => 'نظر مشتری',
        TeamMember::class => 'عضو تیم',
        GalleryImage::class => 'تصویر گالری',
        Menu::class => 'منو',
        MenuItem::class => 'آیتم منو',
        PricingTab::class => 'تب قیمت',
        PricingFeatureGroup::class => 'گروه امکانات قیمت',
        PricingFeature::class => 'امکان قیمت',
        PricingRequest::class => 'درخواست قیمت',
        QuoteRequest::class => 'درخواست مشاوره',
        ContactMessage::class => 'پیام تماس',
        SocialLink::class => 'شبکه‌ی اجتماعی',
        Setting::class => 'تنظیم سایت',
        User::class => 'کاربر',
        CampaignLink::class => 'لینک تبلیغ',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }

    public function eventLabel(): string
    {
        return self::EVENT_LABELS[$this->event] ?? $this->event;
    }

    /** "مقاله: تفاوت UI و UX…" */
    public function subjectText(): ?string
    {
        if (! $this->subject_type && ! $this->subject_label) {
            return null;
        }

        $type = self::SUBJECT_LABELS[$this->subject_type] ?? class_basename((string) $this->subject_type);

        return trim(($this->subject_type ? $type . ': ' : '') . ($this->subject_label ?? '#' . $this->subject_id));
    }
}
