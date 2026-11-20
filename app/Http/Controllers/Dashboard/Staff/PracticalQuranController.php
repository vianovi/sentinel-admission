<?php

namespace App\Http\Controllers\Dashboard\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PracticalQuranController extends Controller
{
    public function __invoke(Request $request): Response
    {
        [$sessions, $selectedSession, $search, $query] = $this->rosterQuery($request);
        $assessedCount = (clone $query)->whereNotNull('assessment.id')->count('participant.id');
        $participants = $query->orderBy('participant.name')->paginate(20, [
            'participant.id', 'participant.participant_code', 'participant.name', 'participant.school_origin',
            'assessment.score as quran_score', 'assessment.assessed_at as quran_assessed_at',
        ])->withQueryString();

        return Inertia::render('Dashboard/Staff/PracticalExam/Quran', compact('sessions', 'selectedSession', 'search', 'assessedCount', 'participants'));
    }

    public function show(Request $request, int $participant): Response
    {
        $participantData = DB::table('exam_public_participants as participant')->join('exam_public_sessions as session', 'session.id', '=', 'participant.exam_public_session_id')->where('participant.id', $participant)->where('participant.status', 'completed')->first([
            'participant.id', 'participant.participant_code', 'participant.name', 'participant.school_origin', 'participant.exam_public_session_id', 'session.title as session_title',
        ]);
        abort_unless($participantData, 404);
        $assessment = DB::table('exam_public_quran_assessments')->where('exam_public_participant_id', $participant)->first();

        return Inertia::render('Dashboard/Staff/PracticalExam/QuranShow', [
            'participant' => $participantData,
            'assessment' => $assessment ? [
                'tajwid' => (int) $assessment->tajwid, 'makhorijul' => (int) $assessment->makhorijul, 'fluency' => (int) $assessment->fluency,
                'score' => (int) $assessment->score, 'remarks' => $assessment->remarks, 'version' => (int) $assessment->version,
                'can_edit' => (int) $assessment->examiner_id === (int) $request->user()->id,
            ] : null,
        ]);
    }

    public function storeAssessment(Request $request, int $participant): RedirectResponse
    {
        $validated = $request->validate([
            'tajwid' => ['required', 'integer', 'between:0,30'], 'makhorijul' => ['required', 'integer', 'between:0,30'],
            'fluency' => ['required', 'integer', 'between:0,40'], 'remarks' => ['nullable', 'string', 'max:1000'], 'version' => ['required', 'integer', 'min:0'],
        ]);
        $examinerId = (int) $request->user()->id;
        DB::transaction(function () use ($participant, $validated, $examinerId): void {
            abort_unless(DB::table('exam_public_participants')->where('id', $participant)->where('status', 'completed')->exists(), 404);
            $existing = DB::table('exam_public_quran_assessments')->where('exam_public_participant_id', $participant)->lockForUpdate()->first();
            if ($existing && (int) $existing->examiner_id !== $examinerId) {
                abort(403, 'Penilaian peserta ini sudah menjadi tanggung jawab penguji lain.');
            }
            if ((int) $validated['version'] !== (int) ($existing->version ?? 0)) {
                throw ValidationException::withMessages(['assessment' => 'Lembar sudah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
            $data = ['tajwid' => $validated['tajwid'], 'makhorijul' => $validated['makhorijul'], 'fluency' => $validated['fluency'], 'score' => $validated['tajwid'] + $validated['makhorijul'] + $validated['fluency'], 'remarks' => trim($validated['remarks'] ?? '') ?: null, 'version' => ($existing->version ?? 0) + 1, 'updated_at' => now()];
            if ($existing) {
                DB::table('exam_public_quran_assessments')->where('id', $existing->id)->update($data);
            } else {
                DB::table('exam_public_quran_assessments')->insert($data + ['exam_public_participant_id' => $participant, 'examiner_id' => $examinerId, 'assessed_at' => now(), 'created_at' => now()]);
            }
        }, 3);

        return redirect()->route('staff.practical-exams.quran.show', $participant)->with('success', 'Penilaian Praktik Membaca Quran berhasil disimpan.');
    }

    private function rosterQuery(Request $request): array
    {
        $filters = $request->validate(['session' => ['nullable', 'integer', 'exists:exam_public_sessions,id'], 'search' => ['nullable', 'string', 'max:100']]);
        $sessions = DB::table('exam_public_sessions as session')->whereExists(fn ($query) => $query->selectRaw('1')->from('exam_public_participants as participant')->whereColumn('participant.exam_public_session_id', 'session.id')->where('participant.status', 'completed'))->orderByDesc('session.id')->get(['session.id', 'session.title']);
        $selectedSession = isset($filters['session']) ? (int) $filters['session'] : $sessions->first()?->id;
        $search = trim($filters['search'] ?? '');
        $query = DB::table('exam_public_participants as participant')->leftJoin('exam_public_quran_assessments as assessment', 'assessment.exam_public_participant_id', '=', 'participant.id')->where('participant.status', 'completed')->when($selectedSession, fn ($q) => $q->where('participant.exam_public_session_id', $selectedSession))->when(! $selectedSession, fn ($q) => $q->whereRaw('1 = 0'))->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('participant.name', 'like', '%'.$search.'%')->orWhere('participant.participant_code', 'like', '%'.$search.'%')));

        return [$sessions, $selectedSession, $search, $query];
    }
}
