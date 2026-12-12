<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('SUPPORT') && !Schema::hasColumn('SUPPORT', 'Support_Status')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->string('Support_Status', 30)->default('Pendiente')->after('solution');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('SUPPORT') && Schema::hasColumn('SUPPORT', 'Support_Status')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->dropColumn('Support_Status');
            });
        }
    }
};
