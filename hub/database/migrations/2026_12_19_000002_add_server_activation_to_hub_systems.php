<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_systems', function (Blueprint $table) {
            $table->string('activation_cycle', 10)->nullable();
            $table->date('activated_until')->nullable();
            $table->timestamp('activation_delivered_at')->nullable();
            $table->string('activation_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('hub_systems', function (Blueprint $table) {
            $table->dropColumn(['activation_cycle', 'activated_until', 'activation_delivered_at', 'activation_error']);
        });
    }
};
