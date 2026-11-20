/* Hallmark · pre-emit critique: P4 H4 E4 S5 R4 V3 · Staff workbench · Sentinel slate/amber */
import {
    inputClass,
    labelClass,
    PageHeader,
    primaryButtonClass,
} from '@/Components/Dashboard/Admin/Exam/ExamAdminUi';
import PublicExamSummary from '@/Components/Exam/Admin/PublicExamSummary';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, router, usePoll } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

type Session = { id: number; title: string };
type Participant = {
    id: number;
    participant_code: string;
    name: string;
    school_origin: string;
    completed_at: string | null;
    prayer_score: number | null;
    prayer_value: number | null;
    prayer_assessed_at: string | null;
};
type PageLink = { url: string | null; label: string; active: boolean };
type Props = {
    sessions: Session[];
    selectedSession: number | null;
    search: string;
    assessedCount: number;
    participants: { data: Participant[]; total: number; links: PageLink[] };
};

const pageUrl = '/dashboard/staff/practical-exams/prayer';
const movements = Array.from({ length: 17 }, (_, index) => index + 1);

export default function Prayer({
    sessions,
    selectedSession,
    search,
    assessedCount,
    participants,
}: Props) {
    const [sessionId, setSessionId] = useState(
        selectedSession ? String(selectedSession) : '',
    );
    const [query, setQuery] = useState(search);
    const [filtering, setFiltering] = useState(false);
    usePoll(10000, { only: ['participants', 'assessedCount'] });

    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setFiltering(true);
        router.get(
            pageUrl,
            {
                session: sessionId || undefined,
                search: query.trim() || undefined,
            },
            {
                preserveScroll: true,
                onFinish: () => setFiltering(false),
            },
        );
    };

    const selectedSessionTitle =
        sessions.find((session) => session.id === selectedSession)?.title ??
        'Belum ada sesi';

    return (
        <DashboardLayout>
            <Head title="Praktik Sholat | Staff" />
            <main className="min-w-0 space-y-5 pb-8 text-slate-900 dark:text-slate-100">
                <PageHeader
                    title="Praktik Sholat"
                    badge="STAFF · UJIAN PRAKTIK"
                    description="Peserta yang telah menyelesaikan seluruh mapel dalam sesi ujian publik."
                    icon="fa-solid fa-person-praying"
                    actions={
                        <span className="inline-flex items-center gap-2 rounded-lg border border-amber-400/30 bg-amber-400/10 px-3 py-2 text-xs font-bold text-amber-300">
                            <i
                                className="fa-solid fa-list"
                                aria-hidden="true"
                            />{' '}
                            Daftar peserta
                        </span>
                    }
                />

                <PublicExamSummary
                    title="Ringkasan praktik Sholat"
                    value={participants.total}
                    label="peserta selesai mapel"
                    description="Jumlah peserta pada sesi dan pencarian yang sedang ditampilkan."
                    items={[
                        {
                            label: 'Sesi dipilih',
                            value: selectedSessionTitle,
                            description: 'Sumber daftar peserta',
                        },
                        {
                            label: 'Sudah dinilai',
                            value: assessedCount,
                            description: 'Penilaian Sholat telah disimpan',
                            tone: 'success',
                        },
                        {
                            label: 'Gerakan Sholat',
                            value: movements.length,
                            description: 'Komponen pada lembar ujian',
                        },
                    ]}
                />

                <section
                    aria-labelledby="roster-heading"
                    className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-soft dark:border-white/10 dark:bg-slate-900"
                >
                    <div className="border-b border-slate-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <div className="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                            <div>
                                <h2
                                    id="roster-heading"
                                    className="font-display text-lg font-bold"
                                >
                                    Daftar peserta
                                </h2>
                                <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                    Pilih peserta untuk melihat lembar 17
                                    gerakan Sholat.
                                </p>
                            </div>
                            <span className="rounded-lg border border-amber-500/20 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-800 dark:text-amber-300">
                                {participants.total.toLocaleString('id-ID')}{' '}
                                peserta
                            </span>
                        </div>
                        <form
                            onSubmit={submitFilters}
                            className="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-soft dark:border-white/10 dark:bg-slate-900 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end"
                        >
                            <div className="min-w-0">
                                <label
                                    htmlFor="prayer-search"
                                    className={labelClass}
                                >
                                    Cari peserta
                                </label>
                                <div className="relative">
                                    <i
                                        className="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400"
                                        aria-hidden="true"
                                    />
                                    <input
                                        id="prayer-search"
                                        type="search"
                                        value={query}
                                        onChange={(event) =>
                                            setQuery(event.target.value)
                                        }
                                        placeholder="Nama atau kode peserta"
                                        maxLength={100}
                                        className={`${inputClass} pl-10`}
                                    />
                                </div>
                            </div>
                            <div className="min-w-0">
                                <label
                                    htmlFor="prayer-session"
                                    className={labelClass}
                                >
                                    Sesi ujian publik
                                </label>
                                <select
                                    id="prayer-session"
                                    value={sessionId}
                                    onChange={(event) =>
                                        setSessionId(event.target.value)
                                    }
                                    disabled={
                                        sessions.length === 0 || filtering
                                    }
                                    className={`${inputClass} disabled:opacity-60`}
                                >
                                    {sessions.length === 0 && (
                                        <option value="">
                                            Belum ada sesi selesai
                                        </option>
                                    )}
                                    {sessions.map((session) => (
                                        <option
                                            key={session.id}
                                            value={session.id}
                                        >
                                            {session.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <button
                                type="submit"
                                disabled={sessions.length === 0 || filtering}
                                className={`${primaryButtonClass} min-h-11 px-5`}
                            >
                                {filtering ? 'Memuat…' : 'Tampilkan'}
                            </button>
                        </form>
                    </div>

                    {participants.data.length === 0 ? (
                        <div className="px-6 py-14 text-center" role="status">
                            <i
                                className="fa-solid fa-users-slash text-2xl text-slate-400"
                                aria-hidden="true"
                            />
                            <h3 className="mt-3 font-semibold">
                                {sessions.length === 0
                                    ? 'Belum ada peserta yang menyelesaikan ujian publik'
                                    : 'Peserta tidak ditemukan'}
                            </h3>
                            <p className="mx-auto mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
                                {sessions.length === 0
                                    ? 'Daftar akan tersedia setelah peserta menyelesaikan seluruh mapel pada satu sesi.'
                                    : 'Coba ubah kata kunci atau pilih sesi lain.'}
                            </p>
                        </div>
                    ) : (
                        <div
                            className="overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-500"
                            role="region"
                            aria-label="Daftar peserta praktik Sholat"
                            tabIndex={0}
                        >
                            <table className="w-full min-w-[680px] border-collapse text-left text-sm">
                                <caption className="sr-only">
                                    Peserta yang telah menyelesaikan ujian
                                    publik pada sesi terpilih
                                </caption>
                                <thead className="bg-slate-50/80 text-slate-600 dark:bg-slate-800/50 dark:text-slate-300">
                                    <tr className="border-b border-slate-200 dark:border-slate-800">
                                        <th
                                            scope="col"
                                            className="px-5 py-3.5 font-semibold"
                                        >
                                            Peserta & ID
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-3.5 font-semibold"
                                        >
                                            Asal sekolah
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-3.5 font-semibold"
                                        >
                                            Praktik Sholat
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-3.5 text-center font-semibold"
                                        >
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                                    {participants.data.map((participant) => (
                                        <tr
                                            key={participant.id}
                                            className="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                        >
                                            <th
                                                scope="row"
                                                className="px-5 py-4 font-normal"
                                            >
                                                <span className="flex items-center gap-3.5">
                                                    <span
                                                        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/20 bg-amber-500/10 font-display text-sm font-bold text-amber-600 dark:text-amber-400"
                                                        aria-hidden="true"
                                                    >
                                                        {participant.name
                                                            .slice(0, 2)
                                                            .toUpperCase()}
                                                    </span>
                                                    <span className="min-w-0">
                                                        <span className="block text-base font-bold text-slate-900 dark:text-white">
                                                            {participant.name}
                                                        </span>
                                                        <span className="mt-0.5 inline-block rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                                                            #
                                                            {
                                                                participant.participant_code
                                                            }
                                                        </span>
                                                    </span>
                                                </span>
                                            </th>
                                            <td className="px-5 py-4 font-medium text-slate-700 dark:text-slate-300">
                                                {participant.school_origin}
                                            </td>
                                            <td className="px-5 py-4">
                                                {participant.prayer_assessed_at ? (
                                                    <span className="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                                        <span className="h-2 w-2 rounded-full bg-emerald-500" />
                                                        Sudah dinilai ·{' '}
                                                        {Number(
                                                            participant.prayer_value,
                                                        ).toLocaleString(
                                                            'id-ID',
                                                            {
                                                                maximumFractionDigits: 2,
                                                            },
                                                        )}
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                                                        Belum dinilai
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-5 py-4 text-center">
                                                <Link
                                                    href={`/dashboard/staff/practical-exams/prayer/${participant.id}`}
                                                    aria-label={`Buka lembar ${participant.name}`}
                                                    className="inline-flex min-h-10 items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 text-xs font-semibold text-amber-800 transition-colors hover:bg-amber-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-500 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20"
                                                >
                                                    <i
                                                        className="fa-solid fa-eye"
                                                        aria-hidden="true"
                                                    />
                                                    {participant.prayer_assessed_at
                                                        ? 'Lihat lembar'
                                                        : 'Nilai peserta'}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    {participants.data.length > 0 && (
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/50">
                            <p className="text-sm font-medium text-slate-500 dark:text-slate-400">
                                Menampilkan{' '}
                                <strong className="text-slate-900 dark:text-white">
                                    {participants.data.length}
                                </strong>{' '}
                                dari{' '}
                                <strong className="text-slate-900 dark:text-white">
                                    {participants.total}
                                </strong>{' '}
                                peserta
                            </p>
                            {participants.links.length > 3 && (
                                <nav
                                    aria-label="Halaman peserta"
                                    className="flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm dark:border-slate-700 dark:bg-slate-800"
                                >
                                    {participants.links.map((link, index) => {
                                        const label =
                                            index === 0
                                                ? 'Sebelumnya'
                                                : index ===
                                                    participants.links.length -
                                                        1
                                                  ? 'Berikutnya'
                                                  : link.label;
                                        return link.url ? (
                                            <Link
                                                key={index}
                                                href={link.url}
                                                preserveScroll
                                                className={`rounded-lg px-3 py-1.5 text-xs font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-500 ${link.active ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'}`}
                                            >
                                                {label}
                                            </Link>
                                        ) : (
                                            <span
                                                key={index}
                                                className="rounded-lg px-3 py-1.5 text-xs text-slate-400"
                                            >
                                                {label}
                                            </span>
                                        );
                                    })}
                                </nav>
                            )}
                        </div>
                    )}
                </section>
            </main>
        </DashboardLayout>
    );
}
