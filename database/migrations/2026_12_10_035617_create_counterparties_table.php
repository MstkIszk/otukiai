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
        if (!Schema::hasTable('counterparties')) {
            Schema::create('counterparties', function (Blueprint $table) {
                $table->id();                                                  // 主キーID
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // 所有ユーザーID（users削除時に連動削除）
                $table->string('name', 100);                                   // 相手先名（必須）
                $table->string('name_kana', 100)->nullable();                  // ふりがな・カナ
                $table->string('category', 50)->nullable();                    // 区分・カテゴリ（親族、近所、知人など）
                $table->string('relationship', 50)->nullable();                // 続柄・間柄（いとこ、叔父、隣組など）
                $table->string('postal_code', 20)->nullable();                 // 郵便番号
                $table->string('prefecture', 20)->nullable();                  // 都道府県
                $table->string('city', 50)->nullable();                        // 市区町村
                $table->string('district', 100)->nullable();                   // 大字・町名
                $table->string('street_address', 100)->nullable();             // 番地・建物名
                $table->string('phone1', 50)->nullable();                      // 電話番号1（メイン・自宅など）
                $table->string('phone2', 50)->nullable();                      // 電話番号2（携帯・職場など）
                $table->string('phone3', 50)->nullable();                      // 電話番号3（予備など）
                $table->string('email', 255)->nullable();                      // メールアドレス
                $table->text('memo')->nullable();                              // 備考・メモ
                $table->timestamps();                                          // 作成日時・更新日時（created_at / updated_at）
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counterparties');
    }
};
