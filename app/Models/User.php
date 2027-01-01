<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLES = [
        'owner'   => 'Owner: everything, including billing, website settings, adding schools and people',
        'manager' => 'Manager: sees everything, billing too, switches features and edits the website',
        'viewer'  => 'Viewer: looks only, without billing or the website',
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

    public function canSeeMoney(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }

    public function canEditSite(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }

    public function canSwitch(): bool
    {
        return in_array($this->role, ['owner', 'manager'], true);
    }
}
