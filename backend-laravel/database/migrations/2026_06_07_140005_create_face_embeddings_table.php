<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('photo_path');
            $table->json('embedding'); // To store 512 dimensions array
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_embeddings');
    }
};
