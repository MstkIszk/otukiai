<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyEvent extends Model
{
    /**
     * 一括代入を許可する属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'event_type',
        'title',
        'event_date',
        'place',
        'memo',
    ];

    /**
     * 属性のキャスト定義
     *
     * 引数: なし
     * 戻り値: array<string, string>（カラム名 => キャスト型の連想配列）
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    /**
     * この家族イベントが所属するユーザー（家族）を取得する
     *
     * 引数: なし
     * 戻り値: BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}