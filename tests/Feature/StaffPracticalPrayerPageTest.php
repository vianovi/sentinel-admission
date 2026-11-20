<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('staff sees only completed public-exam participants from the selected session', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $firstSession = DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Pertama', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(),
    ]);
    $secondSession = DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Kedua', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(),
    ]);
    DB::table('exam_public_participants')->insert([
        ['exam_public_session_id' => $firstSession, 'participant_code' => 'PRAYER001', 'name' => 'Peserta Selesai', 'school_origin' => 'Sekolah A', 'session_secret' => 'prayer-secret-001', 'status' => 'completed', 'started_at' => now()],
        ['exam_public_session_id' => $firstSession, 'participant_code' => 'PRAYER002', 'name' => 'Peserta Berjalan', 'school_origin' => 'Sekolah B', 'session_secret' => 'prayer-secret-002', 'status' => 'in_progress', 'started_at' => now()],
        ['exam_public_session_id' => $secondSession, 'participant_code' => 'PRAYER003', 'name' => 'Peserta Lain', 'school_origin' => 'Sekolah C', 'session_secret' => 'prayer-secret-003', 'status' => 'completed', 'started_at' => now()],
    ]);

    $this->actingAs($staff)->get(route('staff.practical-exams.prayer', ['session' => $firstSession]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Dashboard/Staff/PracticalExam/Prayer')
            ->where('selectedSession', $firstSession)
            ->where('participants.total', 1)
            ->where('participants.data.0.name', 'Peserta Selesai')
            ->missing('participants.data.0.session_secret')
            ->has('sessions', 2));
});

test('staff can search the practical prayer roster without exposing in-progress participants', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $session = DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Pencarian', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(),
    ]);
    DB::table('exam_public_participants')->insert([
        ['exam_public_session_id' => $session, 'participant_code' => 'PRAYER101', 'name' => 'Aminah', 'school_origin' => 'Sekolah A', 'session_secret' => 'prayer-secret-101', 'status' => 'completed', 'started_at' => now()],
        ['exam_public_session_id' => $session, 'participant_code' => 'PRAYER102', 'name' => 'Budi', 'school_origin' => 'Sekolah B', 'session_secret' => 'prayer-secret-102', 'status' => 'in_progress', 'started_at' => now()],
    ]);

    $this->actingAs($staff)->get(route('staff.practical-exams.prayer', ['session' => $session, 'search' => 'Budi']))
        ->assertInertia(fn ($page) => $page->where('participants.total', 0));
    $this->get(route('staff.practical-exams.prayer', ['session' => $session, 'search' => 'PRAYER101']))
        ->assertInertia(fn ($page) => $page->where('participants.total', 1));
});

test('practical prayer roster is restricted to staff', function () {
    $this->get(route('staff.practical-exams.prayer'))->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => 'candidate']))
        ->get(route('staff.practical-exams.prayer'))->assertForbidden();
});

test('staff can open a separate worksheet only for a completed participant', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $session = DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Lembar', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(),
    ]);
    $completedParticipant = DB::table('exam_public_participants')->insertGetId([
        'exam_public_session_id' => $session, 'participant_code' => 'PRAYER201', 'name' => 'Peserta Lembar',
        'school_origin' => 'Sekolah A', 'session_secret' => 'prayer-secret-201', 'status' => 'completed', 'started_at' => now(),
    ]);
    $inProgressParticipant = DB::table('exam_public_participants')->insertGetId([
        'exam_public_session_id' => $session, 'participant_code' => 'PRAYER202', 'name' => 'Peserta Belum Selesai',
        'school_origin' => 'Sekolah B', 'session_secret' => 'prayer-secret-202', 'status' => 'in_progress', 'started_at' => now(),
    ]);

    $this->actingAs($staff)->get(route('staff.practical-exams.prayer.show', $completedParticipant))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Dashboard/Staff/PracticalExam/PrayerShow')
            ->where('participant.id', $completedParticipant)
            ->where('participant.session_title', 'Sesi Lembar')
            ->where('participant.name', 'Peserta Lembar')
            ->missing('participant.session_secret'));

    $this->get(route('staff.practical-exams.prayer.show', $inProgressParticipant))->assertNotFound();
    $this->get(route('staff.practical-exams.prayer.show', $completedParticipant + $inProgressParticipant + 1000))->assertNotFound();
    $this->actingAs(User::factory()->create(['role' => 'candidate']))
        ->get(route('staff.practical-exams.prayer.show', $completedParticipant))->assertForbidden();
});

function createPrayerAssessmentParticipant(string $status = 'completed'): int
{
    $session = DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Penilaian', 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(),
    ]);

    return DB::table('exam_public_participants')->insertGetId([
        'exam_public_session_id' => $session, 'participant_code' => 'PRAYER-SAVE',
        'name' => 'Peserta Praktik', 'school_origin' => 'Sekolah Contoh',
        'session_secret' => 'prayer-assessment-secret', 'status' => $status, 'started_at' => now(),
    ]);
}

test('staff saves all movement points and remarks, then sees the assessed status on reopening and in the roster', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = createPrayerAssessmentParticipant();

    $this->actingAs($staff)->post(route('staff.practical-exams.prayer.assessment.store', $participant), [
        'points' => array_fill(0, 17, 0), 'remarks' => 'Perlu latihan gerakan.', 'version' => 0,
        'score' => 34, 'percentage_score' => 100,
    ])->assertRedirect(route('staff.practical-exams.prayer.show', $participant))->assertSessionHas('success');

    $this->assertDatabaseCount('exam_public_prayer_assessments', 1);
    $this->assertDatabaseHas('exam_public_prayer_assessments', [
        'exam_public_participant_id' => $participant, 'examiner_id' => $staff->id,
        'score' => 0, 'percentage_score' => 0, 'remarks' => 'Perlu latihan gerakan.', 'version' => 1,
    ]);

    $this->post(route('staff.practical-exams.prayer.assessment.store', $participant), [
        'points' => array_fill(0, 17, 0), 'remarks' => 'Perlu latihan gerakan.', 'version' => 0,
    ])->assertRedirect();
    $this->assertDatabaseHas('exam_public_prayer_assessments', ['exam_public_participant_id' => $participant, 'version' => 1]);

    $this->get(route('staff.practical-exams.prayer.show', $participant))
        ->assertInertia(fn ($page) => $page->where('assessment.points', array_fill(0, 17, 0))
            ->where('assessment.score', 0)
            ->where('assessment.value', 0)
            ->missing('assessment.examiner_name')
            ->missing('assessment.examiner_id')
            ->where('assessment.can_edit', true));

    $this->get(route('staff.practical-exams.prayer'))
        ->assertInertia(fn ($page) => $page->where('assessedCount', 1)
            ->missing('participants.data.0.examiner_name')
            ->missing('participants.data.0.examiner_id')
            ->where('participants.data.0.prayer_score', 0)
            ->where('participants.data.0.prayer_value', 0));
});

test('the original examiner can correct a saved assessment without changing its attribution', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = createPrayerAssessmentParticipant();
    $url = route('staff.practical-exams.prayer.assessment.store', $participant);

    $this->actingAs($staff)->post($url, ['points' => array_fill(0, 17, 2), 'remarks' => null, 'version' => 0])->assertRedirect();
    $first = DB::table('exam_public_prayer_assessments')->first();
    expect($first->score)->toBe(34);
    expect((float) $first->percentage_score)->toBe(100.0);

    $this->post($url, ['points' => array_fill(0, 17, 1), 'remarks' => 'Sudah dikoreksi', 'version' => 1])->assertRedirect();
    $this->assertDatabaseCount('exam_public_prayer_assessments', 1);
    $this->assertDatabaseHas('exam_public_prayer_assessments', [
        'exam_public_participant_id' => $participant, 'examiner_id' => $staff->id,
        'score' => 17, 'percentage_score' => 50, 'remarks' => 'Sudah dikoreksi', 'version' => 2,
        'assessed_at' => $first->assessed_at,
    ]);
});

test('invalid or stale prayer assessments do not overwrite a saved result', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = createPrayerAssessmentParticipant();
    $url = route('staff.practical-exams.prayer.assessment.store', $participant);

    $this->actingAs($staff)->post($url, ['points' => array_fill(0, 16, 2), 'version' => 0])->assertSessionHasErrors('points');
    $this->post($url, ['points' => [...array_fill(0, 16, 2), 3], 'version' => 0])->assertSessionHasErrors('points.16');
    $this->post($url, ['points' => array_fill(0, 17, 2), 'remarks' => str_repeat('x', 1001), 'version' => 0])->assertSessionHasErrors('remarks');
    $this->post($url, ['points' => array_combine(range(1, 17), array_fill(0, 17, 2)), 'version' => 0])->assertSessionHasErrors('points');
    $this->assertDatabaseCount('exam_public_prayer_assessments', 0);

    $points = array_fill(0, 17, 0);
    $points[0] = 1;
    $this->post($url, ['points' => $points, 'version' => 0])->assertRedirect();
    $this->post($url, ['points' => array_fill(0, 17, 0), 'version' => 0])->assertSessionHasErrors('assessment');
    $this->assertDatabaseHas('exam_public_prayer_assessments', ['exam_public_participant_id' => $participant, 'score' => 1, 'percentage_score' => 2.94, 'version' => 1]);
});

test('only staff may save completed participants and another examiner cannot overwrite their assessment', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $otherStaff = User::factory()->create(['role' => 'staff']);
    $participant = createPrayerAssessmentParticipant();
    $url = route('staff.practical-exams.prayer.assessment.store', $participant);
    $payload = ['points' => array_fill(0, 17, 2), 'version' => 0];

    $this->post($url, $payload)->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => 'candidate']))->post($url, $payload)->assertForbidden();
    $this->actingAs($staff)->post($url, $payload)->assertRedirect();
    $this->actingAs($otherStaff)->post($url, ['points' => array_fill(0, 17, 0), 'version' => 1])->assertForbidden();
    $this->get(route('staff.practical-exams.prayer.show', $participant))
        ->assertInertia(fn ($page) => $page->where('assessment.can_edit', false));
    $this->assertDatabaseHas('exam_public_prayer_assessments', ['exam_public_participant_id' => $participant, 'examiner_id' => $staff->id, 'score' => 34]);
});

test('in-progress participants cannot receive practical prayer assessments', function () {
    $staff = User::factory()->create(['role' => 'staff']);
    $participant = createPrayerAssessmentParticipant('in_progress');

    $this->actingAs($staff)->post(route('staff.practical-exams.prayer.assessment.store', $participant), [
        'points' => array_fill(0, 17, 2), 'version' => 0,
    ])->assertNotFound();
    $this->assertDatabaseCount('exam_public_prayer_assessments', 0);
});
