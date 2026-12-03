<?php

namespace App\Models\Concerns;

use App\Support\Analytics\Attribution;
use App\Support\Analytics\Sources;

/**
 * Fills `source` / `source_campaign` when a message or request is created
 * from a web request (see App\Support\Analytics\Attribution). Records made
 * from the console or by a seeder are left alone.
 */
trait RecordsSource
{
    public static function bootRecordsSource(): void
    {
        static::creating(function ($model): void {
            if (filled($model->source) || app()->runningInConsole()) {
                return;
            }

            // Code reaches the host before its migration is run from the panel;
            // writing a column that isn't there yet would fail the whole form.
            static $hasColumn = [];
            $table = $model->getTable();
            $hasColumn[$table] ??= \Illuminate\Support\Facades\Schema::hasColumn($table, 'source');

            if (! $hasColumn[$table]) {
                return;
            }

            if ($found = Attribution::forRequest(request())) {
                $model->source = $found['source'];
                $model->source_campaign = $found['source_campaign'];
            }
        });
    }

    /** "دیوار — زمستان-۱۴۰۵", or null when the source is unknown. */
    public function sourceLabel(): ?string
    {
        if (blank($this->source)) {
            return null;
        }

        return Sources::label($this->source) . ($this->source_campaign ? ' — ' . $this->source_campaign : '');
    }
}
