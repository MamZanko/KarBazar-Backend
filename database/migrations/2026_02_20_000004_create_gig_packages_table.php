<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gig_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gig_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['basic', 'standard', 'premium']);
            $table->string('name', 100);
            $table->decimal('price', 10, 2);
            $table->integer('delivery_days');
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->timestamps();

            $table->unique(['gig_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gig_packages');
    }
};
