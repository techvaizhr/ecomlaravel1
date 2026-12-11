<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courierapis') && !Schema::hasColumn('courierapis', 'status')) {
            Schema::table('courierapis', function (Blueprint $table) {
                $table->tinyInteger('status')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Keep column intact on rollback
    }
};
