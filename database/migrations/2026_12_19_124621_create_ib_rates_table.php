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
        if (! Schema::hasTable('ib_rates')) {
            Schema::create('ib_rates', function (Blueprint $table) {
                $table->id();
                for ($i = 1; $i <= 10; $i++) {
                    $table->decimal("level_{$i}", 8, 2)->default(0.00);
                }
                $table->timestamps();
            });

            $seedRow = [
                'id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            for ($i = 1; $i <= 10; $i++) {
                $seedRow["level_{$i}"] = 0.00;
            }

            DB::table('ib_rates')->insert($seedRow);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ib_rates');
    }
};
