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
        Schema::create('exam_public_quran_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_public_participant_id')->unique('quran_assessment_participant_unique');
            $table->foreignId('examiner_id');
            $table->unsignedTinyInteger('tajwid');
            $table->unsignedTinyInteger('makhorijul');
            $table->unsignedTinyInteger('fluency');
            $table->unsignedTinyInteger('score');
            $table->text('remarks')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('assessed_at');
            $table->timestamps();
            $table->foreign('exam_public_participant_id', 'quran_assessment_participant_fk')->references('id')->on('exam_public_participants')->cascadeOnDelete();
            $table->foreign('examiner_id', 'quran_assessment_examiner_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_public_quran_assessments');
    }
};
