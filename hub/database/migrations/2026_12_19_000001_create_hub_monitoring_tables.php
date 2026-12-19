<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hub_system_id')->constrained('hub_systems')->cascadeOnDelete();
            $table->boolean('ok');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error')->nullable();
            $table->json('summary')->nullable();
            $table->timestamp('checked_at')->index();

            $table->index(['hub_system_id', 'checked_at']);
        });

        Schema::create('hub_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hub_system_id')->constrained('hub_systems')->cascadeOnDelete();
            $table->string('fingerprint', 40);
            $table->string('level', 20);
            $table->text('message');
            $table->text('sample')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->string('first_seen_at', 32);
            $table->string('last_seen_at', 32)->index();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['hub_system_id', 'fingerprint']);
        });

        Schema::table('hub_systems', function (Blueprint $table) {
            $table->unsignedInteger('failure_streak')->default(0);
            $table->timestamp('down_since')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->json('errors_cursor')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamp('ssl_checked_at')->nullable();
            $table->json('health')->nullable();
        });

        Schema::create('hub_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->timestamp('sent_at');
        });

        Schema::table('hub_licenses', function (Blueprint $table) {
            $table->string('domain')->nullable();
            $table->string('fingerprint', 100)->nullable();
            $table->string('type', 20)->default('standard');
            $table->text('signed_key')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hub_licenses', function (Blueprint $table) {
            $table->dropColumn(['domain', 'fingerprint', 'type', 'signed_key', 'issued_at', 'delivered_at']);
        });
        Schema::dropIfExists('hub_notifications');
        Schema::table('hub_systems', function (Blueprint $table) {
            $table->dropColumn(['failure_streak', 'down_since', 'last_checked_at', 'errors_cursor', 'ssl_expires_at', 'ssl_checked_at', 'health']);
        });
        Schema::dropIfExists('hub_errors');
        Schema::dropIfExists('hub_checks');
    }
};
