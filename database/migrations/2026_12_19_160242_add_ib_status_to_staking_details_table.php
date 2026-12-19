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
        if (Schema::hasTable('staking_details') && ! Schema::hasColumn('staking_details', 'ib_status')) {
            Schema::table('staking_details', function (Blueprint $table) {
                $table->tinyInteger('ib_status')->default(0)->after('status');
            });

            DB::table('staking_details')->update(['ib_status' => 1]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('staking_details') && Schema::hasColumn('staking_details', 'ib_status')) {
            Schema::table('staking_details', function (Blueprint $table) {
                $table->dropColumn('ib_status');
            });
        }
    }
};
