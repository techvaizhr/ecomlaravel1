<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('general_settings')) {
            return;
        }

        $columns = [
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
            'hot_deal_end_date' => fn (Blueprint $t) => $t->string('hot_deal_end_date')->nullable(),
            'flash_sale_end_date' => fn (Blueprint $t) => $t->string('flash_sale_end_date')->nullable(),
            'top_headline' => fn (Blueprint $t) => $t->text('top_headline')->nullable(),
            'checkout_note' => fn (Blueprint $t) => $t->text('checkout_note')->nullable(),
            'order_policy' => fn (Blueprint $t) => $t->text('order_policy')->nullable(),
            'show_all_products' => fn (Blueprint $t) => $t->tinyInteger('show_all_products')->default(1),
            'show_category_wise_products' => fn (Blueprint $t) => $t->tinyInteger('show_category_wise_products')->default(1),
            'demo_mode' => fn (Blueprint $t) => $t->tinyInteger('demo_mode')->default(0),
            'og_baner' => fn (Blueprint $t) => $t->string('og_baner')->nullable(),
            'fraud_api_key' => fn (Blueprint $t) => $t->string('fraud_api_key')->nullable(),
            'fraud_secret_key' => fn (Blueprint $t) => $t->string('fraud_secret_key')->nullable(),
            'facebook_page_username' => fn (Blueprint $t) => $t->string('facebook_page_username')->nullable(),
            'primary_color' => fn (Blueprint $t) => $t->string('primary_color')->nullable(),
            'secodery_color' => fn (Blueprint $t) => $t->string('secodery_color')->nullable(),
            'footer_color' => fn (Blueprint $t) => $t->string('footer_color')->nullable(),
            'copyright_color' => fn (Blueprint $t) => $t->string('copyright_color')->nullable(),
            'order_limit_time' => fn (Blueprint $t) => $t->integer('order_limit_time')->nullable(),
            'order_limit_qty' => fn (Blueprint $t) => $t->integer('order_limit_qty')->nullable(),
        ];

        Schema::table('general_settings', function (Blueprint $table) use ($columns) {
            foreach ($columns as $name => $definition) {
                if (!Schema::hasColumn('general_settings', $name)) {
                    $definition($table);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep columns intact on rollback
    }
};
