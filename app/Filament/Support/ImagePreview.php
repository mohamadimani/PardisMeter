<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Shows current and newly selected images beside a FileUpload field.
 *
 * The panel disables FilePond's own preview globally, so this placeholder
 * renders normal browser thumbnails instead. It supports both a single image
 * path and a gallery of paths, as well as Livewire temporary uploads.
 */
class ImagePreview
{
    public static function make(string $field, string $label = 'تصاویر فعلی'): Placeholder
    {
        return Placeholder::make($field . '_preview')
            ->label($label)
            ->content(function (?Model $record, Get $get) use ($field): HtmlString {
                $images = self::resolveImages($record, $get, $field);

                if ($images === []) {
                    return new HtmlString(
                        '<span style="font-size:.85rem;color:#9ca3af">هنوز تصویری انتخاب یا بارگذاری نشده است.</span>'
                    );
                }

                $items = '';
                foreach ($images as $image) {
                    $url = $image['url'];
                    $name = $image['name'];
                    $items .= '<figure style="margin:0;min-width:0;max-width:11rem">'
                        . '<a href="' . e($url) . '" target="_blank" rel="noopener">'
                        . '<img src="' . e($url) . '" alt="' . e($name) . '" loading="lazy" '
                        . 'style="display:block;width:100%;height:8rem;border-radius:.6rem;'
                        . 'border:1px solid #e5e7eb;object-fit:contain;background:#fff;padding:.25rem">'
                        . '</a>'
                        . '<figcaption title="' . e($name) . '" style="margin-top:.35rem;font-size:.75rem;'
                        . 'color:#6b7280;overflow-wrap:anywhere">' . e($name) . '</figcaption>'
                        . '</figure>';
                }

                return new HtmlString(
                    '<div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-start">'
                    . $items
                    . '</div>'
                );
            })
            ->visible(fn (?Model $record, Get $get): bool => self::resolveImages($record, $get, $field) !== [])
            ->columnSpanFull()
            ->dehydrated(false);
    }

    /**
     * Prefer live form state so a newly selected image replaces the old
     * preview immediately. On edit, fall back to the saved model value.
     *
     * @return array<int, array{url:string,name:string}>
     */
    protected static function resolveImages(?Model $record, Get $get, string $field): array
    {
        $state = $get($field);

        // FileUpload is hydrated with the saved path on edit. Treat an empty
        // state as an intentional clear, rather than resurrecting the old image
        // from the model after the administrator removes it.

        $values = is_array($state) ? $state : [$state];
        $images = [];

        foreach ($values as $value) {
            if ($value instanceof TemporaryUploadedFile) {
                try {
                    $url = $value->temporaryUrl();
                    $images[] = [
                        'url' => $url,
                        'name' => $value->getClientOriginalName(),
                    ];
                } catch (\Throwable) {
                    // A temporary preview may be unavailable on some disks.
                }

                continue;
            }

            if (! is_string($value) || $value === '' || str_contains($value, 'livewire-tmp')) {
                continue;
            }

            $url = parse_url(Storage::disk('public')->url($value), PHP_URL_PATH)
                ?: '/storage/' . ltrim($value, '/');

            $images[] = [
                'url' => $url,
                'name' => basename($value),
            ];
        }

        return $images;
    }
}
