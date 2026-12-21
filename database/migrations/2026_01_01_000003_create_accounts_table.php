<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('discord_username')->unique();
            $table->string('email')->nullable();
            $table->text('email_password')->nullable();
            $table->text('discord_password')->nullable();
            $table->string('account_type', 40)->default('basic');
            $table->date('account_created_at')->nullable();
            $table->decimal('price', 15, 2);
            $table->string('status', 32)->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'account_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
