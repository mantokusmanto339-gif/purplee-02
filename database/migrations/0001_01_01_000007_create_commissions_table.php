<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('recipient_role', ['platform', 'driver', 'vendor'])->index();

            $table->decimal('amount', 12, 2);

            $table->enum('calculation_type', ['automatic', 'manual_override'])->index();

            $table->timestamps();

            $table->index(['order_id']);
            $table->index(['recipient_role', 'calculation_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
    }
};

