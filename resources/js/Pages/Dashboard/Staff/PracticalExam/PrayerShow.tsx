/* Hallmark · pre-emit critique: P4 H4 E4 S5 R5 V3 · Staff assessment · Sentinel slate/amber */
import {
    FlashMessage,
    PageHeader,
    primaryButtonClass,
} from '@/Components/Dashboard/Admin/Exam/ExamAdminUi';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    calculatePrayerScore,
    PRAYER_MAX_SCORE,
    PRAYER_MOVEMENT_COUNT,
} from './prayerScore';

type Participant = {
    id: number;
    participant_code: string;
    name: string;
    school_origin: string;
    exam_public_session_id: number;
    session_title: string;
};
type Assessment = {
    points: number[];
    score: number;
    value: number;
    remarks: string | null;
    version: number;
    assessed_at: string;
    updated_at: string;
    can_edit: boolean;
};
type Props = {
    participant: Participant;
    assessment: Assessment | null;
    flash: { success?: string | null; error?: string | null };
};

const movements = Array.from(
    { length: PRAYER_MOVEMENT_COUNT },
    (_, index) => index + 1,
);
const valueFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 2,
});

export default function PrayerShow(props: Props) {
    return <AssessmentPage key={props.assessment?.version ?? 0} {...props} />;
}

function AssessmentPage({ participant, assessment, flash }: Props) {
    const form = useForm({
        points:
            assessment?.points ??
            Array<number | null>(PRAYER_MOVEMENT_COUNT).fill(null),
        remarks: assessment?.remarks ?? '',
        version: assessment?.version ?? 0,
    });
    const result = calculatePrayerScore(form.data.points);
    const canEdit = assessment?.can_edit ?? true;

    const setMovementPoint = (index: number, point: number) => {
        form.setData(
            'points',
            form.data.points.map((value, movementIndex) =>
                movementIndex === index ? point : value,
            ),
        );
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(
            route(
                'staff.practical-exams.prayer.assessment.store',
                participant.id,
            ),
            { preserveScroll: true },
        );
    };

    return (
        <DashboardLayout>
            <Head title={`Lembar Praktik Sholat · ${participant.name}`} />
            <main className="min-w-0 space-y-5 pb-8 text-slate-900 dark:text-slate-100">
                <PageHeader
                    title="Lembar Praktik Sholat"
                    badge="STAFF · UJIAN PRAKTIK"
                    description="Berikan poin 0, 1, atau 2 pada setiap gerakan. Nilai dihitung otomatis setelah semuanya terisi."
                    icon="fa-solid fa-person-praying"
                    actions={
                        <Link
                            href={`/dashboard/staff/practical-exams/prayer?session=${participant.exam_public_session_id}`}
                            className="inline-flex min-h-11 items-center gap-2 rounded-lg border border-white/20 px-4 text-sm font-semibold text-white transition-colors hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400"
                        >
                            <i
                                className="fa-solid fa-arrow-left"
                                aria-hidden="true"
                            />{' '}
                            Daftar peserta
                        </Link>
                    }
                />
                <FlashMessage value={flash?.success} type="success" />
                <FlashMessage
                    value={flash?.error ?? Object.values(form.errors)[0]}
                />

                <section
                    aria-labelledby="participant-heading"
                    className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft dark:border-white/10 dark:bg-slate-900"
                >
                    <div className="border-b border-slate-200 bg-slate-50/80 p-5 dark:border-slate-800 dark:bg-slate-800/50">
                        <p className="text-xs font-bold uppercase tracking-wide text-amber-700 dark:text-amber-300">
                            Identitas peserta
                        </p>
                        <h2
                            id="participant-heading"
                            className="mt-1 font-display text-xl font-bold"
                        >
                            {participant.name}
                        </h2>
                        <p className="mt-1 font-mono text-xs text-slate-500 dark:text-slate-400">
                            #{participant.participant_code}
                        </p>
                    </div>
                    <dl className="grid gap-3 p-5 sm:grid-cols-3">
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                            <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                Sesi ujian
                            </dt>
                            <dd className="mt-1 font-semibold">
                                {participant.session_title}
                            </dd>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                            <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                Asal sekolah
                            </dt>
                            <dd className="mt-1 font-semibold">
                                {participant.school_origin}
                            </dd>
                        </div>
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/50">
                            <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                Status lembar
                            </dt>
                            <dd
                                className={`mt-1 font-semibold ${assessment ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300'}`}
                            >
                                {assessment ? 'Sudah dinilai' : 'Belum dinilai'}
                            </dd>
                        </div>
                    </dl>
                </section>

                <form
                    action={route(
                        'staff.practical-exams.prayer.assessment.store',
                        participant.id,
                    )}
                    method="post"
                    onSubmit={submit}
                    aria-labelledby="scoring-heading"
                    className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft dark:border-white/10 dark:bg-slate-900"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-200 p-5 dark:border-slate-800">
                        <div>
                            <h2
                                id="scoring-heading"
                                className="font-display text-lg font-bold"
                            >
                                Penilaian gerakan Sholat
                            </h2>
                            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                17 gerakan · maksimal 2 poin per gerakan
                            </p>
                        </div>
                        <span
                            className="rounded-lg border border-amber-500/20 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-800 dark:text-amber-300"
                            role="status"
                            aria-live="polite"
                        >
                            {result.filled} / {PRAYER_MOVEMENT_COUNT} terisi
                        </span>
                    </div>
                    <div className="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                        {movements.map((movement, index) => (
                            <fieldset
                                key={movement}
                                className="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/40"
                            >
                                <legend className="px-1 text-sm font-bold">
                                    Gerakan {movement}
                                </legend>
                                <div className="mt-2 grid grid-cols-3 gap-2">
                                    {[0, 1, 2].map((point) => (
                                        <label
                                            key={point}
                                            className={`flex min-h-11 items-center justify-center gap-2 rounded-lg border px-2 text-sm font-semibold transition-colors focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-500/20 ${canEdit ? 'cursor-pointer' : 'cursor-default'} ${form.data.points[index] === point ? 'border-amber-500 bg-amber-50 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200' : 'border-slate-200 bg-white text-slate-700 hover:border-amber-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200'}`}
                                        >
                                            <input
                                                type="radio"
                                                name={`movement-${movement}`}
                                                value={point}
                                                checked={
                                                    form.data.points[index] ===
                                                    point
                                                }
                                                onChange={() =>
                                                    setMovementPoint(
                                                        index,
                                                        point,
                                                    )
                                                }
                                                required
                                                disabled={
                                                    !canEdit || form.processing
                                                }
                                                className="accent-amber-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-500"
                                            />
                                            {point}
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                        ))}
                    </div>
                    <div className="border-t border-slate-200 bg-slate-50/80 p-5 dark:border-slate-800 dark:bg-slate-800/50">
                        <dl className="grid gap-3 sm:grid-cols-3">
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Skor{' '}
                                    {form.isDirty || !assessment
                                        ? 'sementara'
                                        : 'tersimpan'}
                                </dt>
                                <dd className="mt-1 font-display text-2xl font-bold">
                                    {result.score}{' '}
                                    <span className="text-base font-medium text-slate-500">
                                        / {PRAYER_MAX_SCORE}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Nilai akhir
                                </dt>
                                <dd className="mt-1 font-display text-2xl font-bold text-amber-700 dark:text-amber-300">
                                    {result.value === null
                                        ? '—'
                                        : valueFormatter.format(result.value)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Rumus
                                </dt>
                                <dd className="mt-1 font-semibold">
                                    Skor ÷ {PRAYER_MAX_SCORE} × 100
                                </dd>
                            </div>
                        </dl>
                        <div className="mt-5">
                            <label
                                htmlFor="prayer-remarks"
                                className="block text-sm font-semibold text-slate-700 dark:text-slate-200"
                            >
                                Keterangan{' '}
                                <span className="font-normal text-slate-500 dark:text-slate-400">
                                    (opsional)
                                </span>
                            </label>
                            <p
                                id="prayer-remarks-help"
                                className="mt-1 text-xs text-slate-500 dark:text-slate-400"
                            >
                                Catatan penguji untuk peserta ini, maksimal
                                1.000 karakter.
                            </p>
                            <textarea
                                id="prayer-remarks"
                                name="remarks"
                                value={form.data.remarks}
                                onChange={(event) =>
                                    form.setData('remarks', event.target.value)
                                }
                                maxLength={1000}
                                rows={3}
                                disabled={!canEdit || form.processing}
                                aria-describedby="prayer-remarks-help"
                                placeholder="Tulis catatan hasil praktik bila diperlukan"
                                className="mt-2 min-h-24 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20 disabled:opacity-70 dark:border-slate-600 dark:bg-slate-900 dark:text-white"
                            />
                        </div>
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4 dark:border-slate-700">
                            <p className="text-sm text-slate-600 dark:text-slate-300">
                                {!canEdit
                                    ? 'Lembar ini sudah dinilai oleh akun penguji lain. Hanya penguji asal yang dapat mengubahnya.'
                                    : result.value === null
                                      ? 'Lengkapi 17 gerakan sebelum menyimpan.'
                                      : form.isDirty || !assessment
                                        ? 'Perubahan belum disimpan.'
                                        : 'Penilaian tersimpan dan akan muncul di daftar peserta.'}
                            </p>
                            {canEdit && (
                                <button
                                    type="submit"
                                    disabled={
                                        form.processing ||
                                        Boolean(assessment && !form.isDirty)
                                    }
                                    className={`${primaryButtonClass} min-h-11 px-5 disabled:cursor-not-allowed disabled:opacity-60`}
                                >
                                    {form.processing
                                        ? 'Menyimpan…'
                                        : assessment
                                          ? 'Simpan perubahan'
                                          : 'Simpan penilaian'}
                                </button>
                            )}
                        </div>
                    </div>
                </form>
            </main>
        </DashboardLayout>
    );
}
