<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class PropertyUnit extends Model
{
    use HasTranslations;

    public $translatable = ['description'];

    protected $fillable = [
        'real_estate_project_id', 'unit_number', 'unit_type', 'floor', 'area',
        'bedrooms', 'bathrooms', 'parking_count', 'has_storage', 'has_balcony',
        'orientation', 'description', 'features', 'plan_image', 'images',
        'status', 'is_listed', 'sort_order',
    ];

    protected $casts = [
        'floor' => 'integer',
        'area' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'parking_count' => 'integer',
        'has_storage' => 'boolean',
        'has_balcony' => 'boolean',
        'features' => 'array',
        'images' => 'array',
        'is_listed' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function realEstateProject(): BelongsTo
    {
        return $this->belongsTo(RealEstateProject::class);
    }

    public function unitTypeLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            'apartment' => ['fa' => 'آپارتمان', 'en' => 'Apartment', 'ar' => 'شقة'],
            'commercial' => ['fa' => 'واحد تجاری', 'en' => 'Commercial unit', 'ar' => 'وحدة تجارية'],
            'office' => ['fa' => 'واحد اداری', 'en' => 'Office unit', 'ar' => 'وحدة مكتبية'],
            'parking' => ['fa' => 'پارکینگ', 'en' => 'Parking', 'ar' => 'موقف سيارات'],
            'storage' => ['fa' => 'انباری', 'en' => 'Storage', 'ar' => 'مخزن'],
        ];

        return $labels[$this->unit_type][$locale] ?? $labels[$this->unit_type]['fa'] ?? (string) $this->unit_type;
    }

    public function statusLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $labels = [
            'available' => ['fa' => 'قابل ارائه', 'en' => 'Available', 'ar' => 'متاحة'],
            'reserved' => ['fa' => 'رزروشده', 'en' => 'Reserved', 'ar' => 'محجوزة'],
            'sold' => ['fa' => 'واگذارشده', 'en' => 'Transferred', 'ar' => 'تم التخصيص'],
            'unavailable' => ['fa' => 'فعلاً غیرقابل ارائه', 'en' => 'Unavailable', 'ar' => 'غير متاحة حالياً'],
        ];

        return $labels[$this->status][$locale] ?? $labels[$this->status]['fa'] ?? (string) $this->status;
    }
}
