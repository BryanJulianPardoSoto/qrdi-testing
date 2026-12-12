<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('SUPPORT') && !Schema::hasColumn('SUPPORT', 'Resolved_By')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->string('Resolved_By', 200)->nullable()->after('solution');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('SUPPORT') && Schema::hasColumn('SUPPORT', 'Resolved_By')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->dropColumn('Resolved_By');
            });
        }
    }
};