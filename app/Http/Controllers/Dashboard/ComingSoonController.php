<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ComingSoonController extends Controller
{
    private const FEATURES = [
        'candidate.info' => [
            'title' => 'Informasi SPMB',
            'description' => 'Pusat informasi pendaftaran akan dipakai untuk pengumuman dan panduan kandidat.',
            'back_url' => '/dashboard',
            'back_label' => 'Kembali ke Dashboard',
        ],
        'candidate.announcements' => [
            'title' => 'Pengumuman',
            'description' => 'Halaman pengumuman kandidat sedang disiapkan agar informasi SPMB punya ruang khusus yang lebih rapi.',
            'back_url' => '/dashboard',
            'back_label' => 'Kembali ke Dashboard',
        ],
        'candidate.help' => [
            'title' => 'Bantuan',
            'description' => 'Pusat bantuan kandidat akan dibuka setelah alur panduan dan kanal bantuan final.',
            'back_url' => '/dashboard',
            'back_label' => 'Kembali ke Dashboard',
        ],
        'candidate.status' => [
            'title' => 'Status Pendaftaran',
            'description' => 'Status kandidat masih ditampilkan di dashboard utama sampai halaman khususnya siap.',
            'back_url' => '/dashboard',
            'back_label' => 'Kembali ke Dashboard',
        ],
        'candidate.payment-history' => [
            'title' => 'Riwayat Pembayaran',
            'description' => 'Riwayat pembayaran kandidat sedang dipisahkan ke halaman khusus agar pelacakan transaksi lebih nyaman.',
            'back_url' => '/dashboard/pembayaran',
            'back_label' => 'Kembali ke Pembayaran',
        ],
        'candidate.selection-status' => [
            'title' => 'Status Seleksi',
            'description' => 'Status seleksi tetap dikendalikan backend dan akan tampil di halaman khusus setelah alurnya final.',
            'back_url' => '/dashboard/seleksi',
            'back_label' => 'Kembali ke Ujian Seleksi',
        ],
        'candidate.selection-result' => [
            'title' => 'Hasil Seleksi',
            'description' => 'Halaman hasil seleksi kandidat sedang dipersiapkan agar pengumuman hasil punya tampilan yang lebih jelas.',
            'back_url' => '/dashboard/seleksi',
            'back_label' => 'Kembali ke Ujian Seleksi',
        ],
        'staff.selection-status' => [
            'title' => 'Seleksi & Status',
            'description' => 'Workflow keputusan seleksi lanjutan belum diaktifkan sebagai halaman terpisah.',
            'back_url' => '/dashboard/staff',
            'back_label' => 'Kembali ke Dashboard Staff',
        ],
        'staff.calendar' => [
            'title' => 'Staff Kalender',
            'description' => 'Kalender operasional staff sedang disiapkan agar agenda verifikasi dan seleksi punya ruang khusus.',
            'back_url' => '/dashboard/staff',
            'back_label' => 'Kembali ke Dashboard Staff',
        ],
        'staff.feature-in-progress' => [
            'title' => 'Fitur Staff Sedang Disiapkan',
            'description' => 'Menu ini sudah disiapkan dalam dashboard Staff dan akan dibuka setelah alur operasionalnya selesai dikembangkan.',
            'back_url' => '/dashboard/staff',
            'back_label' => 'Kembali ke Dashboard Staff',
        ],
        'staff.exam-sessions' => [
            'title' => 'Sesi Ujian',
            'description' => 'Halaman sesi ujian untuk staff akan dibuka setelah kebutuhan monitoring sesi final.',
            'back_url' => '/dashboard/staff/exams/results',
            'back_label' => 'Kembali ke Hasil Ujian',
        ],
        'staff.reports' => [
            'title' => 'Laporan Umum',
            'description' => 'Rekap operasional umum akan disiapkan setelah kebutuhan laporan final.',
            'back_url' => '/dashboard/staff',
            'back_label' => 'Kembali ke Dashboard Staff',
        ],
        'staff.payment-recap' => [
            'title' => 'Rekap Pembayaran',
            'description' => 'Rekap pembayaran belum menjadi modul laporan penuh. Validasi pembayaran tetap tersedia di detail kandidat.',
            'back_url' => '/dashboard/staff',
            'back_label' => 'Kembali ke Dashboard Staff',
        ],
        'admin.selection-status' => [
            'title' => 'Seleksi & Status',
            'description' => 'Halaman keputusan seleksi admin akan dibuka setelah workflow seleksi dipastikan.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.calendar' => [
            'title' => 'Kalender SPMB',
            'description' => 'Kalender admin sedang disiapkan agar agenda SPMB lintas operasional bisa dipantau dari satu tempat.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.reports' => [
            'title' => 'Laporan Umum',
            'description' => 'Laporan admin belum diaktifkan agar tidak menampilkan data rekap yang belum final.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.announcements' => [
            'title' => 'Pengumuman',
            'description' => 'Pengelolaan pengumuman SPMB untuk admin sedang disiapkan setelah kebutuhan publikasi final.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.users' => [
            'title' => 'Pengguna',
            'description' => 'Daftar semua akun sistem akan disiapkan terpisah dari manajemen staff internal.',
            'back_url' => '/dashboard/admin/staff-list',
            'back_label' => 'Kembali ke Manajemen Staff',
        ],
        'admin.payment-recap' => [
            'title' => 'Rekap Pembayaran',
            'description' => 'Rekap pembayaran admin belum menjadi modul laporan penuh. Validasi bukti tetap tersedia di detail kandidat.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.programs' => [
            'title' => 'Program / Jalur',
            'description' => 'Pengaturan program dan jalur belum tersedia sebagai halaman admin mandiri.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
        'admin.settings' => [
            'title' => 'Pengaturan Sistem',
            'description' => 'Pengaturan sistem belum dibuka dari dashboard untuk menjaga konfigurasi tetap terkendali.',
            'back_url' => '/dashboard/admin',
            'back_label' => 'Kembali ke Dashboard Admin',
        ],
    ];

    public function __invoke(Request $request, string $feature): Response
    {
        $meta = self::FEATURES[$feature] ?? [
            'title' => 'Fitur Dashboard',
            'description' => 'Fitur ini belum tersedia untuk digunakan.',
            'back_url' => $this->dashboardUrl($request),
            'back_label' => 'Kembali ke Dashboard',
        ];

        return Inertia::render('Errors/NotFound', [
            'comingSoon' => true,
            'featureName' => $meta['title'],
            'description' => $meta['description'],
            'statusLabel' => 'Dalam Persiapan',
            'backUrl' => $meta['back_url'],
            'backLabel' => $meta['back_label'],
        ]);
    }

    private function dashboardUrl(Request $request): string
    {
        return match ($request->user()?->role) {
            'admin' => '/dashboard/admin',
            'staff' => '/dashboard/staff',
            default => '/dashboard',
        };
    }
}
