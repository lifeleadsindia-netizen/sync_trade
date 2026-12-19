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
                if (! Schema::hasColumn('package_distributions', 'withdrawal_charge')) {
                    $table->decimal('withdrawal_charge', 5, 2)->default(0.00)->after('package_3_rate');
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
                if (Schema::hasColumn('package_distributions', 'withdrawal_charge')) {
                    $table->dropColumn('withdrawal_charge');
                }
            });
        }
    }
};
