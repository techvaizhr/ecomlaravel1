<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('blogs')) {
            Schema::create('blogs', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->nullable();
                $table->text('short_description')->nullable();
                $table->longText('description')->nullable();
                $table->string('image')->nullable();
                $table->unsignedInteger('views')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('complaints')) {
            Schema::create('complaints', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
                $table->string('image')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('full_name');
                $table->string('mobile')->nullable();
                $table->string('email')->nullable();
                $table->string('subject')->nullable();
                $table->text('details')->nullable();
                $table->string('status')->default('unread');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('type')->default('fixed');
                $table->decimal('value', 10, 2)->default(0);
                $table->decimal('min_purchase', 10, 2)->default(0);
                $table->date('valid_from')->nullable();
                $table->date('valid_to')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('digital_downloads')) {
            Schema::create('digital_downloads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->string('token')->nullable();
                $table->string('file_path')->nullable();
                $table->integer('remaining_downloads')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('flavors')) {
            Schema::create('flavors', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('incomplete_orders')) {
            Schema::create('incomplete_orders', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->json('items')->nullable();
                $table->string('product_image')->nullable();
                $table->string('product_link')->nullable();
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('popups')) {
            Schema::create('popups', function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
                $table->text('description')->nullable();
                $table->string('offer_end_text')->nullable();
                $table->string('btn_text')->nullable();
                $table->string('link')->nullable();
                $table->string('image')->nullable();
                $table->tinyInteger('status')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('product_variant_prices')) {
            Schema::create('product_variant_prices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('color_id')->nullable();
                $table->unsignedBigInteger('size_id')->nullable();
                $table->decimal('price', 12, 2)->default(0);
                $table->integer('stock')->default(0);
                $table->string('sku')->nullable();
            });
        }

        if (!Schema::hasTable('purchase_items')) {
            Schema::create('purchase_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('purchase_id');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->unsignedBigInteger('variant_price_id')->nullable();
                $table->integer('qty')->default(0);
                $table->decimal('unit_cost', 15, 2)->default(0);
                $table->decimal('line_total', 15, 2)->default(0);
                $table->integer('returned_qty')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('opening_balance', 15, 2)->default(0);
                $table->decimal('current_due', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('supplier_payments')) {
            Schema::create('supplier_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('supplier_id');
                $table->unsignedBigInteger('purchase_id')->nullable();
                $table->decimal('amount', 15, 2)->default(0);
                $table->date('payment_date')->nullable();
                $table->string('method')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('fund_transaction_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('product_variant_prices');
        Schema::dropIfExists('popups');
        Schema::dropIfExists('incomplete_orders');
        Schema::dropIfExists('flavors');
        Schema::dropIfExists('digital_downloads');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('blogs');
    }
};
