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
        Schema::create('message_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('channel', ['email', 'whatsapp', 'sms']);
            $table->string('subject')->nullable();
            $table->longText('message_body');
            $table->string('product_link')->nullable();
            $table->string('image')->nullable();
            $table->enum('customer_group', ['all', 'new', 'repeat', 'custom']);
            $table->enum('schedule_type', ['now', 'later'])->default('now');
            $table->timestamp('schedule_time')->nullable();
            $table->enum('status', ['pending', 'processing', 'completed'])->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_campaigns');
    }
};
