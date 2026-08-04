<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hub_system_id')->constrained('hub_systems')->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('license_key')->nullable();
            $table->string('plan')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('renews_at');
            $table->unsignedSmallInteger('remind_days')->default(30);
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['renews_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_licenses');
    }
};
