<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_goods_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->string('item_type');
            $table->unsignedBigInteger('item_id');
            $table->string('variation_names')->nullable();
            $table->string('sku')->nullable();
            $table->string('dn_no')->unique();
            $table->string('cn_no')->nullable();
            $table->timestamp('date');
            $table->decimal('price', 13, 6)->default(0);
            $table->bigInteger('quantity')->default(1);
            $table->decimal('amount', 13, 6)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_goods_returns');
    }
};
