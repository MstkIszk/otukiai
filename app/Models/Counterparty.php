<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counterparty extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'name_kana',
        'category',
        'postal_code',
        'prefecture',
        'city',
        'district',
        'street_address',
        'phone1',
        'phone2',
        'phone3',
        'email',
        'memo',
    ];

    /**
     * この付き合い先が所属するユーザーを取得する
     *
     * 引数: なし
     * 戻り値: BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * この付き合い先に紐づく名義一覧を取得する
     *
     * 引数: なし
     * 戻り値: HasMany<CounterpartyName, $this>
     */
    public function relations(): HasMany
    {
        return $this->hasMany(CounterpartyRelation::class, 'counterparty_id');
    }

    /**
     * この付き合い先に紐づくやり取り履歴を取得する
     *
     * 引数: なし
     * 戻り値: HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * 県・市町村・地名・番地を結合した住所文字列を取得する
     *
     * 引数: なし
     * 戻り値: string
     */
    public function getFullAddressAttribute(): string
    {
        return implode('', array_filter([
            $this->prefecture,
            $this->city,
            $this->district,
            $this->street_address,
        ]));
    }
}
