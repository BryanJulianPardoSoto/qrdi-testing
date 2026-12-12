<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('SUPPORT')) {
            return;
        }

        Schema::table('SUPPORT', function (Blueprint $table) {
            if (!Schema::hasColumn('SUPPORT', 'User_ID')) {
                $table->unsignedSmallInteger('User_ID')->nullable()->after('Support_ID');
            }
            if (!Schema::hasColumn('SUPPORT', 'ESTATE')) {
                $table->boolean('ESTATE')->default(true)->after('solution');
            }
            if (!Schema::hasColumn('SUPPORT', 'Resolved_At')) {
                $table->timestamp('Resolved_At')->nullable()->after('Resolved_By');
            }
            if (!Schema::hasColumn('SUPPORT', 'Created_At')) {
                $table->timestamp('Created_At')->useCurrent();
            }
        });

        if (Schema::hasTable('USERS')) {
            Schema::table('SUPPORT', function (Blueprint $table) {
                $table->foreign('User_ID')->references('User_ID')->on('USERS');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('SUPPORT')) {
            return;
        }

        Schema::table('SUPPORT', function (Blueprint $table) {
            $table->dropForeign(['User_ID']);
            $table->dropColumn(['User_ID', 'ESTATE', 'Resolved_At']);
        });
    }
};