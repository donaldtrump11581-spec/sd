<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'telegram_id')) {
                    $table->string('telegram_id', 64)->nullable();
                }

                if (! Schema::hasColumn('users', 'telegram_username')) {
                    $table->string('telegram_username')->nullable();
                }

                if (! Schema::hasColumn('users', 'telegram_avatar')) {
                    $table->text('telegram_avatar')->nullable();
                }
            });
        }

        if (! Schema::hasTable('telegram_login_handoffs')) {
            Schema::create('telegram_login_handoffs', function (Blueprint $table): void {
                $table->id();
                $table->string('token_hash', 64)->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->longText('telegram_data')->nullable();
                $table->text('intended_url')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamps();

                $table->index(['expires_at', 'used_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_login_handoffs');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'telegram_avatar')) {
                    $table->dropColumn('telegram_avatar');
                }

                if (Schema::hasColumn('users', 'telegram_username')) {
                    $table->dropColumn('telegram_username');
                }

                if (Schema::hasColumn('users', 'telegram_id')) {
                    $table->dropColumn('telegram_id');
                }
            });
        }
    }
};
