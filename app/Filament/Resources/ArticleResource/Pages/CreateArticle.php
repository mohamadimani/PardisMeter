<?php

namespace App\Filament\Resources\ArticleResource\Pages;

use App\Filament\Resources\ArticleResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateArticle extends CreateRecord
{
    use Translatable {
        updatedActiveLocale as protected pluginUpdatedActiveLocale;
    }

    protected static string $resource = ArticleResource::class;

    public function updatedActiveLocale(?string $newActiveLocale = null): void
    {
        $this->pluginUpdatedActiveLocale($newActiveLocale ?? $this->activeLocale);

        $this->dispatch("translatable-editors-refresh", state: $this->data);
    }

    protected function getHeaderActions(): array
    {
        return [
            // Same reasoning as EditArticle: the form is too long to scroll to
            // the bottom every time. Calls the page's own create().
            Actions\Action::make('createTop')
                ->label(__('filament-panels::resources/pages/create-record.form.actions.create.label'))
                ->icon('heroicon-m-check')
                ->action('create')
                ->keyBindings(['mod+s']),

            Actions\LocaleSwitcher::make(),
        ];
    }
}
