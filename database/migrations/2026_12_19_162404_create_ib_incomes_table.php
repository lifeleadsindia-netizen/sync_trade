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
        if (! Schema::hasTable('ib_incomes')) {
            Schema::create('ib_incomes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('staking_id')->nullable()->index();
                $table->string('memberid')->index();
                $table->unsignedInteger('level')->default(1);
                $table->string('level_id')->index();
                $table->string('name')->nullable();
                $table->decimal('package', 12, 2)->default(0.00);
                $table->decimal('ib_pool', 12, 4)->default(0.0000);
                $table->decimal('rate', 8, 2)->default(0.00);
                $table->decimal('amount', 12, 4)->default(0.0000);
                $table->enum('status', ['Paid', 'Unpaid', 'Flushed'])->default('Paid')->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ib_incomes');
    }
};
