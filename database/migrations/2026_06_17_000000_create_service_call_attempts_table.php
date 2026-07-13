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
        Schema::create('service_call_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('mras_user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at');
            $table->unsignedTinyInteger('attempt');
            $table->boolean('is_final')->default(false);
            $table->string('call_result');
            $table->foreignId('category_id')
                ->constrained()
                ->restrictOnDelete();
            $table->date('call_back_or_schedule_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(['service_id', 'attempt']);
            $table->index(['service_id', 'is_final']);
            $table->index(['call_result', 'category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_call_attempts');
    }
};
