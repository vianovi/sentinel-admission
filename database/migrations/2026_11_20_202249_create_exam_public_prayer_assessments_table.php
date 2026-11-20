<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_public_prayer_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_public_participant_id')->unique('prayer_assessment_participant_unique');
            $table->foreignId('examiner_id');
            $table->foreign('exam_public_participant_id', 'prayer_assessment_participant_fk')
                ->references('id')
                ->on('exam_public_participants')
                ->cascadeOnDelete();
            $table->foreign('examiner_id', 'prayer_assessment_examiner_fk')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
            $table->json('points');
            $table->unsignedTinyInteger('score');
            $table->decimal('percentage_score', 5, 2);
            $table->text('remarks')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('assessed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_public_prayer_assessments');
    }
};
