<?php

namespace App\Models;

use App\Support\Avatar;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function boards()
    {
        return $this->belongsToMany(Board::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function assignedCards()
    {
        return $this->belongsToMany(Card::class, 'card_user')->wherePivot('role', 'developer')->withTimestamps();
    }

    public function testedCards()
    {
        return $this->belongsToMany(Card::class, 'card_user')->wherePivot('role', 'tester')->withTimestamps();
    }

    public function canCreateBoards(): bool
    {
        // Todo usuario autenticado pode criar quadros e vira admin do criado.
        return true;
    }

    public function hasAvatar(): bool
    {
        return filled($this->avatar_path);
    }

    public function avatarUrl(int $size = 64): string
    {
        if ($this->hasAvatar()) {
            return Storage::disk('public')->url('avatars/' . $this->avatar_path);
        }

        return '';
    }

    public function initials(): string
    {
        return Avatar::initials($this->name);
    }
}