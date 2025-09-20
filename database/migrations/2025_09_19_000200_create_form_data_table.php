<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_data', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('option_id')->constrained('form_options');
            $table->timestamps();

            // Enforce 1 row per (user, option) pair per tenant
            $table->unique(['tenant_id', 'user_id', 'option_id'], 'uq_form_data_tenant_user_option');

            // Semi-join friendly indexes
            $table->index(['tenant_id', 'option_id', 'user_id'], 'idx_form_data_tenant_option_user');
            $table->index(['tenant_id', 'user_id', 'option_id'], 'idx_form_data_tenant_user_option');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_data');
    }
};
