<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('language_name', 100);
            $table->timestamps();

            $table->index('user_id');
            $table->unique(['user_id', 'language_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_languages');
    }
};
