<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\EditRecord\Concerns\Translatable;

class EditArticle extends EditRecord
{
    use Translatable {
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = ArticleResource::class;

    /**
     * After the plugin swaps the form data for the new locale, push the fresh
     * values to the browser so JS-based fields (RichEditor) refresh visually.
     */
    public function updatedActiveLocale(?string $newActiveLocale = null): void
    {
        $this->pluginUpdatedActiveLocale($newActiveLocale ?? $this->activeLocale);

        $this->dispatch('translatable-editors-refresh', state: $this->data);
    }

    protected function getHeaderActions(): array
    {
        return [
            /*
             * A second save button at the top of the page.
             *
             * An article form is long, and the only save button sat below all of
             * it — every edit, however small, ended with a scroll to the bottom.
             * This calls the page's own save(), so it is the same action as the
             * footer button, not a parallel path that could drift from it.
             */
            Actions\Action::make('saveTop')
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                ->icon('heroicon-m-check')
                ->action('save')
                ->keyBindings(['mod+s']),

            Actions\LocaleSwitcher::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
