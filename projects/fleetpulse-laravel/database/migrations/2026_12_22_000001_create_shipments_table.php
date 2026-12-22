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
            $table->string('name');
            $table->string('vehicle');
            $table->decimal('rating', 2, 1)->default(5.0);
            $table->unsignedInteger('trips')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('from_city');
            $table->string('to_city');
            $table->string('customer');
            $table->unsignedInteger('weight_kg')->default(0);
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['pending', 'in_transit', 'out_for_delivery', 'delivered', 'delayed'])
                  ->default('pending')
                  ->index();
            $table->timestamp('eta')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('drivers');
    }
};
