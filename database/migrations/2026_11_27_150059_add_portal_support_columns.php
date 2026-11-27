<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('blood_type', 3)->nullable()->after('jersey_size');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedInteger('next_bib')->default(1)->after('bib_prefix');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('promo_code_id')
                ->nullable()
                ->after('user_id')
                ->constrained('promo_codes')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('next_bib');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('blood_type');
        });
    }
};
