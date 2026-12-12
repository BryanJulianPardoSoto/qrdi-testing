<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Creates the custom auth schema (ROLES/USERS/USER_ROLES) so environments that
// haven't run "sql/instalar.sql" (e.g. the sqlite test database) still work.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ROLES')) {
            Schema::create('ROLES', function (Blueprint $table) {
                $table->smallIncrements('Rol_ID');
                $table->string('Rol_name', 50);
            });
        }

        if (!Schema::hasTable('USERS')) {
            Schema::create('USERS', function (Blueprint $table) {
                $table->smallIncrements('User_ID');
                $table->string('User_Name', 200);
                $table->string('ID_Number', 10)->unique();
                $table->string('Phone_Number', 10);
                $table->string('User_Password', 255);
                $table->string('Email_Address', 100)->unique();
                $table->string('User_Address', 100)->nullable();
                $table->string('Profession', 200)->nullable();
                $table->boolean('User_Estate')->default(true);
                $table->timestamp('Created_At')->useCurrent();
                $table->timestamp('Updated_At')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('USER_ROLES')) {
            Schema::create('USER_ROLES', function (Blueprint $table) {
                $table->unsignedSmallInteger('User_ID');
                $table->unsignedSmallInteger('Rol_ID');
                $table->primary(['User_ID', 'Rol_ID']);
                $table->foreign('User_ID')->references('User_ID')->on('USERS')->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('Rol_ID')->references('Rol_ID')->on('ROLES')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('USER_ROLES');
        Schema::dropIfExists('USERS');
        Schema::dropIfExists('ROLES');
    }
};
