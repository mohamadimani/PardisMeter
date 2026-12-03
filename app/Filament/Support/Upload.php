<?php

namespace App\Filament\Support;

use Closure;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Upload
{
    /**
     * Store uploads with a web-standard extension so they serve with a correct
     * image MIME type (some OSes save JPEGs as .jfif/.jpe, which dev servers do
     * NOT map to image/jpeg → breaks the preview and inline <img> display).
     *
     * Must be applied PER FIELD:
     *   FileUpload::make('image')->getUploadedFileNameForStorageUsing(Upload::normalizedName())
     * A global FileUpload::configureUsing() does NOT work for this, because it
     * runs BEFORE the component's setUp(), which then re-sets the default
     * filename closure and overrides ours. (previewable(false) survives because
     * setUp() doesn't touch it — hence that one stays global.)
     */
    public static function normalizedName(): Closure
    {
        return static function (TemporaryUploadedFile $file): string {
            $ext = strtolower($file->getClientOriginalExtension());

            $ext = match ($ext) {
                'jfif', 'jpe', 'jff', 'jpeg' => 'jpg',
                'tif' => 'tiff',
                default => $ext,
            };

            return Str::ulid() . ($ext !== '' ? '.' . $ext : '');
        };
    }
}
