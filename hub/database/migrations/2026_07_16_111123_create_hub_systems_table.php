<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_systems', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('project_key')->index();
            $table->string('name');
            $table->string('base_url');
            $table->boolean('enabled')->default(false)->index();
            $table->unsignedInteger('poll_interval_sec')->default(60);
            $table->unsignedInteger('timeout_sec')->default(12);
            $table->json('tags')->nullable();
            $table->string('color', 20)->default('#38bdf8');
            $table->text('notes')->nullable();
            $table->timestamp('last_ok_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_key', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_systems');
    }
};
