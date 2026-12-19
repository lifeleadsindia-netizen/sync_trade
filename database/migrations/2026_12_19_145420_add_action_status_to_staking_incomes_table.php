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
        if (Schema::hasTable('staking_incomes')) {
            Schema::table('staking_incomes', function (Blueprint $table) {
                if (! Schema::hasColumn('staking_incomes', 'action_status')) {
                    $table->enum('action_status', ['Pending', 'Submitted'])->default('Pending')->after('status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('staking_incomes')) {
            Schema::table('staking_incomes', function (Blueprint $table) {
                if (Schema::hasColumn('staking_incomes', 'action_status')) {
                    $table->dropColumn('action_status');
                }
            });
        }
    }
};
