<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'ratting')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE reviews ALTER COLUMN ratting TYPE numeric(3,1) USING NULLIF(trim(ratting), '')::numeric");
            } else {
                Schema::table('reviews', function (Blueprint $table) {
                    $table->decimal('ratting', 3, 1)->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reviews') && Schema::hasColumn('reviews', 'ratting')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->string('ratting')->nullable()->change();
            });
        }
    }
};
