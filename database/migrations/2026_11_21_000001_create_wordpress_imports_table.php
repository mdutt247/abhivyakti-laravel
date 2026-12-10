<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wordpress_imports', function (Blueprint $table) {
            $table->id();
            $table->char('source_hash', 40);
            $table->string('source_url');
            $table->string('resource_type', 50);
            $table->unsignedBigInteger('wordpress_id');
            $table->string('local_type');
            $table->unsignedBigInteger('local_id');
            $table->timestamp('imported_at');
            $table->timestamps();

            $table->unique(['source_hash', 'resource_type', 'wordpress_id'], 'wordpress_import_source_unique');
            $table->index(['local_type', 'local_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wordpress_imports');
    }
};
