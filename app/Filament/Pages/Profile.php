<?php

namespace App\Filament\Pages;

use App\Filament\Support\ImagePreview;
use App\Filament\Support\Upload;
use App\Support\IranianMobile;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Pages\Auth\EditProfile;

/**
 * The signed-in user's own account, separate from "Users" in the sidebar.
 *
 * Extends Filament's EditProfile so the email and password changes keep its
 * built-in protections — unique email, hashing, the confirmation field — that
 * a hand-written form would quietly drop.
 */
class Profile extends EditProfile
{
    public static function getLabel(): string
    {
        return 'حساب کاربری من';
    }

    public function getTitle(): string
    {
        return 'حساب کاربری من';
    }

    public function getSubheading(): ?string
    {
        return 'این اطلاعات فقط به حساب خودتان مربوط است.';
    }

    public function form(Form $form): Form
    {
        return $form
            // Labels above the fields, like every other form in the panel.
            // getForms() turns this on for the non-simple layout.
            ->inlineLabel(false)
            ->schema([
                // The two form cards stack in a wide column, with the picture
                // in a narrow one beside them. In RTL the first grid child sits
                // on the right, so the avatar ends up on the left. On small
                // screens the grid collapses and this becomes the reading order.
                Grid::make(3)
                    ->schema([
                        Group::make()
                            ->columnSpan(['lg' => 2])
                            ->schema([
                                // All three fields on one row, so the card stays
                                // a single line instead of wrapping.
                                Section::make('اطلاعات حساب')
                                    ->columns(3)
                                    ->schema([
                                        $this->getNameFormComponent()
                                            ->label('نام و نام خانوادگی'),

                                        TextInput::make('phone')
                                            ->label('شماره موبایل (نام کاربری ورود)')
                                            ->tel()
                                            ->required()
                                            ->unique(ignoreRecord: true)
                                            ->rules(['regex:/^09\d{9}$/'])
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                                $normalized = IranianMobile::normalize($state);
                                                if ($normalized !== $state) {
                                                    $set('phone', $normalized);
                                                }
                                            })
                                            ->dehydrateStateUsing(fn (?string $state): string => IranianMobile::normalize($state))
                                            ->helperText('برای ورود به پنل از این شماره استفاده می‌کنید.'),

                                        $this->getEmailFormComponent()
                                            ->label('ایمیل')
                                            ->helperText('ایمیل برای مکاتبات است و برای ورود به پنل استفاده نمی‌شود.'),
                                    ]),

                                Section::make('تغییر رمز عبور')
                                    ->description('خالی بگذارید تا رمز فعلی دست‌نخورده بماند.')
                                    ->columns(2)
                                    ->schema([
                                        $this->getPasswordFormComponent()
                                            ->label('رمز تازه'),

                                        // Filament hides this until a new password
                                        // is typed, which leaves the two-column
                                        // row half empty and makes users think
                                        // there is no confirmation field at all.
                                        // Always shown, required only when there
                                        // is actually one to confirm.
                                        $this->getPasswordConfirmationFormComponent()
                                            ->label('تکرار رمز تازه')
                                            ->visible(true)
                                            ->required(fn (Get $get): bool => filled($get('password'))),

                                        $this->getCurrentPasswordFormComponent()
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        Section::make('تصویر پروفایل')
                            ->columnSpan(['lg' => 1])
                            ->columns(2)
                            ->extraAttributes(['class' => 'avatar-section'])
                            ->schema([
                                // FilePond's own preview is switched off globally
                                // in AppServiceProvider, so the current image is
                                // shown separately — the same pattern every other
                                // image field in this panel uses. The shared
                                // helper forces columnSpanFull(); overridden here
                                // so the picker can sit beside it instead of under.
                                ImagePreview::make('avatar', 'تصویر فعلی')
                                    ->columnSpan(1),

                                // Deliberately NOT ->avatar(). That flag draws a
                                // large circular dropzone which, with previews
                                // globally off, renders as an empty circle with a
                                // stray remove button. Its useful side effects —
                                // square crop and a 500px resize — are kept by
                                // calling them directly, so what is left is a
                                // plain compact picker next to the current image.
                                FileUpload::make('avatar')
                                    ->hiddenLabel()
                                    ->image()
                                    ->imageEditor()
                                    ->imageEditorAspectRatios(['1:1'])
                                    ->imageResizeMode('cover')
                                    ->imageResizeUpscale(false)
                                    ->imageResizeTargetWidth('500')
                                    ->imageResizeTargetHeight('500')
                                    ->maxSize(2048)
                                    ->directory('avatars')
                                    ->getUploadedFileNameForStorageUsing(Upload::normalizedName())
                                    ->helperText('مربعی، حداکثر ۲ مگابایت.')
                                    ->columnSpan(1)
                                    ->live(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Filament v3 does not ask for the current password before changing it —
     * that field only arrived in v4. Without it, anyone who reaches an open
     * session can take the account over, so it is added by hand here. It shows
     * up only once a new password has actually been typed.
     */
    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label('رمز فعلی')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->currentPassword()
            ->visible(fn (Get $get): bool => filled($get('password')))
            ->required(fn (Get $get): bool => filled($get('password')))
            ->dehydrated(false)
            ->helperText('برای تأیید اینکه خودتان هستید.');
    }
}
