<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('type')->default('nominal');
            $table->unsignedInteger('value');
            $table->unsignedInteger('max_use')->nullable();
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();
            $table->unique(['event_id', 'code']);
        });

        Schema::create('rpc_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('location');
            $table->unsignedInteger('capacity');
            $table->timestamps();
            $table->index(['event_id', 'start_at']);
        });

        Schema::create('staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('desk');
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_assignments');
        Schema::dropIfExists('rpc_slots');
        Schema::dropIfExists('promo_codes');
    }
};
