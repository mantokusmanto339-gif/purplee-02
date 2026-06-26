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

            $table->foreignId('customer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('vendors')
                ->nullOnDelete();

            $table->enum('type', ['marketplace', 'ride', 'delivery'])->index();

            $table->decimal('total_price', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('platform_commission', 12, 2)->default(0);

            $table->enum('status', ['pending', 'accepted', 'processing', 'shipping', 'completed', 'canceled'])->default('pending')->index();

            $table->string('payment_status')->index();

            $table->timestamps();

            $table->index(['customer_id']);
            $table->index(['driver_id']);
            $table->index(['vendor_id']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

