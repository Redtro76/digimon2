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
        Schema::table('services', function (Blueprint $table) {
            if (! Schema::hasColumn('services', 'dealer_id')) {
                $table->foreignId('dealer_id')
                    ->nullable()
                    ->constrained()
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('services', 'assigned_mras_id')) {
                $table->foreignId('assigned_mras_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('services', 'assigned_date')) {
                $table->dateTime('assigned_date')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'assigned_date')) {
                $table->dropColumn('assigned_date');
            }

            if (Schema::hasColumn('services', 'assigned_mras_id')) {
                $table->dropConstrainedForeignId('assigned_mras_id');
            }

            if (Schema::hasColumn('services', 'dealer_id')) {
                $table->dropConstrainedForeignId('dealer_id');
            }
        });
    }
};
