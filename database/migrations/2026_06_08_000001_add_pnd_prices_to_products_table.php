<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedDecimal('pnd_price', 13, 6)->default(0)->after('selling_price');
            $table->unsignedDecimal('pnd_discount_price', 13, 6)->default(0)->after('pnd_price');
            $table->unsignedDecimal('pnd_no_return_price', 13, 6)->default(0)->after('pnd_discount_price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['pnd_price', 'pnd_discount_price', 'pnd_no_return_price']);
        });
    }
};
