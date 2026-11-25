<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('distance_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('bib_prefix', 10);
            $table->unsignedInteger('quota');
            $table->unsignedTinyInteger('min_age')->default(0);
            $table->unsignedInteger('cutoff_minutes')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'name']);
        });

        Schema::create('price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('normal');
            $table->unsignedBigInteger('price');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->index(['category_id', 'starts_on', 'ends_on']);
        });

        Schema::create('racepack_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('jersey_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('size', 10);
            $table->unsignedInteger('prepared')->default(0);
            $table->timestamps();
            $table->unique(['event_id', 'size']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jersey_stocks');
        Schema::dropIfExists('racepack_items');
        Schema::dropIfExists('price_tiers');
        Schema::dropIfExists('categories');
    }
};
