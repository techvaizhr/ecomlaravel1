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
        if (!Schema::hasTable('fund_transactions')) {
            Schema::create('fund_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('direction'); // 'in' or 'out'
                $table->string('source')->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_transactions');
    }
};
