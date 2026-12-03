<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'is_super_admin',
        'permissions',
        'avatar',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_super_admin' => 'boolean',
            'permissions' => 'array',
        ];
    }

    /**
     * Who may enter the Filament panel at all. What they see inside it is
     * decided per section — see App\Support\AdminPermissions.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_admin || $this->isSuperAdmin();
    }

    protected static function booted(): void
    {
        // A super admin who cannot log in is a contradiction; keep the two in step.
        static::saving(function (User $user) {
            if ($user->is_super_admin) {
                $user->is_admin = true;
            }
        });
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /** Whether this user may open a section (a key of AdminPermissions::SECTIONS). */
    public function hasPermission(string $key): bool
    {
        return $this->isSuperAdmin() || in_array($key, (array) $this->permissions, true);
    }

    /**
     * The picture Filament shows in the topbar user menu.
     *
     * Without the HasAvatar contract, Filament ignores the `avatar` column
     * entirely and always draws generated initials — which is why uploading a
     * picture appeared to do nothing. Returning null here is fine: Filament
     * falls back to the initials on its own.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        if (blank($this->avatar)) {
            return null;
        }

        // Origin-relative, so the picture loads whichever host the panel is
        // opened on — the same reasoning as App\Filament\Support\ImagePreview.
        return parse_url(Storage::disk('public')->url($this->avatar), PHP_URL_PATH)
            ?: '/storage/' . ltrim($this->avatar, '/');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
