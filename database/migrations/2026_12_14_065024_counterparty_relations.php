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
        if (!Schema::hasTable('counterparty_relations')) {
            Schema::create('counterparty_relations', function (Blueprint $table) {
                $table->id();                                                               // 主キーID
                $table->foreignId('counterparty_id')                                        // 基準となる付き合い先ID
                    ->constrained('counterparties')
                    ->cascadeOnDelete();
                $table->foreignId('related_counterparty_id')                                // 結び付ける既存付き合い先ID
                    ->constrained('counterparties')
                    ->cascadeOnDelete();
                $table->string('relation_type', 50)->nullable();                            // 関連種別（配偶者・親子・同居・別名・旧姓・代理など）
                $table->string('note', 255)->nullable();                                     // 補足メモ
                $table->timestamps();                                                       // 作成日時・更新日時
            
                // 同一相手先への重複紐づけ防止
                $table->unique(['counterparty_id', 'related_counterparty_id'], 'cp_rel_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counterparty_relations');
    }
};
