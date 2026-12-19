<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_goods_returns', function (Blueprint $table) {
            $table->decimal('subtotal', 13, 6)->default(0)->after('quantity');
            $table->decimal('tax', 13, 6)->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_goods_returns', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'tax']);
        });
    }
};
