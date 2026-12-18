<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounterpartyName extends Model
{
    /**
     * 一括代入を許可する属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'counterparty_id',
        'name',
        'name_kana',
        'role_type',
        'is_primary',
        'phone1',
        'phone2',
        'phone3',
        'postal_code',
        'prefecture',
        'city',
        'district',
        'street_address',
        'note',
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
            'is_primary' => 'boolean',
        ];
    }

    /**
     * この名義が紐づく親の付き合い先を取得する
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
     * 有効な電話番号を取得する（個別指定があれば優先し、なければ親 Counterparty の電話番号を参照）
     *
     * 引数: なし
     * 戻り値: ?string（電話番号文字列。どちらも未設定の場合は null）
     */
    public function getEffectivePhoneAttribute(): ?string
    {
        return $this->phone1 ?: $this->counterparty?->phone1;
    }

    /**
     * 有効な結合住所を取得する（個別住所があれば優先し、なければ親 Counterparty の住所を参照）
     *
     * 引数: なし
     * 戻り値: string（結合した住所文字列。未設定の場合は空文字）
     */
    public function getEffectiveFullAddressAttribute(): string
    {
        $source = $this->prefecture || $this->city || $this->district || $this->street_address
            ? $this
            : $this->counterparty;

        if (!$source) {
            return '';
        }

        return implode('', array_filter([
            $source->prefecture ?? null,
            $source->city ?? null,
            $source->district ?? null,
            $source->street_address ?? null,
        ]));
    }
}
