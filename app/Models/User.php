<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Laravel\Lumen\Auth\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Model implements AuthenticatableContract, AuthorizableContract, JWTSubject
{
    use Authenticatable, Authorizable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password'];

    // JWT: identitas user yang disimpan di klaim "sub" pada token
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    // JWT: klaim tambahan (kosong)
    public function getJWTCustomClaims()
    {
        return [];
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isEditor()
    {
        return $this->role === 'editor';
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    // Satu User punya banyak Comment
    public function comments()
    {
        return $this->hasMany(OrderComment::class);
    }

    // Satu User punya satu Profile (one to one)
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }
}
