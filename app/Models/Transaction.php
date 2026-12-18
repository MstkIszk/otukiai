<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    /**
     * 一括代入を許可する属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'counterparty_id',
        'family_event_id',
        'transaction_date',
        'direction',
        'occasion',
        'amount',
        'item',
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
            'transaction_date' => 'date',
            'amount' => 'integer',
        ];
    }

    /**
     * このやり取り（取引）の対象となる付き合い先を取得する
     *
     * 引数: なし
     * 戻り値: BelongsTo（Counterparty モデルのリレーション）
     *
     * @return BelongsTo<Counterparty, $this>
     */
    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(Counterparty::class);
    }

    /**
     * このやり取り（取引）の対象となる家族イベントを取得する
     *
     * 引数: なし
     * 戻り値: BelongsTo（FamilyEvent モデルのリレーション）
     *
     * @return BelongsTo<FamilyEvent, $this>
     */
    public function familyEvent(): BelongsTo
    {
        return $this->belongsTo(FamilyEvent::class, 'family_event_id');
    }
}