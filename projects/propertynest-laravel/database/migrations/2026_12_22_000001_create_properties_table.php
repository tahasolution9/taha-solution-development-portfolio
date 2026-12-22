<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('area');                 // patch the agent covers
            $table->decimal('rating', 2, 1)->default(5.0);
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('area')->index();        // DHA, Gulberg, …
            $table->enum('type', ['house', 'apartment', 'townhouse', 'plot'])->index();
            $table->enum('status', ['for_sale', 'new', 'reduced', 'under_offer'])
                  ->default('for_sale')
                  ->index();
            // Admin approvals queue: pending listings stay off the grid.
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])
                  ->default('pending')
                  ->index();
            $table->unsignedInteger('price_lakh');  // 100 lakh = 1 crore
            $table->unsignedTinyInteger('beds')->default(0);
            $table->unsignedTinyInteger('baths')->default(0);
            $table->unsignedInteger('area_sqft');
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->timestamps();

            $table->index(['approval_status', 'area', 'price_lakh']);
        });

        Schema::create('favourites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'property_id']);
        });

        Schema::create('viewings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_name');
            $table->date('date');
            $table->string('time_slot');            // e.g. "2:00 PM"
            $table->enum('status', ['confirmed', 'cancelled'])->default('confirmed');
            $table->timestamps();
            // One confirmed booking per property/date/slot.
            $table->unique(['property_id', 'date', 'time_slot', 'status']);
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_name');
            $table->string('topic');
            $table->text('message');
            $table->enum('status', ['sent', 'replied'])->default('sent')->index();
            $table->timestamps();
        });

        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('filters');                // q, area, type, price, beds, sort
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('viewings');
        Schema::dropIfExists('favourites');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('agents');
    }
};
