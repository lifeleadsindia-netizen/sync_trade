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
        if (Schema::hasTable('member_details') && Schema::hasColumn('member_details', 'ib_status')) {
            Schema::table('member_details', function (Blueprint $table) {
                $table->enum('ib_status', ['Active', 'Deactive'])->default('Deactive')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('member_details') && Schema::hasColumn('member_details', 'ib_status')) {
            Schema::table('member_details', function (Blueprint $table) {
                $table->enum('ib_status', ['Active', 'Deactive'])->default('Active')->change();
            });
        }
    }
};
