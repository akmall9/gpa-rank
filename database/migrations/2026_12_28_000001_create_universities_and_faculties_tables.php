<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('universities', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('singkatan', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('faculties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('university_id')->constrained('universities')->cascadeOnDelete();
            $table->string('nama');
            $table->timestamps();

            $table->unique(['university_id', 'nama']);
        });

        Schema::table('prodis', function (Blueprint $table) {
            $table->foreignId('faculty_id')->nullable()->after('id')->constrained('faculties')->nullOnDelete();
            $table->unique(['faculty_id', 'nama']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('university_id')->nullable()->after('prodi_id')->constrained('universities')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('university_id');
        });

        Schema::table('prodis', function (Blueprint $table) {
            $table->dropUnique(['faculty_id', 'nama']);
            $table->dropConstrainedForeignId('faculty_id');
        });

        Schema::dropIfExists('faculties');
        Schema::dropIfExists('universities');
    }
};
