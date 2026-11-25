<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('rpc_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->string('participant_name');
            $table->string('participant_email');
            $table->date('birth_date');
            $table->string('jersey_size', 10);
            $table->string('bib', 20)->nullable();
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('price');
            $table->string('proxy_name')->nullable();
            $table->timestamp('waiver_accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'bib']);
            $table->index(['event_id', 'status']);
            $table->index(['category_id', 'status']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
