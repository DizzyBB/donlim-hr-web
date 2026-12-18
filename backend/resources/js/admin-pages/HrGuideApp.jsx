import React, { useMemo, useState } from 'react';
import {
    ArrowUpRight,
    Award,
    BookOpen,
    Brain,
    Briefcase,
    CheckCircle2,
    Search,
    ShieldCheck,
} from 'lucide-react';

const GUIDE_SECTIONS = [
    {
        id: 'recruitment',
        category: 'Rekrutmen & ATS',
        icon: Briefcase,
        accent: 'bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400',
        title: '1. Alur Rekrutmen End-to-End (ATS)',
        summary: 'Dari permintaan tenaga kerja (MRF) hingga karyawan baru siap bekerja hari pertama.',
        steps: [
            {
                name: 'Kebutuhan Rekrutmen (MRF)',
                desc: 'Buat permintaan tenaga kerja dari departemen, setujui kebutuhan, lalu klik tombol 1-klik "Buat Lowongan" untuk memublikasikannya.',
                href: '/admin/kebutuhan-rekrutmen',
            },
            {
                name: 'Lamaran & Import Kandidat Excel',
                desc: 'Terima lamaran otomatis dari portal karier atau unggah pelamar walk-in/job fair menggunakan tombol Template & Import Kandidat (Excel).',
                href: '/admin/lamarans',
            },
            {
                name: 'Recruitment Pipeline (Kanban)',
                desc: 'Pantau dan geser kandidat lintas tahap seleksi (Terkirim → Screening → Psikotes → Interview → Berkas & MCU → Offering → Diterima).',
                href: '/admin/recruitment-pipeline',
            },
            {
                name: 'Interview & Pemberkasan MCU',
                desc: 'Catat jadwal dan skor evaluasi (Teknis, Komunikasi, Sikap) pada menu Interview, lalu verifikasi dokumen & upload hasil MCU.',
                href: '/admin/interviews',
            },
            {
                name: 'Offering Letter PDF & Onboarding',
                desc: 'Terbitkan Offering Letter PDF resmi, lalu klik "Terima & Onboarding" untuk otomatis membuat Master Karyawan (NIK) dan checklist hari pertama.',
                href: '/admin/offerings',
            },
        ],
    },
    {
        id: 'psikotes',
        category: 'Psikotes & Ujian',
        icon: Brain,
        accent: 'bg-info-50 text-info-600 dark:bg-info-500/15 dark:text-info-400',
        title: '2. Psikotes, Penilaian Otomatis & Token by Role',
        summary: 'Pemisahan paket & token psikotes kandidat vs ujian karyawan dengan koreksi nilai instan.',
        steps: [
            {
                name: 'Paket Psikotes (Standar & Kraepelin)',
                desc: 'Susun paket soal psikotes terpisah dari Daftar Ujian karyawan pada menu Psikotes.',
                href: '/admin/psikotes',
            },
            {
                name: 'Manajemen Token by Role',
                desc: 'Kode PSI-XXXXXX khusus untuk Psikotes Kandidat dan UJN-XXXXXX khusus untuk Ujian Karyawan — terfilter otomatis berdasarkan hak akses peran.',
                href: '/admin/ujian-tokens',
            },
            {
                name: 'Penilaian Psikotes Otomatis',
                desc: 'Nilai PG, PG Kompleks, Benar/Salah, dan tes Kraepelin terhitung otomatis berdasarkan standar KKM (default 70).',
                href: '/admin/hasil-psikotes',
            },
        ],
    },
    {
        id: 'training',
        category: 'Training & Sertifikat',
        icon: Award,
        accent: 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400',
        title: '3. Training Management, Ikatan Dinas & Sertifikat',
        summary: 'Pengelolaan TNA, jadwal ruang training, perjanjian ikatan dinas, dan pengingat masa berlaku lisensi.',
        steps: [
            {
                name: 'TNA, Request Training & Kalender Ruangan',
                desc: 'Kelola rencana tahunan di TNA, ajukan permohonan (dengan Estimasi Anggaran IDR untuk tipe Eksternal), dan pantau bentrok ruangan di Kalender Pelatihan.',
                href: '/admin/calendar-training',
            },
            {
                name: 'Perjanjian Pelatihan & Aturan Kompensasi',
                desc: 'Catat ikatan dinas karyawan beserta biaya pelatihan; nominal & status pembayaran kompensasi tersinkronisasi otomatis antar kedua menu.',
                href: '/admin/training-agreements',
            },
            {
                name: 'Data Sertifikat & Pengingat Kedaluwarsa',
                desc: 'Unggah multi-lampiran lisensi, pantau status Expired / H-60 / H-90 langsung dari widget Dashboard dan notifikasi harian pukul 08.00 WIB.',
                href: '/admin/certificates',
            },
        ],
    },
    {
        id: 'governance',
        category: 'Tata Kelola & AI',
        icon: ShieldCheck,
        accent: 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400',
        title: '4. Tata Kelola, Keamanan, Trash & Analisis AI',
        summary: 'Kontrol RBAC, pemulihan data terhapus, CMS Berita Website, serta integrasi Gemini AI & Feishu.',
        steps: [
            {
                name: 'Manajemen Peran & Akses (RBAC)',
                desc: 'Atur hak akses granular per modul dan fitur pada setiap peran pengguna admin HR.',
                href: '/admin/roles',
            },
            {
                name: 'Trash (Pemulihan Data)',
                desc: 'Pulihkan data Lamaran, Kandidat, Karyawan, Sertifikat, atau Berita yang tidak sengaja terhapus sebelum dihapus permanen.',
                href: '/admin/trash',
            },
            {
                name: 'Pengaturan Sistem, Secret API & Retensi',
                desc: 'Konfigurasikan kop Offering Letter, Secret Gemini API Key terenkripsi, Webhook Feishu, dan batas hari retensi data.',
                href: '/admin/pengaturan-sistem',
            },
            {
                name: 'Analisis Operasional & Gemini AI',
                desc: 'Tinjau funnel rekrutmen, efektivitas sumber, performa PIC, serta jalankan analisis AI otomatis.',
                href: '/admin/analisis-operasional',
            },
        ],
    },
];

export default function HrGuideApp() {
    const [activeCategory, setActiveCategory] = useState('all');
    const [search, setSearch] = useState('');

    const filteredSections = useMemo(() => {
        const term = search.trim().toLowerCase();
        return GUIDE_SECTIONS.filter((sec) => {
            if (activeCategory !== 'all' && sec.id !== activeCategory) return false;
            if (!term) return true;
            const hay = `${sec.title} ${sec.summary} ${sec.steps.map((s) => `${s.name} ${s.desc}`).join(' ')}`.toLowerCase();
            return hay.includes(term);
        });
    }, [activeCategory, search]);

    return (
        <div className="space-y-6">
            {/* Hero Header */}
            <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3.5">
                        <span className="flex size-11 items-center justify-center rounded-xl bg-primary-600 text-white shadow-xs">
                            <BookOpen className="size-5.5" />
                        </span>
                        <div>
                            <h2 className="text-lg font-bold text-gray-900 dark:text-white">
                                Panduan Operasional Portal Admin Donlim HRIS
                            </h2>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Referensi cepat alur kerja harian Tim HR dilengkapi tautan langsung ke setiap modul.
                            </p>
                        </div>
                    </div>

                    <div className="relative w-full sm:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari topik panduan..."
                            className="w-full rounded-lg border border-gray-300 bg-white py-2 pr-3 pl-9 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                </div>

                {/* Category Filter Chips */}
                <div className="mt-5 flex flex-wrap gap-2 border-t border-gray-100 pt-4 dark:border-white/10">
                    <button
                        type="button"
                        onClick={() => setActiveCategory('all')}
                        className={`cursor-pointer rounded-full border px-3.5 py-1.5 text-xs font-semibold transition ${
                            activeCategory === 'all'
                                ? 'border-primary-600 bg-primary-600 text-white'
                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-primary-300 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300'
                        }`}
                    >
                        Semua Modul
                    </button>
                    {GUIDE_SECTIONS.map((sec) => (
                        <button
                            key={sec.id}
                            type="button"
                            onClick={() => setActiveCategory(sec.id)}
                            className={`cursor-pointer rounded-full border px-3.5 py-1.5 text-xs font-semibold transition ${
                                activeCategory === sec.id
                                    ? 'border-primary-600 bg-primary-600 text-white'
                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-primary-300 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300'
                            }`}
                        >
                            {sec.category}
                        </button>
                    ))}
                </div>
            </div>

            {/* Guide Cards */}
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {filteredSections.map((section) => {
                    const Icon = section.icon;
                    return (
                        <div
                            key={section.id}
                            className="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900"
                        >
                            <div className="mb-4 flex items-start gap-3 border-b border-gray-100 pb-4 dark:border-white/10">
                                <span
                                    className={`flex size-10 shrink-0 items-center justify-center rounded-xl ${section.accent}`}
                                >
                                    <Icon className="size-5" />
                                </span>
                                <div>
                                    <h3 className="text-base font-bold text-gray-900 dark:text-white">
                                        {section.title}
                                    </h3>
                                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        {section.summary}
                                    </p>
                                </div>
                            </div>

                            <div className="space-y-3">
                                {section.steps.map((step, i) => (
                                    <div
                                        key={i}
                                        className="flex items-start justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50/70 p-3.5 transition hover:border-primary-200 hover:bg-primary-50/30 dark:border-white/10 dark:bg-gray-800/60 dark:hover:border-primary-500/30"
                                    >
                                        <div className="flex items-start gap-2.5">
                                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-primary-600 dark:text-primary-400" />
                                            <div>
                                                <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                                    {step.name}
                                                </p>
                                                <p className="mt-0.5 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                                    {step.desc}
                                                </p>
                                            </div>
                                        </div>
                                        <a
                                            href={step.href}
                                            className="inline-flex shrink-0 items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-primary-600 transition hover:border-primary-400 hover:bg-primary-50 dark:border-white/10 dark:bg-gray-900 dark:text-primary-400"
                                        >
                                            Buka
                                            <ArrowUpRight className="size-3.5" />
                                        </a>
                                    </div>
                                ))}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
