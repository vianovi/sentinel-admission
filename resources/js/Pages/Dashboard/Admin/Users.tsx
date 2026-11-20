import React, { useEffect, useState, type ReactNode } from "react";
import { Head, router, useForm, usePage } from "@inertiajs/react";
import DashboardLayout from "@/Layouts/DashboardLayout";
import Pagination from "@/Components/Dashboard/Admin/Users/UserPagination";
import UserStatCards from "@/Components/Dashboard/Admin/Users/UserStatCards";
import UserCharts from "@/Components/Dashboard/Admin/Users/UserCharts";
import UserFilters from "@/Components/Dashboard/Admin/Users/UserFilters";
import UserTable from "@/Components/Dashboard/Admin/Users/UserTable";
import { useSessionState } from "@/hooks/useSessionState";
import { FlashMessage, PageHeader, primaryButtonClass, inputClass, labelClass, secondaryButtonClass } from "@/Components/Dashboard/Admin/Exam/ExamAdminUi";
import PublicExamSummary from "@/Components/Exam/Admin/PublicExamSummary";
import type { PageProps } from "@/types";

type UserData = {
    id: number;
    identifier: string;
    name: string;
    email: string;
    role: string;
    whatsapp_number: string | null;
    is_active: boolean;
    account_status: string;
    program_choice: string | null;
    created_at: string;
};

type Props = {
    users: {
        data: UserData[];
        links: any[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    filters: Record<string, string>;
    programChoices: string[];
    stats: {
        total: number;
        active: number;
        suspended: number;
        pending_verification: number;
        role_distribution: { candidate: number; student: number; staff: number; admin: number };
        registration_trend: { month: string; total: number }[];
    };
    flash: { success?: string; error?: string };
};

export default function Users({ users, filters = {}, programChoices, stats, flash }: Props) {
    const { errors: pageErrors } = usePage<PageProps>().props;
    const [showStaffForm, setShowStaffForm] = useState(false);
    const staffForm = useForm({ name: "", email: "", whatsapp_number: "", password: "", password_confirmation: "" });
    const [search, setSearch] = useSessionState("admin:users:search", filters.search || "");
    const [roleFilter, setRoleFilter] = useSessionState("admin:users:role", filters.role || "all");
    const [statusFilter, setStatusFilter] = useSessionState("admin:users:status", filters.status || "all");
    const [programFilter, setProgramFilter] = useSessionState("admin:users:program", filters.program_choice || "all");
    const [sort, setSort] = useSessionState("admin:users:sort", typeof filters.sort === 'string' ? filters.sort : "terbaru");
    const [processingId, setProcessingId] = useState<number | null>(null);

    useEffect(() => {
        const timer = setTimeout(() => {
            router.get(
                route("admin.users.index"),
                { search, role: roleFilter, status: statusFilter, program_choice: programFilter, sort },
                { preserveState: true, preserveScroll: true, replace: true }
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, roleFilter, statusFilter, programFilter, sort]);

    const handleToggleStatus = (user: UserData) => {
        if (!confirm(`Apakah Anda yakin ingin ${user.is_active ? 'MENANGGUHKAN (suspend)' : 'MENGAKTIFKAN'} akun ${user.name}?`)) {
            return;
        }

        setProcessingId(user.id);
        router.post(route("admin.users.toggle-status", user.id), {}, {
            preserveScroll: true,
            onFinish: () => setProcessingId(null)
        });
    };

    const submitStaff = (event: React.FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        staffForm.post(route("admin.users.store"), {
            preserveScroll: true,
            onSuccess: () => {
                staffForm.reset();
                setShowStaffForm(false);
            },
        });
    };

    const statusChartData = [
        { name: 'Kandidat', value: stats.role_distribution.candidate, color: '#f59e0b' },
        { name: 'Mahasiswa', value: stats.role_distribution.student, color: '#3b82f6' },
        { name: 'Staf', value: stats.role_distribution.staff, color: '#6366f1' },
        { name: 'Admin', value: stats.role_distribution.admin, color: '#8b5cf6' },
    ];

    return (
        <>
            <Head title="Manajemen Pengguna" />

            <main className="min-w-0 space-y-5 pb-8">
                <PageHeader title="Manajemen Pengguna" badge="ADMIN · AKUN & AKSES" description="Kelola akun portal dan siapkan penguji untuk ujian praktik." icon="fa-solid fa-users" actions={<button type="button" onClick={() => setShowStaffForm(true)} className={primaryButtonClass}><i className="fa-solid fa-user-plus" /> Tambah Staff Baru</button>} />
                <FlashMessage value={flash?.success} type="success" />
                <FlashMessage value={flash?.error ?? pageErrors.name ?? pageErrors.email ?? pageErrors.password} />

                <PublicExamSummary title="Ringkasan pengguna" value={stats.total} label="akun terdaftar" description="Distribusi akun portal saat ini" items={[{ label: "Staff aktif", value: stats.role_distribution.staff, description: "Siap menguji peserta", tone: "success" }, { label: "Admin", value: stats.role_distribution.admin, description: "Pengelola sistem" }, { label: "Nonaktif", value: stats.suspended, description: "Perlu ditinjau", tone: "warning" }]} progress={{ value: stats.active, total: stats.total, label: `${stats.active} dari ${stats.total} akun aktif` }} />

                <UserStatCards stats={stats} />
                
                <UserCharts statusChartData={statusChartData} trendData={stats.registration_trend} />

                {/* Main Table Card */}
                <div className="rounded-2xl border border-slate-200 bg-white shadow-soft dark:border-white/10 dark:bg-slate-900 overflow-hidden flex flex-col">
                    <div className="border-b border-slate-100 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <UserFilters 
                            search={search} setSearch={setSearch}
                            roleFilter={roleFilter} setRoleFilter={setRoleFilter}
                            statusFilter={statusFilter} setStatusFilter={setStatusFilter}
                            programFilter={programFilter} setProgramFilter={setProgramFilter}
                            sort={sort} setSort={setSort}
                            programChoices={programChoices}
                        />
                    </div>

                    <UserTable 
                        users={users.data} 
                        processingId={processingId} 
                        handleToggleStatus={handleToggleStatus} 
                    />

                    {users.data.length > 0 && (
                        <div className="border-t border-slate-100 bg-slate-50/50 p-5 dark:border-slate-800 dark:bg-slate-900/50 flex items-center justify-between">
                            <span className="text-sm font-medium text-slate-500 dark:text-slate-400">
                                Menampilkan <span className="font-bold text-slate-900 dark:text-white">{users.from}</span> - <span className="font-bold text-slate-900 dark:text-white">{users.to}</span> dari <span className="font-bold text-slate-900 dark:text-white">{users.total}</span> pengguna
                            </span>
                            <Pagination links={users.links} />
                        </div>
                    )}
                </div>
                {showStaffForm && <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4" role="dialog" aria-modal="true" aria-labelledby="staff-form-title"><form onSubmit={submitStaff} className="w-full max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-[#171f33]"><div className="flex items-start justify-between gap-4"><div><p className="text-xs font-bold uppercase tracking-wide text-amber-500">Akun penguji</p><h2 id="staff-form-title" className="mt-1 text-lg font-black text-slate-900 dark:text-white">Tambah Staff Baru</h2><p className="mt-1 text-sm text-slate-500 dark:text-slate-400">Staff dapat digunakan untuk mengelola dan menilai ujian praktik.</p></div><button type="button" onClick={() => setShowStaffForm(false)} className="text-slate-400 hover:text-slate-700 dark:hover:text-white" aria-label="Tutup"><i className="fa-solid fa-xmark" /></button></div>{([['name', 'Nama lengkap', 'text'], ['email', 'Email', 'email'], ['whatsapp_number', 'Nomor WhatsApp', 'tel'], ['password', 'Password', 'password'], ['password_confirmation', 'Konfirmasi password', 'password']] as const).map(([name, label, type]) => <div key={name}><label htmlFor={`staff-${name}`} className={labelClass}>{label}</label><input id={`staff-${name}`} type={type} value={staffForm.data[name]} onChange={(event) => staffForm.setData(name, event.target.value)} className={inputClass} autoComplete={type === 'password' ? 'new-password' : undefined} />{staffForm.errors[name] && <p className="mt-1 text-xs font-semibold text-rose-500">{staffForm.errors[name]}</p>}</div>)}<div className="flex justify-end gap-2"><button type="button" onClick={() => setShowStaffForm(false)} className={secondaryButtonClass}>Batal</button><button type="submit" disabled={staffForm.processing} className={primaryButtonClass}>{staffForm.processing ? 'Menyimpan…' : 'Simpan Staff'}</button></div></form></div>}
            </main>
        </>
    );
}

Users.layout = (page: ReactNode) => <DashboardLayout>{page}</DashboardLayout>;
