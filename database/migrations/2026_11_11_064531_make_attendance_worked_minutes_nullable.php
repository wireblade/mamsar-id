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
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->integer('morning_worked')->nullable()->change();
            $table->integer('afternoon_worked')->nullable()->change();
            $table->integer('total_worked')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->integer('morning_worked')->default(0)->nullable(false)->change();
            $table->integer('afternoon_worked')->default(0)->nullable(false)->change();
            $table->integer('total_worked')->default(0)->nullable(false)->change();
        });
    }
};
