<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gigs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);
            $table->longText('description');
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->json('images')->nullable();
            $table->enum('status', ['active', 'paused', 'draft'])->default('draft');
            $table->boolean('is_sponsored')->default(false);
            $table->tinyInteger('monthly_posts_count')->default(0);
            $table->string('month_year', 7)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('category_id');
            $table->index(['month_year', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gigs');
    }
};
