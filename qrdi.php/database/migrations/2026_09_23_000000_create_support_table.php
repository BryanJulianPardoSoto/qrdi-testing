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
        if (!Schema::hasTable('SUPPORT')) {
            Schema::create('SUPPORT', function (Blueprint $table) {
                $table->smallIncrements('Support_ID');
                $table->string('User_Name', 200);
                $table->string('User_Phone', 100)->nullable();
                $table->string('User_Email', 255);
                $table->text('User_Report');
                $table->text('solution')->nullable();
                $table->string('Support_Status', 100)->default('Pendiente');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('SUPPORT');
    }
};
