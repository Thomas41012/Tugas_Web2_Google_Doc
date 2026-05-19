<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_cursors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('session_id');
            $table->string('user_name');
            $table->string('color', 20);
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('selection_start')->default(0);
            $table->unsignedInteger('selection_end')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['document_id', 'session_id']);
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_cursors');
    }
};
