<?php

namespace App\Http\Controllers\Dashboard\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PracticalPrayerController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filters = $request->validate([
            'session' => ['nullable', 'integer', 'exists:exam_public_sessions,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $sessions = DB::table('exam_public_sessions as session')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('exam_public_participants as participant')
                    ->whereColumn('participant.exam_public_session_id', 'session.id')
                    ->where('participant.status', 'completed');
            })
            ->orderByDesc('session.id')
            ->get(['session.id', 'session.title']);

        $selectedSession = isset($filters['session'])
            ? (int) $filters['session']
            : $sessions->first()?->id;
        $search = trim($filters['search'] ?? '');

        $query = DB::table('exam_public_participants as participant')
            ->leftJoin('exam_public_prayer_assessments as assessment', 'assessment.exam_public_participant_id', '=', 'participant.id')
            ->where('participant.status', 'completed')
            ->when($selectedSession, fn ($query) => $query->where('participant.exam_public_session_id', $selectedSession))
            ->when(! $selectedSession, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('participant.name', 'like', '%'.$search.'%')
                    ->orWhere('participant.participant_code', 'like', '%'.$search.'%');
            }));

        $assessedCount = (clone $query)->whereNotNull('assessment.id')->count('participant.id');
        $participants = $query
            ->orderBy('participant.name')
            ->orderBy('participant.id')
            ->paginate(20, [
                'participant.id', 'participant.participant_code', 'participant.name', 'participant.school_origin', 'participant.completed_at',
                'assessment.score as prayer_score', 'assessment.percentage_score as prayer_value',
                'assessment.assessed_at as prayer_assessed_at',
            ])
            ->withQueryString();

        $participants->getCollection()->transform(function ($participant) {
            $participant->prayer_value = $participant->prayer_value === null ? null : (float) $participant->prayer_value;

            return $participant;
        });

        return Inertia::render('Dashboard/Staff/PracticalExam/Prayer', [
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'search' => $search,
            'assessedCount' => $assessedCount,
            'participants' => $participants,
        ]);
    }

    public function show(Request $request, int $participant): Response
    {
        $participantData = DB::table('exam_public_participants as participant')
            ->join('exam_public_sessions as session', 'session.id', '=', 'participant.exam_public_session_id')
            ->where('participant.id', $participant)
            ->where('participant.status', 'completed')
            ->first([
                'participant.id',
                'participant.participant_code',
                'participant.name',
                'participant.school_origin',
                'participant.exam_public_session_id',
                'session.title as session_title',
            ]);

        abort_unless($participantData, 404);

        $assessment = DB::table('exam_public_prayer_assessments as assessment')
            ->where('assessment.exam_public_participant_id', $participant)
            ->first([
                'assessment.points', 'assessment.score', 'assessment.percentage_score',
                'assessment.remarks', 'assessment.version', 'assessment.examiner_id',
                'assessment.assessed_at', 'assessment.updated_at',
            ]);

        return Inertia::render('Dashboard/Staff/PracticalExam/PrayerShow', [
            'participant' => $participantData,
            'assessment' => $assessment ? [
                'points' => json_decode($assessment->points, true),
                'score' => (int) $assessment->score,
                'value' => (float) $assessment->percentage_score,
                'remarks' => $assessment->remarks,
                'version' => (int) $assessment->version,
                'assessed_at' => $assessment->assessed_at,
                'updated_at' => $assessment->updated_at,
                'can_edit' => (int) $assessment->examiner_id === (int) $request->user()->id,
            ] : null,
        ]);
    }

    public function storeAssessment(Request $request, int $participant): RedirectResponse
    {
        $validated = $request->validate([
            'points' => ['required', 'array', 'size:17'],
            'points.*' => ['required', 'integer', 'between:0,2'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'version' => ['required', 'integer', 'min:0'],
        ]);

        if (! array_is_list($validated['points'])) {
            throw ValidationException::withMessages(['points' => 'Urutan 17 gerakan tidak valid.']);
        }

        $points = array_map(intval(...), $validated['points']);
        $score = array_sum($points);
        $remarks = trim($validated['remarks'] ?? '') ?: null;
        $examinerId = (int) $request->user()->id;

        DB::transaction(function () use ($participant, $validated, $points, $score, $remarks, $examinerId): void {
            $participantRecord = DB::table('exam_public_participants')
                ->where('id', $participant)
                ->lockForUpdate()
                ->first(['id', 'status']);

            abort_unless($participantRecord?->status === 'completed', 404);

            $existing = DB::table('exam_public_prayer_assessments')
                ->where('exam_public_participant_id', $participant)
                ->first();

            if ($existing && (int) $existing->examiner_id !== $examinerId) {
                abort(403, 'Penilaian peserta ini sudah menjadi tanggung jawab penguji lain.');
            }

            $encodedPoints = json_encode($points);

            if ($existing && (int) $validated['version'] <= (int) $existing->version
                && json_decode($existing->points, true) === $points && $existing->remarks === $remarks) {
                return;
            }

            if ((int) $validated['version'] !== (int) ($existing->version ?? 0)) {
                throw ValidationException::withMessages(['assessment' => 'Lembar sudah berubah. Muat ulang halaman sebelum menyimpan.']);
            }

            if ($existing) {
                DB::table('exam_public_prayer_assessments')->where('id', $existing->id)->update([
                    'points' => $encodedPoints,
                    'score' => $score,
                    'percentage_score' => round($score / 34 * 100, 2),
                    'remarks' => $remarks,
                    'version' => $existing->version + 1,
                    'updated_at' => now(),
                ]);

                return;
            }

            DB::table('exam_public_prayer_assessments')->insert([
                'exam_public_participant_id' => $participant,
                'examiner_id' => $examinerId,
                'points' => $encodedPoints,
                'score' => $score,
                'percentage_score' => round($score / 34 * 100, 2),
                'remarks' => $remarks,
                'version' => 1,
                'assessed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('staff.practical-exams.prayer.show', $participant)->with('success', 'Penilaian Praktik Sholat berhasil disimpan.');
    }
}
