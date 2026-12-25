<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('discord_username')->nullable()->change();
            $table->string('category', 20)->default('discord')->after('code');
            $table->string('bind_status', 20)->nullable()->after('discord_password');
            $table->string('bind_mode', 20)->nullable()->after('bind_status');
            $table->string('bind_email')->nullable()->after('bind_mode');
            $table->text('bind_email_password')->nullable()->after('bind_email');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['category', 'bind_status', 'bind_mode', 'bind_email', 'bind_email_password']);
            $table->string('discord_username')->nullable(false)->change();
        });
    }
};
