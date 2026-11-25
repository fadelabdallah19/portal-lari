<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('runner')->after('current_team_id');
            $table->string('phone', 30)->nullable()->after('role');
            $table->date('birth_date')->nullable()->after('phone');
            $table->string('gender', 20)->nullable()->after('birth_date');
            $table->string('emergency_name')->nullable()->after('gender');
            $table->string('emergency_phone', 30)->nullable()->after('emergency_name');
            $table->string('jersey_size', 10)->nullable()->after('emergency_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'phone',
                'birth_date',
                'gender',
                'emergency_name',
                'emergency_phone',
                'jersey_size',
            ]);
        });
    }
};
