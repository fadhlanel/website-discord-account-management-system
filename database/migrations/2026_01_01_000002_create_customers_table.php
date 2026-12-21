<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable()->unique();
            $table->string('phone', 32)->nullable();
            $table->string('discord_id', 32)->nullable()->unique();
            $table->string('discord_username')->nullable();
            $table->string('source', 16)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('phone');
            $table->index('discord_username');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
