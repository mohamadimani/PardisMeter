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

    public function unitTypeLabel(): string
    {
        return [
            'apartment' => 'آپارتمان',
            'commercial' => 'واحد تجاری',
            'office' => 'واحد اداری',
            'parking' => 'پارکینگ',
            'storage' => 'انباری',
        ][$this->unit_type] ?? $this->unit_type;
    }

    public function statusLabel(): string
    {
        return [
            'available' => 'قابل ارائه',
            'reserved' => 'رزروشده',
            'sold' => 'واگذارشده',
            'unavailable' => 'فعلاً غیرقابل ارائه',
        ][$this->status] ?? $this->status;
    }
}
