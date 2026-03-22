<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gig_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('gig_packages')->nullOnDelete();
            $table->enum('status', ['placed', 'in_progress', 'delivered', 'completed', 'cancelled'])->default('placed');
            $table->decimal('price', 10, 2);
            $table->date('due_date')->nullable();
            $table->text('delivery_message')->nullable();
            $table->json('delivery_files')->nullable();
            $table->timestamps();

            $table->index('client_id');
            $table->index('business_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
