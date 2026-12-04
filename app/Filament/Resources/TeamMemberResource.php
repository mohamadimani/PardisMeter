<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamMemberResource\Pages;
use App\Filament\Support\ImagePreview;
use App\Filament\Support\Upload;
use App\Models\SocialLink;
use App\Models\TeamMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Concerns\Translatable;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeamMemberResource extends Resource
{
    /** Legacy module retained for historical records; hidden until it is redesigned for Pardis Meter. */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    use \App\Filament\Concerns\RequiresSectionPermission;

    use Translatable;

    protected static ?string $model = TeamMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return 'عضو تیم';
    }

    public static function getPluralModelLabel(): string
    {
        return 'اعضای تیم';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('معرفی')
                            ->columns(2)
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('نام و نام خانوادگی')
                                    ->required()
                                    ->maxLength(255)
                                    ->helperText('برای زبان‌های دیگر هم می‌توانید نام را با حروف همان زبان بنویسید؛ اگر خالی بماند، نام فارسی نمایش داده می‌شود.'),

                                Forms\Components\TextInput::make('role')
                                    ->label('سمت')
                                    ->maxLength(255)
                                    ->helperText('مثلا: مدیر پروژه، توسعه‌دهنده‌ی بک‌اند، طراح UI/UX'),

                                Forms\Components\Textarea::make('bio')
                                    ->label('درباره‌ی این فرد')
                                    ->rows(4)
                                    ->maxLength(500)
                                    ->helperText('دو سه جمله که مشتری باید بداند: در پروژه چه کاری انجام می‌دهد و چه سابقه‌ای دارد. حداکثر ۵۰۰ کاراکتر.')
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('تخصص‌ها')
                            ->columns(3)
                            ->schema([
                                Forms\Components\TagsInput::make('skills')
                                    ->label('مهارت‌ها و تخصص‌ها')
                                    ->placeholder('بنویسید و Enter بزنید')
                                    ->helperText('مثلا: Laravel، طراحی رابط کاربری، سئو. در همه‌ی زبان‌ها یکسان نمایش داده می‌شود.')
                                    ->reorderable()
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('experience_years')
                                    ->label('سال‌های تجربه')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(60)
                                    ->suffix('سال'),
                            ]),

                        Forms\Components\Section::make('راه‌های ارتباطی و شبکه‌های اجتماعی')
                            ->description('اختیاری. برای ایمیل و تلفن فقط خود آدرس یا شماره را بنویسید.')
                            ->schema([
                                Forms\Components\Repeater::make('links')
                                    ->hiddenLabel()
                                    ->columns(2)
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->addActionLabel('افزودن لینک')
                                    ->schema([
                                        Forms\Components\Select::make('platform')
                                            ->label('پلتفرم')
                                            ->options(SocialLink::PLATFORMS)
                                            ->required()
                                            ->searchable()
                                            ->live(),

                                        Forms\Components\TextInput::make('url')
                                            ->label('آدرس')
                                            ->required()
                                            ->maxLength(255)
                                            ->placeholder(fn (Forms\Get $get) => match ($get('platform')) {
                                                'email' => 'name@example.com',
                                                'phone' => '09120000000',
                                                default => 'https://...',
                                            })
                                            ->rule(fn (Forms\Get $get) => match ($get('platform')) {
                                                'email' => 'email',
                                                'phone' => 'regex:/^[\d\s+\-()]+$/',
                                                default => 'url',
                                            }),
                                    ]),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('عکس')
                            ->schema([
                                ImagePreview::make('photo', 'عکس فعلی'),

                                Forms\Components\FileUpload::make('photo')
                                    ->label('عکس')
                                    ->image()
                                    ->directory('team')
                                    ->getUploadedFileNameForStorageUsing(Upload::normalizedName())
                                    ->imageEditor()
                                    ->imageEditorAspectRatios(['1:1', '4:5'])
                                    ->maxSize(2048)
                                    ->helperText('ترجیحاً عکس واقعی، مربعی یا عمودی (۴:۵). اگر عکسی نباشد، حرف اول نام نمایش داده می‌شود.')
                                    ->live(),
                            ]),

                        Forms\Components\Section::make('نمایش')
                            ->schema([
                                Forms\Components\Toggle::make('is_active')
                                    ->label('نمایش در سایت')
                                    ->default(true),

                                Forms\Components\TextInput::make('sort_order')
                                    ->label('ترتیب')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('عدد کمتر، جلوتر.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('photo')
                    ->label('عکس')
                    ->disk('public')
                    ->square(),

                // Resolved by hand: translatable columns are JSON maps and would
                // render as [object Object].
                Tables\Columns\TextColumn::make('name')
                    ->label('نام')
                    ->formatStateUsing(fn (TeamMember $record, $livewire) => $record->localized('name', $livewire->activeLocale ?? null))
                    ->description(fn (TeamMember $record, $livewire) => $record->localized('role', $livewire->activeLocale ?? null))
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('skills')
                    ->label('تخصص‌ها')
                    ->badge()
                    ->color('gray')
                    ->limitList(4)
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('experience_years')
                    ->label('تجربه')
                    ->suffix(' سال')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('فعال')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('ترتیب')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('هنوز عضوی اضافه نشده است')
            ->emptyStateDescription('تا وقتی عضو فعالی نباشد، بخش تیم در صفحه‌ی «درباره ما» نمایش داده نمی‌شود.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeamMembers::route('/'),
            'create' => Pages\CreateTeamMember::route('/create'),
            'edit' => Pages\EditTeamMember::route('/{record}/edit'),
        ];
    }
}
