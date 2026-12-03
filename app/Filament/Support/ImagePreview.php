<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Shows the CURRENT value of an image field as a plain <img>, without FilePond.
 *
 * Filament's FileUpload preview re-fetches the stored file to draw a thumbnail,
 * which hangs on the single-threaded dev server ("Waiting for size…"). We disable
 * that preview globally (AppServiceProvider) and render the image here instead —
 * a normal browser <img> that loads reliably.
 */
class ImagePreview
{
    /**
     * @param  string  $field  The image column / state path (e.g. 'path', 'image', 'logo').
     */
    public static function make(string $field, string $label = 'تصویر فعلی'): Placeholder
    {
        return Placeholder::make($field . '_preview')
            ->label($label)
            ->content(function (?Model $record, Get $get) use ($field): HtmlString {
                $path = self::resolvePath($record, $get, $field);

                if ($path === null) {
                    return new HtmlString('<span style="font-size:.85rem;color:#9ca3af">تصویری بارگذاری نشده است</span>');
                }

                // Use an origin-relative URL (/storage/…) so the preview loads no
                // matter which host/port the panel is opened on (independent of APP_URL).
                $url = parse_url(Storage::disk('public')->url($path), PHP_URL_PATH)
                    ?: '/storage/' . ltrim($path, '/');

                return new HtmlString(
                    '<img src="' . e($url) . '" alt="" loading="lazy" '
                    . 'style="max-height:11rem;max-width:100%;border-radius:.6rem;'
                    . 'border:1px solid #e5e7eb;object-fit:contain;background:#fff;padding:.25rem">'
                );
            })
            ->visible(fn (?Model $record, Get $get): bool => self::resolvePath($record, $get, $field) !== null)
            ->columnSpanFull()
            ->dehydrated(false);
    }

    /** Best-effort extraction of the stored path from the model or the form state. */
    protected static function resolvePath(?Model $record, Get $get, string $field): ?string
    {
        // 1) The saved model attribute is the most reliable source on edit pages.
        $value = $record?->getAttribute($field);

        // 2) Fall back to the live form state (settings pages, nested components).
        if (! is_string($value) || $value === '') {
            $state = $get($field);
            $value = is_array($state)
                ? collect($state)->first(fn ($v) => is_string($v) && $v !== '')
                : $state;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        // Ignore not-yet-saved temporary uploads (Livewire tmp files).
        if (str_contains($value, 'livewire-tmp')) {
            return null;
        }

        return $value;
    }
}
