<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            $orderColumns = [
                'consignment_id' => fn (Blueprint $t) => $t->string('consignment_id')->nullable(),
                'coupon_code' => fn (Blueprint $t) => $t->string('coupon_code')->nullable(),
                'ip_address' => fn (Blueprint $t) => $t->string('ip_address', 64)->nullable(),
                'admin_note' => fn (Blueprint $t) => $t->text('admin_note')->nullable(),
                'user_id' => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable(),
                'note' => fn (Blueprint $t) => $t->text('note')->nullable(),
                'payment_status' => fn (Blueprint $t) => $t->string('payment_status')->nullable(),
                'payment_gateway' => fn (Blueprint $t) => $t->string('payment_gateway')->nullable(),
                'advance_amount' => fn (Blueprint $t) => $t->decimal('advance_amount', 10, 2)->default(0),
                'order_note' => fn (Blueprint $t) => $t->text('order_note')->nullable(),
            ];

            Schema::table('orders', function (Blueprint $table) use ($orderColumns) {
                foreach ($orderColumns as $name => $definition) {
                    if (!Schema::hasColumn('orders', $name)) {
                        $definition($table);
                    }
                }
            });
        }

        if (Schema::hasTable('order_details')) {
            $detailColumns = [
                'product_discount' => fn (Blueprint $t) => $t->decimal('product_discount', 10, 2)->default(0),
                'product_size' => fn (Blueprint $t) => $t->string('product_size')->nullable(),
                'variant_price_id' => fn (Blueprint $t) => $t->unsignedBigInteger('variant_price_id')->nullable(),
                'product_color' => fn (Blueprint $t) => $t->string('product_color')->nullable(),
            ];

            Schema::table('order_details', function (Blueprint $table) use ($detailColumns) {
                foreach ($detailColumns as $name => $definition) {
                    if (!Schema::hasColumn('order_details', $name)) {
                        $definition($table);
                    }
                }
            });
        }

        if (Schema::hasTable('customers') && !Schema::hasColumn('customers', 'forgot')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('forgot')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep columns intact on rollback
    }
};
