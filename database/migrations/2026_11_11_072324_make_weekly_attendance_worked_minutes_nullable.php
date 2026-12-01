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
        Schema::table('weekly_attendance_records', function (Blueprint $table) {
            $table->integer('total_minutes_worked')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weekly_attendance_records', function (Blueprint $table) {
            $table->integer('total_minutes_worked')->nullable(false)->default(0)->change();
        });
    }
};
