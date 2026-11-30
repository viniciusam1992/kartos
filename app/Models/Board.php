<?php

namespace App\Models;

use App\Enums\BoardPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Board extends Model
{
    protected $fillable = [
        'name',
        'description',
        'wallpaper',
        'wallpaper_image_path',
        'wallpaper_is_dark',
    ];

    protected function casts(): array
    {
        return [
            'wallpaper_is_dark' => 'boolean',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function columns(): HasMany
    {
        return $this->hasMany(Column::class)->orderBy('position');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function systems(): HasMany
    {
        return $this->hasMany(System::class)->orderBy('name');
    }

    public function priorities(): HasMany
    {
        return $this->hasMany(Priority::class)->orderBy('sort')->orderBy('name');
    }

    public function types(): HasMany
    {
        return $this->hasMany(Type::class)->orderBy('name');
    }

    public function cards(): HasMany
    {
        return $this->hasManyThrough(Card::class, Column::class);
    }

    public function wallpaperImageUrl(): ?string
    {
        return $this->wallpaper_image_path
            ? Storage::disk('public')->url($this->wallpaper_image_path)
            : null;
    }

    public function memberPermissions()
    {
        return $this->hasMany(BoardMemberPermission::class);
    }

    public function isMember(User $user): bool
    {
        return $this->users()->where('user_id', $user->id)->exists();
    }

    /**
     * Cache por request: a view do board chama isAdmin() uma vez por cartao,
     * e cada chamada sem cache era uma query nova (~45 por acao, incluindo
     * abrir e fechar qualquer modal). O modelo e re-hidratado a cada request
     * do Livewire, entao o cache nunca fica velho entre requests.
     *
     * @var array<int, bool>
     */
    private array $adminMemo = [];

    public function isAdmin(User $user): bool
    {
        return $this->adminMemo[$user->id] ??= $this->users()
            ->where('user_id', $user->id)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    /**
     * Whether a user can perform the given permission on this board.
     */
    public function userCan(User $user, BoardPermission $permission): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        if (! $this->isMember($user)) {
            return false;
        }

        if ($permission === BoardPermission::MANAGE_MEMBERS
            || $permission === BoardPermission::MANAGE_PERMISSIONS
            || $permission === BoardPermission::DELETE_BOARD) {
            return false;
        }

        return $this->memberPermissions()
            ->where('user_id', $user->id)
            ->where('permission', $permission->value)
            ->exists();
    }

    /**
     * Permissions granted to a user on this board.
     *
     * @return array<int, string>
     */
    public function permissionsFor(User $user): array
    {
        if ($this->isAdmin($user)) {
            return array_map(fn (BoardPermission $p) => $p->value, BoardPermission::adminPermissions());
        }

        return $this->memberPermissions()
            ->where('user_id', $user->id)
            ->pluck('permission')
            ->all();
    }
}