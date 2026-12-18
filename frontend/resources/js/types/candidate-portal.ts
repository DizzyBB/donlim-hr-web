export interface AddressFields {
    jalan: string;
    kelurahan: string;
    kecamatan: string;
    kota: string;
    provinsi: string;
    kode_pos: string;
}

export interface EducationHistoryItem {
    tingkat: string;
    institusi: string;
    jurusan: string;
    tahun_mulai: string;
    tahun_selesai: string;
    nilai: string;
    keterangan: string;
}

export interface WorkHistoryItem {
    perusahaan: string;
    posisi: string;
    tahun_mulai: string;
    tahun_selesai: string;
    deskripsi: string;
}

export interface AttachmentMeta {
    file_path?: string | null;
    file_name?: string | null;
    file_url?: string | null;
    remove_file?: boolean;
    _file?: File | null;
}

export interface SkillItem extends AttachmentMeta {
    nama: string;
    tingkat: string;
    keterangan: string;
}

export interface LanguageItem extends AttachmentMeta {
    bahasa: string;
    tingkat: string;
    keterangan: string;
}

export interface CertificationItem extends AttachmentMeta {
    nama: string;
    penerbit: string;
    tahun: string;
    keterangan: string;
}

export interface TrainingItem extends AttachmentMeta {
    nama: string;
    penyelenggara: string;
    tahun: string;
    keterangan: string;
}

export interface CandidateProfile {
    name: string;
    email: string;
    nik: string;
    no_hp: string;
    sumber_rekrutmen?: string;
    sumber_rekrutmen_lainnya?: string;
    jenis_kelamin?: string;
    tempat_lahir?: string;
    tanggal_lahir?: string;
    status_pernikahan?: string;
    kontak_darurat?: string;
    ketersediaan_mulai_bekerja?: string;
    kesediaan_kerja_shift?: string;
    ketersediaan_relokasi?: string;
    sim?: string;
    organisasi?: string;
    prestasi?: string;
    pengalaman_proyek?: string;
    domisili: string;
    alamat_ktp?: AddressFields;
    domisili_sama_ktp?: boolean;
    alamat_domisili?: AddressFields;
    pendidikan: string;
    riwayat_pendidikan?: EducationHistoryItem[];
    pengalaman: string;
    riwayat_pekerjaan?: WorkHistoryItem[];
    keahlian?: SkillItem[];
    bahasa?: LanguageItem[];
    sertifikasi?: CertificationItem[];
    pelatihan?: TrainingItem[];
}

export interface LamaranItem {
    id: number;
    lowongan_id?: number | null;
    kode_registrasi: string;
    nik: string;
    nama: string;
    posisi: string;
    departemen: string;
    lokasi: string;
    status: string;
    catatan_hr?: string | null;
    tanggal_daftar?: string | null;
}

export interface PemberkasanSummary {
    id: number;
    status_verifikasi_hr: string;
    catatan_hr?: string | null;
    keterangan_pemberkasan?: string | null;
    uploaded_count: number;
    files?: Partial<Record<FileFieldKey, boolean>>;
    file_urls?: Partial<Record<FileFieldKey, string | null>>;
    submitted_at?: string | null;
}

export interface PsikotesHistoryItem {
    id: number;
    nama_ujian: string;
    token_ujian?: string | null;
    status: string;
    waktu_selesai?: string | null;
}

export interface LowonganItem {
    id: number;
    judul: string;
    tipe?: string;
    lokasi?: string;
    kuota?: number;
    deskripsi?: string | null;
    kualifikasi?: string | null;
    tanggal_tutup?: string | null;
    departemen?: { id: number; nama: string } | null;
    posisi?: { id: number; nama: string } | null;
}

export interface DepartemenItem {
    id: number;
    nama: string;
}

export interface CandidatePortalPageProps {
    candidate: CandidateProfile;
    lamarans?: LamaranItem[];
    pemberkasanMcu?: PemberkasanSummary | null;
    riwayatPsikotes?: PsikotesHistoryItem[];
    lowongans?: LowonganItem[];
    departemens?: DepartemenItem[];
    apiError?: string | null;
}

export type PortalTabKey =
    | 'dashboard'
    | 'lamaran'
    | 'lowongan'
    | 'psikotes'
    | 'profil';

export const PORTAL_ROUTES: Record<PortalTabKey, string> = {
    dashboard: '/kandidat',
    lamaran: '/kandidat/lamaran',
    lowongan: '/kandidat/lowongan',
    psikotes: '/kandidat/psikotes',
    profil: '/kandidat/profil',
};

export const STAGES = [
    { key: 'submitted', id: 'Terkirim', zh: '已提交' },
    { key: 'screening', id: 'Administrasi', zh: '简历筛选' },
    { key: 'psikotes', id: 'Psikotes', zh: '在线测评' },
    { key: 'interview', id: 'Wawancara', zh: '面试' },
    { key: 'mcu', id: 'Berkas & MCU', zh: '入职体检' },
    { key: 'offering', id: 'Offering', zh: '录用通知' },
    { key: 'accepted', id: 'Diterima', zh: '已录用' },
] as const;

export const TIPE_LABELS: Record<string, { id: string; zh: string }> = {
    full_time: { id: 'Full-time', zh: '全职' },
    magang: { id: 'Magang', zh: '实习' },
    kontrak: { id: 'Kontrak', zh: '合同工' },
};

export type FileFieldKey =
    | 'cv'
    | 'surat_lamaran'
    | 'ktp'
    | 'kk'
    | 'ijazah'
    | 'pas_foto'
    | 'skck'
    | 'npwp_bpjs';

export const PEMBERKASAN_FILES: {
    key: FileFieldKey;
    label: string;
    labelZh: string;
    hint: string;
    hintZh: string;
    accept: string;
    required: boolean;
}[] = [
    {
        key: 'cv',
        label: 'CV / Daftar Riwayat Hidup',
        labelZh: '个人简历 (CV)',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'surat_lamaran',
        label: 'Surat Lamaran',
        labelZh: '求职信',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'ktp',
        label: 'KTP',
        labelZh: '身份证 (KTP)',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'kk',
        label: 'Kartu Keluarga (KK)',
        labelZh: '户口本 (KK)',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'ijazah',
        label: 'Ijazah Terakhir',
        labelZh: '最高学历毕业证',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'pas_foto',
        label: 'Pas Foto Latar Merah',
        labelZh: '红底证件照',
        hint: 'JPG / PNG • maks. 2 MB',
        hintZh: 'JPG / PNG • 最大 2 MB',
        accept: '.jpg,.jpeg,.png,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'skck',
        label: 'SKCK Aktif',
        labelZh: '无犯罪记录证明 (SKCK)',
        hint: 'PDF / JPG / PNG • maks. 2 MB',
        hintZh: 'PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: true,
    },
    {
        key: 'npwp_bpjs',
        label: 'NPWP / BPJS',
        labelZh: '税号 / 社保卡 (NPWP / BPJS)',
        hint: 'Opsional • PDF / JPG / PNG • maks. 2 MB',
        hintZh: '选填 • PDF / JPG / PNG • 最大 2 MB',
        accept: '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
        required: false,
    },
];

export const GLASS_CARD =
    'rounded-2xl border border-white/80 bg-white/58 shadow-[0_8px_30px_rgba(15,23,42,0.05)] ring-1 ring-slate-900/[0.04] backdrop-blur-xl backdrop-saturate-150';
export const GLASS_INNER =
    'rounded-xl border border-white/75 bg-white/48 backdrop-blur-md';
export const GLASS_INPUT =
    'border-white/90 bg-white/80 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white focus:border-[#0547D4]';

export function formatFileSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export function getInitials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'K';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}
