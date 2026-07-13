<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('service_call_attempts', function (Blueprint $table) {
            $table->dateTime('start_call_date')->nullable()->after('attempt');
            $table->dateTime('end_call_date')->nullable()->after('start_call_date');
        });

        DB::table('service_call_attempts')->update([
            'start_call_date' => DB::raw('started_at'),
            'end_call_date' => DB::raw('ended_at'),
        ]);

        Schema::table('service_call_attempts', function (Blueprint $table) {
            $table->dateTime('started_at')->nullable()->change();
            $table->dateTime('ended_at')->nullable()->change();
            $table->string('call_result')->nullable()->change();
            $table->unsignedBigInteger('category_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_call_attempts', function (Blueprint $table) {
            $table->dropColumn(['start_call_date', 'end_call_date']);
        });

        Schema::table('service_call_attempts', function (Blueprint $table) {
            $table->dateTime('started_at')->nullable(false)->change();
            $table->dateTime('ended_at')->nullable(false)->change();
            $table->string('call_result')->nullable(false)->change();
            $table->unsignedBigInteger('category_id')->nullable(false)->change();
        });
    }
};
