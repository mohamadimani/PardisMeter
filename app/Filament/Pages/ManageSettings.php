<?php

namespace App\Filament\Pages;

use App\Support\Bale\BaleMessage;
use App\Support\Bale\BaleNotifier;
use App\Support\Locales;
use App\Support\Rubika\RubikaMessage;
use App\Support\Rubika\RubikaNotifier;
use App\Support\SiteSettings;
use Filament\Forms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.manage-settings';

    /** Section permission — see App\Support\AdminPermissions. */
    public static function canAccess(): bool
    {
        return \App\Support\AdminPermissions::allows(static::class);
    }

    public ?array $data = [];

    /** Keys that hold a per-locale value ({"fa": "...", ...}). */
    protected const TRANSLATABLE = [
        'site_name', 'site_tagline', 'site_intro', 'footer_about', 'copyright_text',
        'contact_address', 'working_hours',
        'default_meta_title', 'default_meta_description', 'site_keywords',
        'cta_pricing_label',
    ];

    /** Keys shared across all locales. */
    protected const PLAIN = [
        'logo', 'favicon', 'contact_phone', 'contact_email', 'contact_whatsapp', 'branches',
        'contact_map_embed', 'default_og_image', 'google_site_verification', 'enamad_code',
        'zarinpal_merchant_id', 'zarinpal_sandbox',
        'google_analytics_id', 'google_tag_manager_id', 'head_scripts', 'body_scripts',
        'bale_enabled', 'bale_bot_token', 'bale_chat_id',
        'bale_notify_contact', 'bale_notify_quote', 'bale_notify_pricing', 'bale_notify_festival',
        'rubika_enabled', 'rubika_bot_token', 'rubika_chat_id',
        'rubika_notify_contact', 'rubika_notify_quote', 'rubika_notify_pricing',
    ];

    /**
     * Keeps the browser's autofill out of every field on this page.
     *
     * This form is a list of unrelated empty boxes, which is exactly what
     * autofill preys on: the owner's own email was found saved into the Google
     * Tag Manager id and into the pricing button's label, and the site then
     * rendered that email as the text of a public call-to-action button and
     * injected it into a GTM iframe on every page.
     *
     * autocomplete="off" alone is ignored by Chrome for anything that looks like
     * an email or address field, hence the password-manager opt-outs as well.
     */
    protected const NO_AUTOFILL = [
        'autocomplete' => 'off',
        'data-lpignore' => 'true',      // LastPass
        'data-1p-ignore' => 'true',     // 1Password
        'data-bwignore' => 'true',      // Bitwarden
        'data-form-type' => 'other',    // Dashlane
    ];

    /**
     * Applied in boot() rather than mount(): Livewire calls boot() on every
     * request, including the update that rebuilds the form on save, whereas
     * mount() runs only on the first render.
     */
    public function boot(): void
    {
        $apply = fn ($component) => $component->extraInputAttributes(self::NO_AUTOFILL, merge: true);

        Forms\Components\TextInput::configureUsing($apply);
        Forms\Components\Textarea::configureUsing($apply);
    }

    public static function getNavigationLabel(): string
    {
        return 'تنظیمات سایت';
    }

    public function getTitle(): string
    {
        return 'تنظیمات سایت';
    }

    public function mount(): void
    {
        $this->form->fill($this->loadData());
    }

    protected function loadData(): array
    {
        $raw = SiteSettings::all();
        $data = [];

        foreach (self::TRANSLATABLE as $key) {
            $data[$key] = is_array($raw[$key] ?? null) ? $raw[$key] : [];
        }

        foreach (self::PLAIN as $key) {
            $data[$key] = $raw[$key] ?? null;
        }

        // Until the list is first saved, the one branch from the older
        // single-branch settings fills it (App\Support\Offices::legacy()).
        if (! array_key_exists('branches', $raw)) {
            $data['branches'] = \App\Support\Offices::legacy();
        }

        // Active languages (default: all supported). Stored as a plain array.
        $data['active_locales'] = (is_array($raw['active_locales'] ?? null) && $raw['active_locales'] !== [])
            ? array_values($raw['active_locales'])
            : Locales::codes();

        $data['site_theme'] = $raw['site_theme'] ?? \App\Support\Themes::default();

        // Both selects are required, so an unset key would leave them empty and
        // silently block saving the whole settings form.
        $data[\App\Support\Fonts::BODY_KEY] = $raw[\App\Support\Fonts::BODY_KEY] ?? \App\Support\Fonts::defaultBody();
        $data[\App\Support\Fonts::DISPLAY_KEY] = $raw[\App\Support\Fonts::DISPLAY_KEY] ?? \App\Support\Fonts::defaultDisplay();

        return $data;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('settings')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('عمومی')
                            ->icon('heroicon-o-home')
                            ->schema([
                                \App\Filament\Support\ImagePreview::make('logo', 'لوگوی فعلی'),
                                Forms\Components\FileUpload::make('logo')->label('لوگو')->image()->directory('settings')->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())->imageEditor(),
                                \App\Filament\Support\ImagePreview::make('favicon', 'فاویکون فعلی'),
                                Forms\Components\FileUpload::make('favicon')->label('فاویکون')->image()->directory('settings')->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName()),
                                $this->localized('site_name', 'نام سایت'),
                                $this->localized('site_tagline', 'شعار سایت'),

                                Forms\Components\Placeholder::make('intro_hint')
                                    ->label('زیرتیتر صفحه‌ی اصلی')
                                    ->content('متن زیر تیتر بزرگ صفحه‌ی اصلی (همان «شعار سایت»). برای هر زبانی که خالی بماند، متن پیش‌فرض همان زبان نمایش داده می‌شود.'),

                                $this->localized('site_intro', 'زیرتیتر صفحه‌ی اصلی', 'textarea'),

                                $this->localized('footer_about', 'درباره سایت (فوتر)', 'textarea'),
                                $this->localized('copyright_text', 'متن کپی‌رایت'),

                                Forms\Components\Placeholder::make('cta_hint')
                                    ->label('دکمه‌ی لیست قیمت')
                                    ->content('این دکمه در نوار بالا، منوی موبایل و صفحه‌ی اصلی دیده می‌شود و به صفحه‌ی قیمت‌گذاری می‌رود. اگر خالی بماند، «لیست قیمت» نمایش داده می‌شود.'),

                                $this->localized('cta_pricing_label', 'نام دکمه‌ی لیست قیمت'),
                            ]),

                        Forms\Components\Tabs\Tab::make('زبان‌ها')
                            ->icon('heroicon-o-language')
                            ->schema([
                                Forms\Components\CheckboxList::make('active_locales')
                                    ->label('زبان‌های فعال سایت')
                                    ->options(collect(Locales::all())->mapWithKeys(
                                        fn ($info, $code) => [$code => trim(($info['flag'] ?? '') . '  ' . ($info['name'] ?? $code))]
                                    )->all())
                                    ->descriptions(collect(Locales::all())->mapWithKeys(
                                        fn ($info, $code) => [$code => $info['english'] ?? '']
                                    )->all())
                                    ->disableOptionWhen(fn (string $value): bool => $value === Locales::default())
                                    ->columns(2)
                                    ->bulkToggleable()
                                    ->required()
                                    ->helperText('فقط زبان‌های تیک‌خورده در سایت (سوییچر زبان، آدرس‌ها، نقشه سایت و ریدایرکت خودکار) نمایش داده می‌شوند. زبان پیش‌فرض همیشه فعال است و قابل غیرفعال‌کردن نیست. محتوای زبان‌های غیرفعال حذف نمی‌شود و در پنل قابل ویرایش می‌ماند.'),
                            ]),

                        Forms\Components\Tabs\Tab::make('رنگ‌بندی')
                            ->icon('heroicon-o-swatch')
                            ->schema([
                                Forms\Components\ViewField::make('site_theme')
                                    ->label('تم رنگی سایت')
                                    ->view('filament.forms.theme-picker')
                                    ->helperText('روی رنگ دلخواه کلیک کن، سپس «ذخیره تغییرات» را بزن. کل رنگ‌بندی سایت فوراً عوض می‌شود (بدون نیاز به build) — بعد صفحه‌ی سایت را رفرش کن.'),
                            ]),

                        Forms\Components\Tabs\Tab::make('قلم')
                            ->icon('heroicon-o-language')
                            ->columns(2)
                            ->schema([
                                Forms\Components\Select::make(\App\Support\Fonts::BODY_KEY)
                                    ->label('قلم متن')
                                    ->options(\App\Support\Fonts::options())
                                    ->default(\App\Support\Fonts::defaultBody())
                                    ->selectablePlaceholder(false)
                                    ->required()
                                    ->live()
                                    ->helperText('قلم پاراگراف‌ها، فهرست‌ها و منو.'),

                                Forms\Components\Select::make(\App\Support\Fonts::DISPLAY_KEY)
                                    ->label('قلم تیترها')
                                    ->options(\App\Support\Fonts::options())
                                    ->default(\App\Support\Fonts::defaultDisplay())
                                    ->selectablePlaceholder(false)
                                    ->required()
                                    ->live()
                                    ->helperText('تضاد میان این دو، شخصیت تایپوگرافی سایت را می‌سازد. یکی‌کردنشان ظاهر را خنثی می‌کند.'),

                                Forms\Components\View::make('filament.forms.font-preview')
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make('اطلاعات تماس')
                            ->icon('heroicon-o-phone')
                            ->schema([
                                Forms\Components\TextInput::make('contact_phone')->label('تلفن')->tel(),
                                Forms\Components\TextInput::make('contact_email')->label('ایمیل')->email(),
                                Forms\Components\TextInput::make('contact_whatsapp')->label('واتساپ')->helperText('شماره با کد کشور، مثلاً 989121234567'),
                                $this->localized('contact_address', 'آدرس', 'textarea'),
                                $this->localized('working_hours', 'ساعات کاری'),
                                Forms\Components\Textarea::make('contact_map_embed')->label('کد امبد نقشه (iframe)')->rows(3)->columnSpanFull(),

                                // Representative offices in other cities, one box each in the
                                // footer and on the contact page (App\Support\Offices). With at
                                // least one, the address above is labelled «دفتر مرکزی».
                                Forms\Components\Repeater::make('branches')
                                    ->label('نمایندگی‌ها')
                                    ->helperText('هر نمایندگی در فوتر و صفحه‌ی تماس باکس جدای خودش را دارد: عنوان، آدرس و تلفن.')
                                    ->schema([
                                        Forms\Components\TextInput::make('label_fa')->label('عنوان')->placeholder('نمایندگی مشهد')->required(),
                                        Forms\Components\TextInput::make('phone')->label('تلفن')->tel(),
                                        Forms\Components\Textarea::make('address_fa')->label('آدرس')->rows(2)->columnSpanFull(),
                                        Forms\Components\TextInput::make('label_en')->label('عنوان — انگلیسی')->extraInputAttributes(['dir' => 'ltr']),
                                        Forms\Components\TextInput::make('address_en')->label('آدرس — انگلیسی')->extraInputAttributes(['dir' => 'ltr']),
                                    ])
                                    ->columns(2)
                                    ->itemLabel(fn (array $state): ?string => $state['label_fa'] ?? null)
                                    ->addActionLabel('افزودن نمایندگی')
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->collapsible()
                                    ->columnSpanFull(),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make('اینماد')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Forms\Components\Textarea::make('enamad_code')
                                    ->label('کد نمایش اینماد در فوتر')
                                    ->rows(6)
                                    ->maxLength(10000)
                                    ->extraInputAttributes(['dir' => 'ltr'])
                                    ->helperText('کد کامل ویجت یا لینک رسمی اینماد را از پنل اینماد کپی و اینجا وارد کن. پس از ذخیره، در فوتر سایت نمایش داده می‌شود.'),
                            ]),

                        Forms\Components\Tabs\Tab::make('سئو پیش‌فرض')
                            ->icon('heroicon-o-magnifying-glass')
                            ->schema([
                                $this->localized('default_meta_title', 'عنوان متای پیش‌فرض'),
                                $this->localized('default_meta_description', 'توضیحات متای پیش‌فرض', 'textarea'),
                                $this->localized('site_keywords', 'کلمات کلیدی پیش‌فرض'),
                                \App\Filament\Support\ImagePreview::make('default_og_image', 'تصویر OG فعلی'),
                                Forms\Components\FileUpload::make('default_og_image')->label('تصویر پیش‌فرض اشتراک‌گذاری (OG)')->image()->directory('settings')->getUploadedFileNameForStorageUsing(\App\Filament\Support\Upload::normalizedName())->imageEditor(),
                                Forms\Components\TextInput::make('google_site_verification')->label('کد تأیید گوگل سرچ کنسول')->helperText('فقط مقدار content تگ meta'),
                            ]),

                        Forms\Components\Tabs\Tab::make('اسکریپت‌ها و آنالیتیکس')
                            ->icon('heroicon-o-code-bracket')
                            ->schema([
                                // Format-checked: both ids have a fixed shape, and a
                                // wrong value is not harmless — it is written into a
                                // script tag on every public page.
                                Forms\Components\TextInput::make('google_analytics_id')->label('شناسه Google Analytics')->placeholder('G-XXXXXXX')
                                    ->regex('/^(G|UA)-[A-Z0-9-]+$/i')
                                    ->validationMessages(['regex' => 'قالب درست: G-XXXXXXX']),
                                Forms\Components\TextInput::make('google_tag_manager_id')->label('شناسه Google Tag Manager')->placeholder('GTM-XXXXXX')
                                    ->regex('/^GTM-[A-Z0-9]+$/i')
                                    ->validationMessages(['regex' => 'قالب درست: GTM-XXXXXX']),
                                Forms\Components\Textarea::make('head_scripts')->label('کدهای اضافی <head>')->rows(4)->columnSpanFull()->helperText('کدهایی که قبل از بسته‌شدن تگ head قرار می‌گیرند.'),
                                Forms\Components\Textarea::make('body_scripts')->label('کدهای اضافی انتهای <body>')->rows(4)->columnSpanFull(),
                            ]),

                        Forms\Components\Tabs\Tab::make('درگاه پرداخت')
                            ->icon('heroicon-o-credit-card')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('zarinpal_merchant_id')
                                    ->label('مرچنت‌آی‌دی زرین‌پال')
                                    ->maxLength(100)
                                    ->columnSpanFull()
                                    ->helperText('برای پرداخت آنلاین سفارش‌های جشنواره؛ تا وقتی خالی باشد، فرم فقط درخواست مشتری را ثبت می‌کند.'),
                                Forms\Components\Toggle::make('zarinpal_sandbox')
                                    ->label('حالت آزمایشی زرین‌پال')
                                    ->default(false)
                                    ->helperText('در حالت آزمایشی از درگاه sandbox استفاده می‌شود.'),
                            ]),

                        Forms\Components\Tabs\Tab::make('پیام‌رسان بله')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->schema($this->baleFields()),

                        Forms\Components\Tabs\Tab::make('پیام‌رسان روبیکا')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->schema($this->rubikaFields()),
                    ])
                    ->persistTabInQueryString(),
            ])
            ->statePath('data');
    }

    /**
     * The Bale messenger tab.
     *
     * Kept in its own method rather than inline: it carries two actions with
     * real logic in them, and the form() method is long enough already.
     *
     * @return array<int, Forms\Components\Component>
     */
    protected function baleFields(): array
    {
        return [
            Forms\Components\Placeholder::make('bale_help')
                ->hiddenLabel()
                ->columnSpanFull()
                ->content(new \Illuminate\Support\HtmlString(
                    '<div style="line-height:2">'
                    . '<strong>پیام‌های سایت را در بله دریافت کنید.</strong><br>'
                    . '۱. در بله به <code>@BotFather</code> پیام بدهید و با دستور <code>/newbot</code> یک ربات بسازید.<br>'
                    . '۲. توکنی که می‌دهد را پایین وارد کنید.<br>'
                    . '۳. ربات ساخته‌شده را پیدا کنید و به آن <code>/start</code> بزنید — تا این کار را نکنید، ربات اجازه ندارد به شما پیام بدهد.<br>'
                    . '۴. دکمه‌ی «یافتن خودکار شناسه» را بزنید، سپس «ارسال پیام آزمایشی».'
                    . '</div>'
                )),

            Forms\Components\Toggle::make('bale_enabled')
                ->label('ارسال پیام به بله فعال باشد')
                ->columnSpanFull()
                ->helperText('اگر خاموش باشد، هیچ پیامی فرستاده نمی‌شود ولی تنظیمات محفوظ می‌ماند.'),

            Forms\Components\TextInput::make('bale_bot_token')
                ->label('توکن ربات')
                ->password()
                ->revealable()
                ->autocomplete(false)
                ->columnSpanFull()
                ->helperText('چیزی شبیه 123456789:AbCdEf... — مثل رمز عبور با آن رفتار کنید.')
                ->suffixAction(
                    Forms\Components\Actions\Action::make('verifyToken')
                        ->label('بررسی توکن')
                        ->icon('heroicon-m-check-badge')
                        ->action(function (Forms\Get $get) {
                            $token = trim((string) $get('bale_bot_token'));

                            if (blank($token)) {
                                Notification::make()->title('اول توکن را وارد کنید.')->warning()->send();

                                return;
                            }

                            $result = BaleNotifier::verifyToken($token);

                            if ($result['ok']) {
                                Notification::make()
                                    ->title('توکن معتبر است')
                                    ->body('ربات: ' . ($result['name'] ?? '—') . ' (@' . ($result['username'] ?? '—') . ')')
                                    ->success()
                                    ->send();

                                return;
                            }

                            Notification::make()->title('توکن پذیرفته نشد')->body($result['error'] ?? '')->danger()->send();
                        })
                ),

            Forms\Components\TextInput::make('bale_chat_id')
                ->label('شناسه‌ی گفتگو (chat id)')
                ->columnSpanFull()
                ->helperText('عددی که مشخص می‌کند پیام به کدام گفتگو برود. با دکمه‌ی روبه‌رو خودکار پیدا می‌شود.')
                ->suffixAction(
                    Forms\Components\Actions\Action::make('discoverChat')
                        ->label('یافتن خودکار شناسه')
                        ->icon('heroicon-m-magnifying-glass')
                        ->action(function (Forms\Get $get, Forms\Set $set) {
                            $token = trim((string) $get('bale_bot_token'));

                            if (blank($token)) {
                                Notification::make()->title('اول توکن را وارد کنید.')->warning()->send();

                                return;
                            }

                            $result = BaleNotifier::discoverChats($token);

                            if (! $result['ok']) {
                                Notification::make()->title('خطا در ارتباط با بله')->body($result['error'] ?? '')->danger()->send();

                                return;
                            }

                            if (empty($result['chats'])) {
                                // Almost always the same cause, so the message says
                                // what to do rather than just what failed.
                                Notification::make()
                                    ->title('گفتگویی پیدا نشد')
                                    ->body('ربات را در بله باز کنید و یک بار /start بزنید، بعد دوباره امتحان کنید.')
                                    ->warning()
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            $first = $result['chats'][0];
                            $set('bale_chat_id', $first['id']);

                            Notification::make()
                                ->title('شناسه پیدا شد')
                                ->body($first['name'] . ' — ' . $first['id']
                                    . (count($result['chats']) > 1 ? ' (و ' . (count($result['chats']) - 1) . ' گفتگوی دیگر)' : ''))
                                ->success()
                                ->send();
                        })
                ),

            Forms\Components\Actions::make([
                Forms\Components\Actions\Action::make('sendTest')
                    ->label('ارسال پیام آزمایشی')
                    ->icon('heroicon-m-paper-airplane')
                    ->action(function (Forms\Get $get) {
                        $token = trim((string) $get('bale_bot_token'));
                        $chatId = trim((string) $get('bale_chat_id'));

                        if (blank($token) || blank($chatId)) {
                            Notification::make()->title('توکن و شناسه‌ی گفتگو لازم است.')->warning()->send();

                            return;
                        }

                        // Values straight from the form, so a setting can be
                        // proven before it is saved.
                        $sent = BaleNotifier::send(BaleMessage::test(), $chatId, $token);

                        $sent
                            ? Notification::make()->title('پیام آزمایشی فرستاده شد')->body('بله را باز کنید.')->success()->send()
                            : Notification::make()->title('ارسال نشد')->body('توکن، شناسه، یا دسترسی سرور به بله را بررسی کنید.')->danger()->send();
                    }),
            ])->columnSpanFull(),

            Forms\Components\Fieldset::make('کدام فرم‌ها خبر بدهند')
                ->columns(3)
                ->schema([
                    Forms\Components\Toggle::make('bale_notify_contact')->label('تماس با ما')->default(true),
                    Forms\Components\Toggle::make('bale_notify_quote')->label('استعلام و سفارش')->default(true),
                    Forms\Components\Toggle::make('bale_notify_pricing')->label('درخواست صفحه قیمت')->default(true),
                    Forms\Components\Toggle::make('bale_notify_festival')->label('سفارش‌های جشنواره')->default(true),
                ]),
        ];
    }

    /**
     * The Rubika messenger tab — mirrors baleFields() above.
     *
     * @return array<int, Forms\Components\Component>
     */
    protected function rubikaFields(): array
    {
        return [
            Forms\Components\Placeholder::make('rubika_help')
                ->hiddenLabel()
                ->columnSpanFull()
                ->content(new \Illuminate\Support\HtmlString(
                    '<div style="line-height:2">'
                    . '<strong>پیام‌های سایت را در روبیکا دریافت کنید.</strong><br>'
                    . '۱. در روبیکا به <code>@BotFather</code> پیام بدهید و با دستور <code>/newbot</code> یک ربات بسازید.<br>'
                    . '۲. توکنی که می‌دهد را پایین وارد کنید.<br>'
                    . '۳. ربات ساخته‌شده را پیدا کنید و به آن <code>/start</code> بزنید — تا این کار را نکنید، ربات اجازه ندارد به شما پیام بدهد.<br>'
                    . '۴. دکمه‌ی «یافتن خودکار شناسه» را بزنید، سپس «ارسال پیام آزمایشی».'
                    . '</div>'
                )),

            Forms\Components\Toggle::make('rubika_enabled')
                ->label('ارسال پیام به روبیکا فعال باشد')
                ->columnSpanFull()
                ->helperText('اگر خاموش باشد، هیچ پیامی فرستاده نمی‌شود ولی تنظیمات محفوظ می‌ماند.'),

            Forms\Components\TextInput::make('rubika_bot_token')
                ->label('توکن ربات')
                ->password()
                ->revealable()
                ->autocomplete(false)
                ->columnSpanFull()
                ->helperText('توکنی که BotFather در روبیکا می‌دهد — مثل رمز عبور با آن رفتار کنید.')
                ->suffixAction(
                    Forms\Components\Actions\Action::make('verifyRubikaToken')
                        ->label('بررسی توکن')
                        ->icon('heroicon-m-check-badge')
                        ->action(function (Forms\Get $get) {
                            $token = trim((string) $get('rubika_bot_token'));

                            if (blank($token)) {
                                Notification::make()->title('اول توکن را وارد کنید.')->warning()->send();

                                return;
                            }

                            $result = RubikaNotifier::verifyToken($token);

                            if ($result['ok']) {
                                Notification::make()
                                    ->title('توکن معتبر است')
                                    ->body('ربات: ' . ($result['name'] ?? '—') . (filled($result['username'] ?? null) ? ' (@' . $result['username'] . ')' : ''))
                                    ->success()
                                    ->send();

                                return;
                            }

                            Notification::make()->title('توکن پذیرفته نشد')->body($result['error'] ?? '')->danger()->send();
                        })
                ),

            Forms\Components\TextInput::make('rubika_chat_id')
                ->label('شناسه‌ی گفتگو (chat id)')
                ->columnSpanFull()
                ->helperText('رشته‌ای که مشخص می‌کند پیام به کدام گفتگو برود (چیزی شبیه b0...). با دکمه‌ی روبه‌رو خودکار پیدا می‌شود.')
                ->suffixAction(
                    Forms\Components\Actions\Action::make('discoverRubikaChat')
                        ->label('یافتن خودکار شناسه')
                        ->icon('heroicon-m-magnifying-glass')
                        ->action(function (Forms\Get $get, Forms\Set $set) {
                            $token = trim((string) $get('rubika_bot_token'));

                            if (blank($token)) {
                                Notification::make()->title('اول توکن را وارد کنید.')->warning()->send();

                                return;
                            }

                            $result = RubikaNotifier::discoverChats($token);

                            if (! $result['ok']) {
                                Notification::make()->title('خطا در ارتباط با روبیکا')->body($result['error'] ?? '')->danger()->send();

                                return;
                            }

                            if (empty($result['chats'])) {
                                Notification::make()
                                    ->title('گفتگویی پیدا نشد')
                                    ->body('ربات را در روبیکا باز کنید و یک بار /start بزنید، بعد دوباره امتحان کنید.')
                                    ->warning()
                                    ->persistent()
                                    ->send();

                                return;
                            }

                            $first = $result['chats'][0];
                            $set('rubika_chat_id', $first['id']);

                            Notification::make()
                                ->title('شناسه پیدا شد')
                                ->body($first['name'] . ' — ' . $first['id']
                                    . (count($result['chats']) > 1 ? ' (و ' . (count($result['chats']) - 1) . ' گفتگوی دیگر)' : ''))
                                ->success()
                                ->send();
                        })
                ),

            Forms\Components\Actions::make([
                Forms\Components\Actions\Action::make('sendRubikaTest')
                    ->label('ارسال پیام آزمایشی')
                    ->icon('heroicon-m-paper-airplane')
                    ->action(function (Forms\Get $get) {
                        $token = trim((string) $get('rubika_bot_token'));
                        $chatId = trim((string) $get('rubika_chat_id'));

                        if (blank($token) || blank($chatId)) {
                            Notification::make()->title('توکن و شناسه‌ی گفتگو لازم است.')->warning()->send();

                            return;
                        }

                        $sent = RubikaNotifier::send(RubikaMessage::test(), $chatId, $token);

                        $sent
                            ? Notification::make()->title('پیام آزمایشی فرستاده شد')->body('روبیکا را باز کنید.')->success()->send()
                            : Notification::make()->title('ارسال نشد')->body('توکن، شناسه، یا دسترسی سرور به روبیکا را بررسی کنید.')->danger()->send();
                    }),
            ])->columnSpanFull(),

            Forms\Components\Fieldset::make('کدام فرم‌ها خبر بدهند')
                ->columns(3)
                ->schema([
                    Forms\Components\Toggle::make('rubika_notify_contact')->label('تماس با ما')->default(true),
                    Forms\Components\Toggle::make('rubika_notify_quote')->label('استعلام و سفارش')->default(true),
                    Forms\Components\Toggle::make('rubika_notify_pricing')->label('درخواست صفحه قیمت')->default(true),
                ]),
        ];
    }

    /** Build a fieldset with one input per locale for a translatable setting. */
    protected function localized(string $key, string $label, string $type = 'text'): Forms\Components\Fieldset
    {
        $fields = [];

        // Disabled languages get no input; save() keeps their stored values.
        foreach (Locales::enabled() as $code => $info) {
            $component = $type === 'textarea'
                ? Forms\Components\Textarea::make("{$key}.{$code}")->rows(2)
                : Forms\Components\TextInput::make("{$key}.{$code}");

            $fields[] = $component
                ->label($label . ' — ' . $info['name'])
                // merge: without it this call replaced the NO_AUTOFILL
                // attributes set in boot() — on exactly the localized fields,
                // cta_pricing_label among them, where autofill did the damage.
                ->extraInputAttributes(['dir' => $info['dir']], merge: true);
        }

        return Forms\Components\Fieldset::make($label)
            ->schema($fields)
            ->columns(2);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $stored = SiteSettings::all();

        foreach ($state as $key => $value) {
            $translatable = in_array($key, self::TRANSLATABLE, true);

            // The form only holds the enabled languages. Merging onto what is
            // stored keeps the text of a disabled language, so switching it
            // back on later brings its content back instead of blanks.
            if ($translatable && is_array($value) && is_array($stored[$key] ?? null)) {
                $value = array_merge($stored[$key], $value);
            }
            SiteSettings::set($key, $value, 'general', $translatable);
        }

        SiteSettings::flush();

        Notification::make()
            ->title('تنظیمات با موفقیت ذخیره شد')
            ->success()
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            \Filament\Actions\Action::make('save')
                ->label('ذخیره تغییرات')
                ->submit('save')
                ->icon('heroicon-o-check'),
        ];
    }
}
