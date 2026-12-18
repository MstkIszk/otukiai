<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('counterparty_names')) {
            Schema::create('counterparty_names', function (Blueprint $table) {
                $table->id();                                                               // 主キーID
                $table->foreignId('counterparty_id')                                        // 親となる付き合い先ID（counterparties削除時に連動削除）
                    ->constrained('counterparties')
                    ->cascadeOnDelete();
                $table->string('name', 100);                                                // 名義・氏名（旧姓・連名・別名など）
                $table->string('name_kana', 100)->nullable();                               // ふりがな・カナ
                $table->string('role_type', 30)->default('current');                        // 名義種別（current: 現在 / previous: 前回・旧姓 / proxy: 代理人 / alias: 別名など）
                $table->boolean('is_primary')->default(false);                              // 主名義フラグ（true: 主名義、false: 副・関連名義）
            
                // 個別に異なる場合のみ入力する連絡先・住所（空の場合は親 Counterparty 側を参照）
                $table->string('phone1', 50)->nullable();                                   // 個別電話番号1（メイン・携帯など）
                $table->string('phone2', 50)->nullable();                                   // 個別電話番号2
                $table->string('phone3', 50)->nullable();                                   // 個別電話番号3
                $table->string('postal_code', 20)->nullable();                              // 個別郵便番号
                $table->string('prefecture', 20)->nullable();                               // 個別都道府県
                $table->string('city', 50)->nullable();                                     // 個別市区町村
                $table->string('district', 100)->nullable();                                // 個別大字・町名
                $table->string('street_address', 100)->nullable();                          // 個別番地・建物名
            
                $table->string('note')->nullable();                                         // 備考・メモ
                $table->timestamps();                                                       // 作成日時・更新日時（created_at / updated_at）
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counterparty_names');
    }
};
