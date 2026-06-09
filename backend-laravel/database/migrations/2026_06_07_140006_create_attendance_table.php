<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('restrict');
            $table->foreignId('class_id')->constrained('classes')->onDelete('restrict');
            $table->date('tanggal');
            $table->time('jam_masuk');
            $table->time('jam_pulang')->nullable();
            $table->enum('status', ['Hadir', 'Sakit', 'Izin', 'Alpa', 'Terlambat'])->default('Hadir');
            $table->timestamps();

            $table->unique(['student_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
