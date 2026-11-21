<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

test('admin sees combined practical scores, examiner identities, and the strict passing threshold', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $quranExaminer = User::factory()->create(['name' => 'Penguji Quran', 'role' => 'staff']);
    $prayerExaminer = User::factory()->create(['name' => 'Penguji Sholat', 'role' => 'staff']);
    $session = createPracticalRecapSession();

    $passed = createPracticalRecapParticipant($session, 'PRACTICAL001', 'Peserta Lulus');
    $boundary = createPracticalRecapParticipant($session, 'PRACTICAL002', 'Peserta Batas');
    $pending = createPracticalRecapParticipant($session, 'PRACTICAL003', 'Peserta Belum Lengkap');
    createPracticalRecapParticipant($session, 'PRACTICAL004', 'Peserta Berjalan', 'in_progress');

    createQuranAssessment($passed, $quranExaminer->id, 90, 'Bacaan sangat baik.');
    createPrayerAssessment($passed, $prayerExaminer->id, 31, 91.18, 'Gerakan sudah baik.');
    createQuranAssessment($boundary, $quranExaminer->id, 80, null);
    createPrayerAssessment($boundary, $prayerExaminer->id, 27, 80, null);
    createQuranAssessment($pending, $quranExaminer->id, 95, 'Menunggu Sholat.');

    $this->actingAs($admin)
        ->get(route('admin.public-exams.results.practical.index', ['session' => $session]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard/Admin/PublicExam/PracticalResults')
            ->where('participants.total', 3)
            ->where('participants.data.0.name', 'Peserta Batas')
            ->where('participants.data.0.practical_average', 80)
            ->where('participants.data.0.practical_status', 'TIDAK LULUS')
            ->where('participants.data.0.quran_examiner', 'Penguji Quran')
            ->where('participants.data.0.prayer_examiner', 'Penguji Sholat')
            ->where('participants.data.1.practical_status', 'BELUM LENGKAP')
            ->where('participants.data.2.practical_average', 90.59)
            ->where('participants.data.2.practical_status', 'LULUS')
            ->where('stats.total', 3)
            ->where('stats.completed', 2)
            ->where('stats.passed', 1)
            ->where('stats.pending', 1));
});

test('admin can download the combined practical recap as an xlsx workbook', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $examiner = User::factory()->create(['role' => 'staff']);
    $session = createPracticalRecapSession();
    $participant = createPracticalRecapParticipant($session, 'PRACTICAL101', '=Peserta Aman');

    createQuranAssessment($participant, $examiner->id, 90, '=Catatan Quran');
    createPrayerAssessment($participant, $examiner->id, 30, 88.24, '=Catatan Sholat');
    $subject = DB::table('exam_public_subjects')->insertGetId(['name' => 'Ilmu Pengetahuan Alam dan Sosial', 'code' => 'IPAS']);
    $package = DB::table('exam_public_packages')->insertGetId([
        'exam_public_subject_id' => $subject, 'title' => 'Paket IPAS', 'code' => 'IPAS-01', 'passing_score' => 65,
    ]);
    DB::table('exam_public_session_packages')->insert([
        'exam_public_session_id' => $session, 'exam_public_package_id' => $package, 'exam_public_subject_id' => $subject, 'sort_order' => 0,
    ]);
    DB::table('exam_public_subject_attempts')->insert([
        'exam_public_participant_id' => $participant, 'exam_public_package_id' => $package, 'exam_public_subject_id' => $subject,
        'attempt_type' => 'primary', 'attempt_number' => 1, 'status' => 'submitted', 'started_at' => now(), 'expires_at' => now()->addHour(), 'percentage_score' => 88.5,
    ]);
    $secondSubject = DB::table('exam_public_subjects')->insertGetId(['name' => 'Bahasa Arab', 'code' => 'ARAB']);
    $secondPackage = DB::table('exam_public_packages')->insertGetId([
        'exam_public_subject_id' => $secondSubject, 'title' => 'Paket Bahasa Arab', 'code' => 'ARAB-01', 'passing_score' => 65,
    ]);
    DB::table('exam_public_session_packages')->insert([
        'exam_public_session_id' => $session, 'exam_public_package_id' => $secondPackage, 'exam_public_subject_id' => $secondSubject, 'sort_order' => 1,
    ]);
    DB::table('exam_public_subject_attempts')->insert([
        'exam_public_participant_id' => $participant, 'exam_public_package_id' => $secondPackage, 'exam_public_subject_id' => $secondSubject,
        'attempt_type' => 'primary', 'attempt_number' => 1, 'status' => 'submitted', 'started_at' => now(), 'expires_at' => now()->addHour(), 'percentage_score' => 77,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.public-exams.results.practical.export', ['session' => $session]));

    $response->assertOk()
        ->assertDownload('rekap-hasil-ujian.xlsx')
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = $response->baseResponse->getFile()->getPathname();

    try {
        $reader = new Reader;
        $reader->open($path);
        $sheets = array_values(iterator_to_array($reader->getSheetIterator()));
        $rows = array_values(iterator_to_array($sheets[0]->getRowIterator()));
        $reader->close();

        expect($sheets)->toHaveCount(2)
            ->and($sheets[0]->getName())->toBe('Rekap Hasil Ujian')
            ->and($rows[0]->toArray())->toContain("Baca Al-Qur'an", 'Rata-rata Praktik', 'Kelulusan Praktik')
            ->and($rows[1]->toArray())
            ->toMatchArray([
                0 => 'PRACTICAL101', 1 => "'=Peserta Aman", 4 => 88.5, 6 => 88.5, 8 => 'LULUS MAPEL', 9 => 77, 11 => 77, 13 => 'LULUS MAPEL',
                27 => 90, 28 => 88.24, 29 => 89.12, 30 => 'LULUS', 31 => 'Quran: =Catatan Quran; Sholat: =Catatan Sholat',
            ]);
    } finally {
        @unlink($path);
    }
});

test('practical recap is restricted to administrators', function () {
    $staff = User::factory()->create(['role' => 'staff']);

    $this->get(route('admin.public-exams.results.practical.index'))->assertRedirect();
    $this->actingAs($staff)->get(route('admin.public-exams.results.practical.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.public-exams.results.practical.export'))->assertForbidden();
});

function createPracticalRecapSession(): int
{
    return DB::table('exam_public_sessions')->insertGetId([
        'title' => 'Sesi Rekap Praktik',
        'opens_at' => now()->subDay(),
        'closes_at' => now()->addDay(),
    ]);
}

function createPracticalRecapParticipant(int $session, string $code, string $name, string $status = 'completed'): int
{
    return DB::table('exam_public_participants')->insertGetId([
        'exam_public_session_id' => $session,
        'participant_code' => $code,
        'name' => $name,
        'school_origin' => 'Sekolah Contoh',
        'session_secret' => 'practical-recap-'.$code,
        'status' => $status,
        'started_at' => now(),
    ]);
}

function createQuranAssessment(int $participant, int $examiner, int $score, ?string $remarks): void
{
    DB::table('exam_public_quran_assessments')->insert([
        'exam_public_participant_id' => $participant,
        'examiner_id' => $examiner,
        'tajwid' => 30,
        'makhorijul' => 30,
        'fluency' => $score - 60,
        'score' => $score,
        'remarks' => $remarks,
        'version' => 1,
        'assessed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

function createPrayerAssessment(int $participant, int $examiner, int $score, float $value, ?string $remarks): void
{
    DB::table('exam_public_prayer_assessments')->insert([
        'exam_public_participant_id' => $participant,
        'examiner_id' => $examiner,
        'points' => json_encode(array_fill(0, 17, 0)),
        'score' => $score,
        'percentage_score' => $value,
        'remarks' => $remarks,
        'version' => 1,
        'assessed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
