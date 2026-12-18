<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Relative extends Model
{
    /**
     * 一括代入を許可する属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'relationship',
    ];

    /**
     * この親族が所属する家族を取得する
     *
     * 引数: なし
     * 戻り値: BelongsTo<User, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
