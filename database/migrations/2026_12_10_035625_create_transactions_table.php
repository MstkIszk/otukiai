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
        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('counterparty_id')->constrained('counterparties')->cascadeOnDelete();
                $table->foreignId('family_event_id')->nullable()->constrained('family_events')->nullOnDelete();
                $table->date('transaction_date'); // “ú•t
                $table->string('direction'); // ‚¢‚½‚¾‚¢‚½ / ·‚µã‚°‚½ “™
                $table->string('occasion')->nullable(); // Š¥¥‘’Õ‚È‚Ç‚Ì–¼–Ú
                $table->integer('amount')->nullable()->default(0); // ‹àŠz
                $table->string('item')->nullable(); // •i•¨
                $table->text('memo')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
