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
        Schema::create('seller_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->onDelete('cascade')->comment('ID seller yang diberi rating');
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade')->comment('ID buyer yang memberi rating');
            $table->foreignId('order_id')->nullable()->constrained()->onDelete('set null')->comment('ID pesanan terkait');
            $table->tinyInteger('rating')->unsigned()->comment('Rating 1-5');
            $table->text('comment')->nullable()->comment('Komentar review');
            $table->timestamp('created_at')->useCurrent();
            
            $table->unique(['buyer_id', 'seller_id', 'order_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_ratings');
    }
};
