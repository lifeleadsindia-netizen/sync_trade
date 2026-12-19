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
        if (Schema::hasTable('member_details')) {
            Schema::table('member_details', function (Blueprint $table) {
                if (! Schema::hasColumn('member_details', 'ib_status')) {
                    $table->enum('ib_status', ['Active', 'Deactive'])->default('Active')->after('status');
                }
                if (! Schema::hasColumn('member_details', 'deposit_status')) {
                    $table->enum('deposit_status', ['Active', 'Deactive'])->default('Active')->after('ib_status');
                }
                if (! Schema::hasColumn('member_details', 'package_status')) {
                    $table->enum('package_status', ['Active', 'Deactive'])->default('Active')->after('deposit_status');
                }
                if (! Schema::hasColumn('member_details', 'withdrawal_status')) {
                    $table->enum('withdrawal_status', ['Active', 'Deactive'])->default('Active')->after('package_status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('member_details')) {
            Schema::table('member_details', function (Blueprint $table) {
                $columnsToDrop = [];
                foreach (['ib_status', 'deposit_status', 'package_status', 'withdrawal_status'] as $column) {
                    if (Schema::hasColumn('member_details', $column)) {
                        $columnsToDrop[] = $column;
                    }
                }
                if (! empty($columnsToDrop)) {
                    $table->dropColumn($columnsToDrop);
                }
            });
        }
    }
};
