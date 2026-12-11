<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            $columns = [
                'product_type' => fn (Blueprint $t) => $t->tinyInteger('product_type')->default(1),
                'subcategory_id' => fn (Blueprint $t) => $t->integer('subcategory_id')->nullable(),
                'childcategory_id' => fn (Blueprint $t) => $t->integer('childcategory_id')->nullable(),
                'advance_amount' => fn (Blueprint $t) => $t->integer('advance_amount')->nullable(),
                'ratting' => fn (Blueprint $t) => $t->decimal('ratting', 3, 2)->nullable(),
                'is_digital' => fn (Blueprint $t) => $t->tinyInteger('is_digital')->default(0),
                'digital_file' => fn (Blueprint $t) => $t->string('digital_file')->nullable(),
                'download_limit' => fn (Blueprint $t) => $t->integer('download_limit')->nullable(),
                'download_expire_days' => fn (Blueprint $t) => $t->integer('download_expire_days')->nullable(),
                'pro_unit' => fn (Blueprint $t) => $t->string('pro_unit')->nullable(),
                'pro_video' => fn (Blueprint $t) => $t->string('pro_video')->nullable(),
                'meta_title' => fn (Blueprint $t) => $t->string('meta_title')->nullable(),
                'meta_keywords' => fn (Blueprint $t) => $t->text('meta_keywords')->nullable(),
                'meta_image' => fn (Blueprint $t) => $t->string('meta_image')->nullable(),
                'flashsale' => fn (Blueprint $t) => $t->tinyInteger('flashsale')->default(0),
                'sold' => fn (Blueprint $t) => $t->integer('sold')->default(0),
                'note' => fn (Blueprint $t) => $t->text('note')->nullable(),
            ];

            Schema::table('products', function (Blueprint $table) use ($columns) {
                foreach ($columns as $name => $definition) {
                    if (!Schema::hasColumn('products', $name)) {
                        $definition($table);
                    }
                }
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'order_status')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement(
                    "ALTER TABLE orders ALTER COLUMN order_status TYPE INTEGER USING CASE WHEN TRIM(order_status::text) ~ '^[0-9]+$' THEN TRIM(order_status::text)::integer ELSE NULL END"
                );
            }
        }
    }

    public function down(): void
    {
        // Keep schema columns intact on rollback
    }
};
