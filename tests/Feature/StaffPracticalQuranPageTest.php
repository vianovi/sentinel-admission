<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function quranParticipant(): int
{
    $session = DB::table('exam_public_sessions')->insertGetId(['title' => 'Sesi Quran', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay()]);

    return DB::table('exam_public_participants')->insertGetId([
        'exam_public_session_id' => $session, 'participant_code' => 'QURAN001', 'name' => 'Peserta Quran', 'school_origin' => 'Sekolah A',
        'session_secret' => 'quran-secret', 'status' => 'completed', 'started_at' => now(),
    ]);
}

test('staff can save quran criteria as a summed score', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = quranParticipant();

    $this->actingAs($staff)->post(route('staff.practical-exams.quran.assessment.store', $participant), [
        'tajwid' => 25, 'makhorijul' => 28, 'fluency' => 35, 'remarks' => 'Baik', 'version' => 0,
    ])->assertRedirect(route('staff.practical-exams.quran.show', $participant));

    $this->assertDatabaseHas('exam_public_quran_assessments', [
        'exam_public_participant_id' => $participant, 'examiner_id' => $staff->id, 'tajwid' => 25,
        'makhorijul' => 28, 'fluency' => 35, 'score' => 88, 'version' => 1,
    ]);
});

test('quran criteria stay within their maximum values', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = quranParticipant();

    $this->actingAs($staff)->post(route('staff.practical-exams.quran.assessment.store', $participant), [
        'tajwid' => 31, 'makhorijul' => 30, 'fluency' => 40, 'version' => 0,
    ])->assertSessionHasErrors('tajwid');

    $this->assertDatabaseCount('exam_public_quran_assessments', 0);
});
