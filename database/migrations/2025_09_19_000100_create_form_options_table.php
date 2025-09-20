<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->string('label');
            $table->timestamps();

            // For LIKE '%keyword%' performance, FULLTEXT is better than BTREE on large text
            // MySQL InnoDB supports FULLTEXT on varchar/text; optional depending on MySQL version
            // We'll keep a regular index on (tenant_id, label) to help prefix/eq matches and sorting
            $table->index(['tenant_id', 'label'], 'idx_form_options_tenant_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_options');
    }
};
