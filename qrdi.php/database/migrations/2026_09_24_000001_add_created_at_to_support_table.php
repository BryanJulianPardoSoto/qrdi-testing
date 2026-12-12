<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('SUPPORT') && !Schema::hasColumn('SUPPORT', 'Created_At')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->timestamp('Created_At')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('SUPPORT') && Schema::hasColumn('SUPPORT', 'Created_At')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->dropColumn('Created_At');
            });
        }
    }
};
