<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'users';
    public $timestamps = false;
    protected $fillable = ['nama', 'email', 'password', 'role_id', 'status', 'last_login'];
    protected $hidden = ['password'];
    protected $casts = ['password' => 'hashed', 'last_login' => 'datetime'];

    // Tabel users tidak punya kolom remember_token.
    public function getRememberTokenName()
    {
        return '';
    }

    public function role() { return $this->belongsTo(Role::class, 'role_id'); }
    public function member() { return $this->hasOne(Member::class, 'user_id'); }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->role, $roles, true);
    }
}
