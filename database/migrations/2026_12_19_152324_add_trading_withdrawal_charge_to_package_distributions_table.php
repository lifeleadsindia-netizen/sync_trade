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
        if (Schema::hasTable('package_distributions')) {
            Schema::table('package_distributions', function (Blueprint $table) {
                if (! Schema::hasColumn('package_distributions', 'trading_withdrawal_charge')) {
                    $table->decimal('trading_withdrawal_charge', 5, 2)->default(0.00)->after('withdrawal_charge');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('package_distributions')) {
            Schema::table('package_distributions', function (Blueprint $table) {
                if (Schema::hasColumn('package_distributions', 'trading_withdrawal_charge')) {
                    $table->dropColumn('trading_withdrawal_charge');
                }
            });
        }
    }
};
