<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('ktp')->nullable();
            $table->string('sim')->nullable();
            $table->string('stnk')->nullable();
            $table->string('license_plate')->nullable();

            $table->enum('status', ['pending', 'active', 'suspended'])->default('pending')->index();

            // Manual override commission rate. If null, system-calculated commission applies.
            $table->decimal('custom_commission_rate', 12, 2)->nullable();

            $table->timestamps();

            $table->index(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};

