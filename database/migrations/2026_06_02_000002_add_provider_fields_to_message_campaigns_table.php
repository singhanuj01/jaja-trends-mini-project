<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_campaigns', function (Blueprint $table) {
            if (!Schema::hasColumn('message_campaigns', 'template_name')) {
                $table->string('template_name')->nullable()->after('subject');
            }

            if (!Schema::hasColumn('message_campaigns', 'provider_template_id')) {
                $table->string('provider_template_id')->nullable()->after('template_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('message_campaigns', function (Blueprint $table) {
            if (Schema::hasColumn('message_campaigns', 'template_name')) {
                $table->dropColumn('template_name');
            }

            if (Schema::hasColumn('message_campaigns', 'provider_template_id')) {
                $table->dropColumn('provider_template_id');
            }
        });
    }
};
