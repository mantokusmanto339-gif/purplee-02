<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('shop_name');
            $table->text('address');

            // Latitude/Longitude for quick filtering. (For true geospatial queries,
            // consider MySQL spatial indexes + POINT type.)
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending')->index();

            $table->decimal('custom_commission_rate', 12, 2);

            $table->timestamps();

            $table->index(['user_id']);
            $table->index(['latitude']);
            $table->index(['longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};

