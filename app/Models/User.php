<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use \stdClass;
use Tymon\JWTAuth\Contracts\JWTSubject;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Permission;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable implements JWTSubject
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }
    public function getJWTCustomClaims()
    {
        return [];
    }

    public function info($id)
    {
        return Self::where('id', $id)->first();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(UserPhotos::class)->orderBy('is_primary', 'desc');
    }
    public function coachRatingsGiven()
    {
        return $this->hasMany(CoachRating::class, 'user_id');
    }

    public function ratingsReceived()
    {
        return $this->hasMany(CoachRating::class, 'coach_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class)->where('action', 'like');
    }
    public function dislikes(): HasMany
    {
        return $this->hasMany(Like::class)->where('action', 'dislike');
    }
    public function laters(): HasMany
    {
        return $this->hasMany(Like::class)->where('action', 'later');
    }
    public function coach()
    {
        return $this->hasOne(Coach::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions', 'user_id', 'permission_id');
    }

    public function hasPermission($permission)
    {

        return $this->permissions->contains('action', $permission);
    }

    public function hasRole($roleId)
    {

        return $this->role_id === $roleId;
    }
}
