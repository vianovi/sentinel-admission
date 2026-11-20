<?php

namespace App\Http\Controllers\Dashboard\Admin\PublicExam;

use App\Http\Controllers\Controller;
use App\Services\Exam\PublicExamRecapTemplateService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PracticalExamResultsController extends Controller
{
    public function index(Request $request): Response
    {
        [$sessionId, $search] = $this->filters($request);

        $participants = $this->recapQuery($sessionId, $search)
            ->orderBy('participant.name')
            ->orderBy('participant.id')
            ->paginate(25)
            ->withQueryString();

        $participants->getCollection()->transform(fn (object $participant): array => $this->present($participant));

        $summaryQuery = $this->recapQuery($sessionId);
        $completedQuery = (clone $summaryQuery)
            ->whereNotNull('quran.id')
            ->whereNotNull('prayer.id');
        $passedQuery = (clone $completedQuery)
            ->whereRaw('((quran.score + prayer.percentage_score) / 2) > 80');

        return Inertia::render('Dashboard/Admin/PublicExam/PracticalResults', [
            'participants' => $participants,
            'sessions' => DB::table('exam_public_sessions')->orderByDesc('id')->get(['id', 'title']),
            'filters' => [
                'session' => $sessionId,
                'search' => $search,
            ],
            'stats' => [
                'total' => (clone $summaryQuery)->count('participant.id'),
                'completed' => (clone $completedQuery)->count('participant.id'),
                'passed' => (clone $passedQuery)->count('participant.id'),
                'pending' => (clone $summaryQuery)
                    ->where(fn (Builder $query) => $query->whereNull('quran.id')->orWhereNull('prayer.id'))
                    ->count('participant.id'),
                'average_score' => (clone $completedQuery)->avg(DB::raw('(quran.score + prayer.percentage_score) / 2')),
            ],
        ]);
    }

    public function export(Request $request, PublicExamRecapTemplateService $templateService): BinaryFileResponse
    {
        [$sessionId, $search] = $this->filters($request);
        $workbook = $templateService->generate($this->exportRows($sessionId, $search));

        return response()
            ->download($workbook['path'], $workbook['filename'], ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array{0: ?int, 1: string}
     */
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'session' => ['nullable', 'integer', 'exists:exam_public_sessions,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return [isset($filters['session']) ? (int) $filters['session'] : null, trim($filters['search'] ?? '')];
    }

    private function recapQuery(?int $sessionId, string $search = ''): Builder
    {
        return DB::table('exam_public_participants as participant')
            ->join('exam_public_sessions as session', 'session.id', '=', 'participant.exam_public_session_id')
            ->leftJoin('exam_public_quran_assessments as quran', 'quran.exam_public_participant_id', '=', 'participant.id')
            ->leftJoin('users as quran_examiner', 'quran_examiner.id', '=', 'quran.examiner_id')
            ->leftJoin('exam_public_prayer_assessments as prayer', 'prayer.exam_public_participant_id', '=', 'participant.id')
            ->leftJoin('users as prayer_examiner', 'prayer_examiner.id', '=', 'prayer.examiner_id')
            ->where('participant.status', 'completed')
            ->when($sessionId, fn (Builder $query) => $query->where('participant.exam_public_session_id', $sessionId))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('participant.name', 'like', $term)
                        ->orWhere('participant.participant_code', 'like', $term)
                        ->orWhere('participant.school_origin', 'like', $term);
                });
            })
            ->select([
                'participant.id as participant_id', 'participant.participant_code', 'participant.name', 'participant.school_origin', 'participant.address', 'participant.average_score', 'participant.is_passed', 'participant.exam_public_session_id',
                'session.title as session_title',
                'quran.id as quran_assessment_id', 'quran.score as quran_score', 'quran.remarks as quran_remarks', 'quran.assessed_at as quran_assessed_at',
                'quran_examiner.name as quran_examiner',
                'prayer.id as prayer_assessment_id', 'prayer.score as prayer_score', 'prayer.percentage_score as prayer_value', 'prayer.remarks as prayer_remarks', 'prayer.assessed_at as prayer_assessed_at',
                'prayer_examiner.name as prayer_examiner',
            ]);
    }

    /**
     * @return array{participant_id: int, participant_code: string, name: string, school_origin: string, session_title: string, quran_score: ?float, quran_examiner: ?string, quran_remarks: ?string, quran_assessed_at: mixed, prayer_score: ?int, prayer_value: ?float, prayer_examiner: ?string, prayer_remarks: ?string, prayer_assessed_at: mixed, practical_average: ?float, practical_status: string}
     */
    private function present(object $participant): array
    {
        $quranScore = $participant->quran_score === null ? null : (float) $participant->quran_score;
        $prayerScore = $participant->prayer_score === null ? null : (int) $participant->prayer_score;
        $prayerValue = $participant->prayer_value === null ? null : (float) $participant->prayer_value;
        $average = $quranScore === null || $prayerValue === null ? null : round(($quranScore + $prayerValue) / 2, 2);

        return [
            'participant_id' => (int) $participant->participant_id,
            'participant_code' => $participant->participant_code,
            'name' => $participant->name,
            'school_origin' => $participant->school_origin,
            'session_title' => $participant->session_title,
            'quran_score' => $quranScore,
            'quran_examiner' => $participant->quran_examiner,
            'quran_remarks' => $participant->quran_remarks,
            'quran_assessed_at' => $participant->quran_assessed_at,
            'prayer_score' => $prayerScore,
            'prayer_value' => $prayerValue,
            'prayer_examiner' => $participant->prayer_examiner,
            'prayer_remarks' => $participant->prayer_remarks,
            'prayer_assessed_at' => $participant->prayer_assessed_at,
            'practical_average' => $average,
            'practical_status' => $average === null ? 'BELUM LENGKAP' : ($average > 80 ? 'LULUS' : 'TIDAK LULUS'),
        ];
    }

    /**
     * @return array<int, array<int, float|int|string|null>>
     */
    private function exportRows(?int $sessionId, string $search): array
    {
        $rows = [];

        $this->recapQuery($sessionId, $search)
            ->orderBy('participant.id')
            ->chunkById(100, function ($participants) use (&$rows): void {
                $participantIds = $participants->pluck('participant_id');
                $sessionIds = $participants->pluck('exam_public_session_id')->unique();
                $attempts = DB::table('exam_public_subject_attempts')
                    ->whereIn('exam_public_participant_id', $participantIds)
                    ->whereIn('status', ['submitted', 'auto_submitted'])
                    ->orderByDesc('id')
                    ->get(['exam_public_participant_id', 'exam_public_subject_id', 'attempt_type', 'percentage_score'])
                    ->groupBy('exam_public_participant_id');
                $subjectsBySession = DB::table('exam_public_session_packages as assignment')
                    ->join('exam_public_packages as package', 'package.id', '=', 'assignment.exam_public_package_id')
                    ->join('exam_public_subjects as subject', 'subject.id', '=', 'assignment.exam_public_subject_id')
                    ->whereIn('assignment.exam_public_session_id', $sessionIds)
                    ->orderBy('assignment.sort_order')
                    ->get([
                        'assignment.exam_public_session_id', 'assignment.exam_public_subject_id',
                        'subject.name as subject_name', 'subject.code as subject_code',
                        'package.passing_score',
                    ])
                    ->groupBy('exam_public_session_id');

                foreach ($participants as $participant) {
                    $practical = $this->present($participant);
                    $written = $this->writtenColumns(
                        $participant,
                        $attempts->get($participant->participant_id, collect()),
                        $subjectsBySession->get($participant->exam_public_session_id, collect()),
                    );
                    $practicalNotes = collect([
                        $practical['quran_remarks'] ? 'Quran: '.$practical['quran_remarks'] : null,
                        $practical['prayer_remarks'] ? 'Sholat: '.$practical['prayer_remarks'] : null,
                    ])->filter()->implode('; ');

                    $rows[] = [
                        $practical['participant_code'], $practical['name'], $practical['school_origin'], $participant->address,
                        ...$written['subjects'],
                        $participant->average_score === null ? null : (float) $participant->average_score,
                        $participant->is_passed === null ? 'BELUM SELESAI' : ((bool) $participant->is_passed ? 'LULUS' : 'TIDAK LULUS'),
                        $written['notes'],
                        $practical['quran_score'], $practical['prayer_value'], $practical['practical_average'], $practical['practical_status'], $practicalNotes ?: null,
                    ];
                }
            }, 'participant.id', 'participant_id');

        return $rows;
    }

    /**
     * @return array{subjects: array<int, float|string|null>, notes: string}
     */
    private function writtenColumns(object $participant, \Illuminate\Support\Collection $attempts, \Illuminate\Support\Collection $subjects): array
    {
        $columns = array_fill(0, 20, null);
        $notes = [];

        foreach ($subjects as $subject) {
            $slot = $this->subjectSlot($subject);

            if ($slot === null) {
                continue;
            }

            $subjectAttempts = $attempts->where('exam_public_subject_id', $subject->exam_public_subject_id);
            $primary = $subjectAttempts->firstWhere('attempt_type', 'primary')?->percentage_score;
            $remedial = $subjectAttempts->where('attempt_type', 'remedial')->max('percentage_score');
            $effective = $primary === null ? null : max((float) $primary, (float) ($remedial ?? $primary));
            $threshold = $subject->passing_score === null ? null : (float) $subject->passing_score;
            $isPassed = $effective === null || $threshold === null ? null : $effective > $threshold;

            array_splice($columns, $slot * 5, 5, [
                $primary === null ? null : (float) $primary,
                $remedial === null ? null : (float) $remedial,
                $effective,
                $threshold,
                $isPassed === null ? 'BELUM ADA NILAI' : ($isPassed ? 'LULUS MAPEL' : 'TIDAK LULUS MAPEL'),
            ]);

            if ($isPassed === false) {
                $notes[] = $subject->subject_name.' di bawah ambang mapel; '.((bool) $participant->is_passed ? 'rata-rata akhir lulus' : 'rata-rata akhir belum lulus');
            }
        }

        return ['subjects' => $columns, 'notes' => implode('; ', $notes)];
    }

    private function subjectSlot(object $subject): ?int
    {
        $key = preg_replace('/[^A-Z0-9]/', '', strtoupper($subject->subject_code ?: $subject->subject_name));

        return match ($key) {
            'IPAS', 'ILMUPENGETAHUANALAMDANSOSIAL' => 0,
            'MTK', 'MATEMATIKA' => 1,
            'BINDO', 'BAHASAINDONESIA', 'INDONESIA' => 2,
            'PAIBP', 'PAI', 'PENDIDIKANAGAMAISLAM', 'PENDIDIKANAGAMAISLAMDANBUDIPEKERTI' => 3,
            default => null,
        };
    }
}
