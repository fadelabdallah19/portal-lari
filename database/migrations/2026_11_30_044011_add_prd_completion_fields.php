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
        Schema::table('events', function (Blueprint $table) {
            $table->json('documents')->nullable()->after('gpx_path');
            $table->text('day_schedule')->nullable()->after('description');
        });

        Schema::table('handovers', function (Blueprint $table) {
            $table->json('items_checked')->nullable()->after('proof_path');
        });

        Schema::create('event_announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 150);
            $table->text('message');
            $table->unsignedInteger('recipient_count')->default(0);
            $table->timestamps();
            $table->index(['event_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_announcements');

        Schema::table('handovers', function (Blueprint $table) {
            $table->dropColumn('items_checked');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['documents', 'day_schedule']);
        });
    }
};
