<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * family_events ?????????
     *
     * ??: ??
     * ???: void
     */
    public function up(): void
    {
        Schema::create('family_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 50); // ?: ???, ??, ??, ???, ???
            $table->string('title', 150); // ???????????
            $table->date('event_date'); // ??????
            $table->string('place', 150)->nullable(); // ??????????
            $table->text('memo')->nullable(); // ?????
            $table->timestamps();

            $table->index(['user_id', 'event_date']);
        });
    }

    /**
     * family_events ?????????
     *
     * ??: ??
     * ???: void
     */
    public function down(): void
    {
        Schema::dropIfExists('family_events');
    }
};
