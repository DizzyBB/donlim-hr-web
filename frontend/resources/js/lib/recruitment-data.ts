import type { Locale } from '@/lib/company-data';

export interface RecruitmentNavData {
    karier: string;
    psikotes: string;
    jelajahi: string;
    loginAssessment: string;
    hrPortal: string;
    exploreItems: { label: string; href: string; description: string }[];
}

export const recruitmentNavData: Record<Locale, RecruitmentNavData> = {
    id: {
        karier: 'Karier',
        psikotes: 'Psikotes',
        jelajahi: 'Jelajahi',
        loginAssessment: 'Login Assessment',
        hrPortal: 'HR',
        exploreItems: [
            {
                label: 'Magang',
                href: '/magang',
                description: 'Program pemagangan mahasiswa & lulusan baru.',
            },
            {
                label: 'Status Lamaran',
                href: '/status-lamaran',
                description: 'Cek progres lamaran Anda menggunakan NIK.',
            },
            {
                label: 'Proses Rekrutmen',
                href: '/proses-rekrutmen',
                description: 'Alur seleksi dari lamaran hingga onboarding.',
            },
            {
                label: 'Pemberkasan & MCU',
                href: '/pemberkasan-mcu',
                description:
                    'Formulir & panduan dokumen wajib serta pemeriksaan kesehatan.',
            },
            {
                label: 'Kemitraan Kampus',
                href: '/kemitraan-kampus',
                description: 'Kolaborasi universitas, politeknik, & SMK.',
            },
            {
                label: 'Berita',
                href: '/berita',
                description: 'Kabar terbaru rekrutmen & aktivitas pabrik.',
            },
            {
                label: 'Kontak',
                href: '/#contact',
                description: 'Hubungi tim HR & rekrutmen kami.',
            },
        ],
    },
    zh: {
        karier: '招聘职位',
        psikotes: '在线测评',
        jelajahi: '探索更多',
        loginAssessment: '测评登录',
        hrPortal: 'HR 入口',
        exploreItems: [
            {
                label: '实习项目',
                href: '/magang',
                description: '面向高校与应届生的实习计划。',
            },
            {
                label: '应聘进度',
                href: '/status-lamaran',
                description: '使用身份证号 (NIK) 查询应聘状态。',
            },
            {
                label: '招聘流程',
                href: '/proses-rekrutmen',
                description: '从投递简历到入职的完整流程。',
            },
            {
                label: '入职资料与体检',
                href: '/pemberkasan-mcu',
                description: '入职所需文件与体检 (MCU) 指南。',
            },
            {
                label: '校企合作',
                href: '/kemitraan-kampus',
                description: '与高校及职业院校的人才合作。',
            },
            {
                label: '新闻动态',
                href: '/berita',
                description: '最新招聘资讯与工厂动态。',
            },
            {
                label: '联系我们',
                href: '/#contact',
                description: '联系我们的 HR 与招聘团队。',
            },
        ],
    },
};
