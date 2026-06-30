<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('user_name')->nullable();
            $table->integer('rating')->unsigned();
            $table->text('comment');
            $table->decimal('avg_rating', 3, 2)->default(0.00);
            $table->boolean('is_approved')->default(true);
            $table->timestamps();
            
            // Add indexes for faster queries
            $table->index(['product_id', 'user_id']);
            $table->index('rating');
            $table->index('is_approved');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};