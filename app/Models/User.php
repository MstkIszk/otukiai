<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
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
        ];
    }
    /**
     * このユーザーに紐づく親族一覧を取得する
     *
     * 引数: なし
     * 戻り値: HasMany<Relative, $this>
     */
    public function relatives(): HasMany
    {
        return $this->hasMany(Relative::class);
    }

    /**
     * このユーザーに紐づく付き合い先一覧を取得する
     *
     * 引数: なし
     * 戻り値: HasMany<Counterparty, $this>
     */
    public function counterparties(): HasMany
    {
        return $this->hasMany(Counterparty::class);
    }    

    /**
     * このユーザーに紐づく家族イベント一覧を取得する
     *
     * 引数: なし
     * 戻り値: HasMany<FamilyEvent, $this>
     */
    public function familyEvents(): HasMany
    {
        return $this->hasMany(FamilyEvent::class);
    }
}
