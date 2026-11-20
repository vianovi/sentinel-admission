import { FormEvent, useMemo } from "react";
import { Head, Link, router } from "@inertiajs/react";
import Select from "react-select";
import DashboardLayout from "@/Layouts/DashboardLayout";
import PublicExamSummary from "@/Components/Exam/Admin/PublicExamSummary";
import { BackLink, EmptyState, ExamWorkspace, PageHeader, inputClass, labelClass, primaryButtonClass, secondaryButtonClass } from "@/Components/Dashboard/Admin/Exam/ExamAdminUi";
import { makeSelectStyles } from "@/Components/UI/selectStyles";
import { useTheme } from "@/context/ThemeContext";
import { useSessionState } from "@/hooks/useSessionState";

type Participant = {
    participant_id: number;
    participant_code: string;
    name: string;
    school_origin: string;
    session_title: string;
    quran_score: number | null;
    quran_examiner: string | null;
    quran_remarks: string | null;
    quran_assessed_at: string | null;
    prayer_score: number | null;
    prayer_value: number | null;
    prayer_examiner: string | null;
    prayer_remarks: string | null;
    prayer_assessed_at: string | null;
    practical_average: number | null;
    practical_status: "BELUM LENGKAP" | "LULUS" | "TIDAK LULUS";
};

type SessionOption = { id: number; title: string };
type Option = { value: string; label: string };
type PaginationLink = { url: string | null; label: string; active: boolean };
type Paginated<T> = { data: T[]; current_page: number; last_page: number; total: number; links: PaginationLink[] };
type Props = {
    participants: Paginated<Participant>;
    sessions: SessionOption[];
    filters: { session: number | null; search: string };
    stats: { total: number; completed: number; passed: number; pending: number; average_score: number | null };
};

export default function PracticalResults({ participants, sessions, filters, stats }: Props) {
    const { theme } = useTheme();
    const selectStyles = useMemo(() => makeSelectStyles(false, theme === "dark"), [theme]);
    const [search, setSearch] = useSessionState("admin:public-exams:practical-results:search", filters.search);
    const [session, setSession] = useSessionState("admin:public-exams:practical-results:session", filters.session ? String(filters.session) : "");
    const sessionOptions = useMemo<Option[]>(() => [{ value: "", label: "Semua sesi praktik" }, ...sessions.map((item) => ({ value: String(item.id), label: item.title }))], [sessions]);
    const query = { search: search.trim() || undefined, session: session || undefined };

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(route("admin.public-exams.results.practical.index"), query, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setSearch("");
        setSession("");
        router.get(route("admin.public-exams.results.practical.index"), {}, { preserveState: true, preserveScroll: true });
    };

    return <>
        <Head title="Rekap Ujian Praktik" />
        <ExamWorkspace active="sessions">
            <PageHeader
                title="Hasil Ujian Publik"
                badge="REKAP & EVALUASI KELULUSAN"
                description="Rekap nilai praktik Baca Quran dan Sholat. Nilai akhir adalah rata-rata keduanya; peserta lulus jika nilainya lebih dari 80."
                icon="fa-solid fa-square-poll-vertical"
                actions={<div className="flex flex-wrap gap-2"><a href={`${route("admin.public-exams.results.practical.export")}${toQueryString(query)}`} className={`${primaryButtonClass} bg-emerald-600 hover:bg-emerald-500`}><i className="fa-solid fa-file-excel" aria-hidden="true" /> Unduh XLSX</a><BackLink href="/dashboard/admin/public-exams/sessions" label="Kembali ke Sesi" /></div>}
            />

            <nav aria-label="Jenis hasil ujian" className="flex flex-wrap gap-2 border-b border-slate-200 pb-4 dark:border-white/10">
                <Link href={route("admin.public-exams.results.index")} className={`${secondaryButtonClass} min-h-10 px-4`}><i className="fa-solid fa-file-lines" aria-hidden="true" /> Hasil Ujian Tulis</Link>
                <Link href={route("admin.public-exams.results.practical.index")} className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-amber-500 px-4 text-sm font-bold text-slate-950 shadow-sm"><i className="fa-solid fa-person-praying" aria-hidden="true" /> Hasil Ujian Praktik</Link>
            </nav>

            <PublicExamSummary title="Ringkasan hasil ujian praktik" value={stats.total} label="peserta" description="Peserta yang selesai ujian tulis" items={[
                { label: "Nilai lengkap", value: stats.completed, description: "Quran dan Sholat telah dinilai" },
                { label: "Peserta lulus", value: stats.passed, description: "Rata-rata praktik > 80", tone: "success" },
                { label: "Menunggu penilaian", value: stats.pending, description: "Salah satu praktik belum dinilai", tone: "warning" },
            ]} progress={{ value: stats.passed, total: stats.total, label: `${stats.passed} dari ${stats.total} peserta lulus praktik` }} />

            <section aria-labelledby="practical-filter-title" className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
                <div><h2 id="practical-filter-title" className="text-sm font-black text-slate-900 dark:text-white">Filter rekap praktik</h2><p className="mt-1 text-xs text-slate-500 dark:text-slate-400">Hanya peserta yang telah menyelesaikan ujian tulis yang ditampilkan.</p></div>
                <form onSubmit={applyFilters} className="grid gap-3 lg:grid-cols-[1.4fr_1fr_auto] lg:items-end">
                    <div><label htmlFor="practical-search" className={labelClass}>Cari peserta</label><input id="practical-search" value={search} onChange={(event) => setSearch(event.target.value)} className={inputClass} placeholder="Nama, kode peserta, atau asal sekolah" /></div>
                    <div><label htmlFor="practical-session" className={labelClass}>Sesi ujian</label><Select inputId="practical-session" instanceId="practical-session" value={sessionOptions.find((option) => option.value === session) ?? sessionOptions[0]} options={sessionOptions} styles={selectStyles} onChange={(option) => setSession(option?.value ?? "")} isSearchable={false} /></div>
                    <div className="flex gap-2"><button type="submit" className={`${primaryButtonClass} min-h-11 px-4`}><i className="fa-solid fa-filter text-xs" aria-hidden="true" /> Terapkan</button><button type="button" onClick={resetFilters} className={`${secondaryButtonClass} min-h-11 px-3`} aria-label="Reset filter"><i className="fa-solid fa-rotate-left" aria-hidden="true" /></button></div>
                </form>
            </section>

            <section aria-labelledby="practical-list-title" className="space-y-4 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
                <div className="flex flex-col gap-1 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5 dark:border-white/10"><div><h2 id="practical-list-title" className="flex items-center gap-2 text-base font-bold text-slate-900 dark:text-white"><i className="fa-solid fa-users-rectangle text-amber-500" aria-hidden="true" /> Rekap nilai praktik <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">{participants.total}</span></h2><p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Rata-rata hanya tampil setelah nilai Quran dan Sholat sama-sama tersedia.</p></div><span className="text-xs font-semibold text-slate-500">Nilai lengkap rata-rata: {stats.average_score === null ? "—" : formatScore(stats.average_score)}</span></div>
                <div className="px-4 pb-4 sm:px-5 sm:pb-5">
                {participants.data.length === 0 ? <EmptyState icon="fa-solid fa-clipboard-list" title="Belum ada peserta praktik" description="Peserta akan muncul setelah menyelesaikan ujian tulis." /> : <div role="region" aria-label="Daftar rekap ujian praktik" tabIndex={0} className="overflow-x-auto rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/30 dark:border-white/10">
                    <table className="min-w-[1180px] w-full divide-y divide-slate-200 text-sm dark:divide-white/10">
                        <caption className="sr-only">Rekap nilai Quran dan Sholat, penguji, rata-rata, dan kelulusan praktik.</caption>
                        <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-white/5 dark:text-slate-400"><tr><th scope="col" className="px-4 py-3 text-left">Peserta</th><th scope="col" className="px-4 py-3 text-left">Sesi</th><th scope="col" className="px-4 py-3 text-right">Baca Quran</th><th scope="col" className="px-4 py-3 text-right">Praktik Sholat</th><th scope="col" className="px-4 py-3 text-right">Rata-rata</th><th scope="col" className="px-4 py-3 text-left">Status praktik</th><th scope="col" className="px-4 py-3 text-left">Keterangan</th></tr></thead>
                        <tbody className="divide-y divide-slate-100 dark:divide-white/10">{participants.data.map((participant) => <tr key={participant.participant_id} className="align-top transition hover:bg-slate-50/80 dark:hover:bg-white/[0.025]"><td className="px-4 py-3"><p className="font-bold text-slate-900 dark:text-white">{participant.name}</p><p className="mt-1 font-mono text-xs text-amber-700 dark:text-amber-300">{participant.participant_code}</p><p className="mt-1 text-xs text-slate-500">{participant.school_origin}</p></td><td className="px-4 py-3 text-slate-600 dark:text-slate-300">{participant.session_title}</td><AssessmentCell value={participant.quran_score} examiner={participant.quran_examiner} assessedAt={participant.quran_assessed_at} /><AssessmentCell value={participant.prayer_value} rawScore={participant.prayer_score} examiner={participant.prayer_examiner} assessedAt={participant.prayer_assessed_at} /><td className="px-4 py-3 text-right"><p className={`text-lg font-black ${participant.practical_status === "LULUS" ? "text-emerald-600 dark:text-emerald-300" : participant.practical_status === "TIDAK LULUS" ? "text-red-600 dark:text-red-300" : "text-slate-400"}`}>{participant.practical_average === null ? "—" : formatScore(participant.practical_average)}</p><p className="mt-1 text-xs text-slate-500">/ 100</p></td><td className="px-4 py-3"><Status value={participant.practical_status} /></td><td className="max-w-72 px-4 py-3 text-xs leading-5 text-slate-600 dark:text-slate-300"><p>{participant.quran_remarks ? `Quran: ${participant.quran_remarks}` : "Quran: —"}</p><p className="mt-1">{participant.prayer_remarks ? `Sholat: ${participant.prayer_remarks}` : "Sholat: —"}</p></td></tr>)}</tbody>
                    </table>
                </div>}
                {participants.links.length > 3 ? <nav aria-label="Halaman rekap praktik" className="mt-4 flex flex-wrap gap-2">{participants.links.map((link, index) => <Link key={`${link.label}-${index}`} href={link.url ?? "#"} className={`rounded-lg border px-3 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-500/30 ${link.active ? "border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300" : "border-slate-200 text-slate-600 hover:border-amber-500/60 dark:border-white/10 dark:text-slate-300"} ${!link.url ? "pointer-events-none opacity-40" : ""}`}>{decodePaginationLabel(link.label)}</Link>)}</nav> : null}
                </div>
            </section>
        </ExamWorkspace>
    </>;
}

function AssessmentCell({ value, rawScore, examiner, assessedAt }: { value: number | null; rawScore?: number | null; examiner: string | null; assessedAt: string | null }) {
    return <td className="px-4 py-3 text-right"><p className="text-lg font-black text-slate-900 dark:text-white">{value === null ? "—" : formatScore(value)}</p>{rawScore !== undefined && rawScore !== null ? <p className="mt-1 text-xs text-slate-500">Skor {rawScore}/34</p> : <p className="mt-1 text-xs text-slate-500">/ 100</p>}<p className="mt-2 text-xs font-semibold text-slate-600 dark:text-slate-300">{examiner ?? "Belum dinilai"}</p>{assessedAt ? <p className="mt-1 text-[11px] text-slate-400">{formatDate(assessedAt)}</p> : null}</td>;
}

function Status({ value }: { value: Participant["practical_status"] }) {
    const className = value === "LULUS" ? "border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300" : value === "TIDAK LULUS" ? "border-red-500/30 bg-red-500/10 text-red-700 dark:text-red-300" : "border-amber-500/30 bg-amber-500/10 text-amber-800 dark:text-amber-300";
    const icon = value === "LULUS" ? "fa-circle-check" : value === "TIDAK LULUS" ? "fa-circle-xmark" : "fa-clock";

    return <span className={`inline-flex items-center rounded-md border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide ${className}`}><i className={`fa-solid ${icon} mr-1.5`} aria-hidden="true" />{value === "BELUM LENGKAP" ? "Belum lengkap" : value}</span>;
}

function formatScore(value: number): string {
    return new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(value);
}

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
}

function decodePaginationLabel(label: string): string {
    return label.replace("&laquo;", "‹").replace("&raquo;", "›").replace("Previous", "Sebelumnya").replace("Next", "Berikutnya");
}

function toQueryString(values: Record<string, string | undefined>): string {
    const params = new URLSearchParams(Object.entries(values).filter(([, value]) => value !== undefined) as Array<[string, string]>);

    return params.size ? `?${params.toString()}` : "";
}

PracticalResults.layout = (page: React.ReactNode) => <DashboardLayout>{page}</DashboardLayout>;
