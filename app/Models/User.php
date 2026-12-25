<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = [
        'owner'   => 'Owner: everything, including adding schools and people',
        'manager' => 'Manager: sees everything and switches features',
        'viewer'  => 'Viewer: looks only',
    ];

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'last_login_at' => 'datetime'];
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function canSwitch(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }
}
