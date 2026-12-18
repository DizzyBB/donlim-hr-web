export interface DummyNewsItem {
    id: number;
    slug: string;
    categoryKey: 'rekrutmen' | 'kampus' | 'perusahaan' | 'pelatihan';
    category: { id: string; zh: string };
    title: { id: string; zh: string };
    summary: { id: string; zh: string };
    content: { id: string[]; zh: string[] };
    highlights: { id: string[]; zh: string[] };
    author: { id: string; zh: string };
    location: string;
    image: string;
    date: string;
    readTime: { id: string; zh: string };
}

export const DUMMY_NEWS: DummyNewsItem[] = [
    {
        id: 1001,
        slug: 'rekrutmen-massal-batch-q4-2026-jips-demak',
        categoryKey: 'rekrutmen',
        category: { id: 'Rekrutmen', zh: '招聘动态' },
        title: {
            id: 'PT Donlim Technology Indonesia Buka Rekrutmen Massal Batch Q4 2026 di JIPS Demak',
            zh: '印尼东菱科技启动 2026 年第四季度德马克基地大型招聘',
        },
        summary: {
            id: 'Seiring ekspansi lini perakitan peralatan rumah tangga berorientasi ekspor, Donlim membuka lebih dari 150 formasi untuk operator produksi, teknisi molding, dan staf Quality Control.',
            zh: '随着面向出口的家电装配生产线扩建，东菱科技面向生产操作员、模具技术员及品质控制专员开放 150 余个岗位。',
        },
        content: {
            id: [
                'PT Donlim Technology Indonesia secara resmi membuka pendaftaran rekrutmen Batch Q4 2026 untuk mendukung peningkatan kapasitas produksi di kawasan industri JIPS Blok G-2, Demak, Jawa Tengah.',
                'Posisi yang dibuka mencakup Operator Perakitan, Teknisi Injection Molding, Inspector Quality Assurance, Staf Logistik & PPIC, serta Translator Mandarin untuk mendukung koordinasi teknis lintas tim.',
                'Seluruh proses pendaftaran dilakukan secara daring melalui portal resmi ini tanpa dipungut biaya apa pun. Kandidat yang lolos seleksi administrasi akan menerima undangan psikotes online melalui WhatsApp dan email resmi HR.',
                'Kandidat yang bergabung akan mendapatkan pelatihan orientasi komprehensif, fasilitas kerja modern, serta peluang pengembangan karier di lingkungan manufaktur berstandar internasional.',
            ],
            zh: [
                '印尼东菱科技有限公司正式启动 2026 年第四季度招聘计划，以支持位于中爪哇省德马克 JIPS 工业区 G-2 地块制造基地的产能提升。',
                '本次开放岗位涵盖装配操作员、注塑模具技术员、品质检验员、物流计划专员以及中印尼双语技术翻译等核心岗位。',
                '所有报名均通过本官方招聘门户在线提交，全程不收取任何费用。通过初审的候选人将通过官方邮箱及 WhatsApp 收到在线测评邀请码。',
                '录用员工将获得系统化的入职培训、现代化工作环境以及国际化智能制造平台的职业晋升机会。',
            ],
        },
        highlights: {
            id: [
                'Lebih dari 150 formasi terbuka untuk divisi Produksi, Molding, QA, dan Logistik.',
                'Seluruh proses seleksi 100% gratis melalui portal resmi PT Donlim Technology Indonesia.',
                'Pemantauan status lamaran secara real-time menggunakan NIK atau Kode Registrasi.',
            ],
            zh: [
                '生产、注塑、品质检验及物流部门共开放 150 余个岗位。',
                '所有招聘流程 100% 免费，仅通过印尼东菱科技官方平台进行。',
                '支持使用身份证号（NIK）或报名编号实时查询应聘进度。',
            ],
        },
        author: { id: 'Tim HR Recruitment Donlim', zh: '东菱人力资源招聘团队' },
        location: 'JIPS Blok G-2, Demak',
        image: '/image/hero-factory.jpg',
        date: '2026-12-01',
        readTime: { id: '3 menit baca', zh: '阅读约 3 分钟' },
    },
    {
        id: 1002,
        slug: 'mou-campus-hiring-universitas-an-nuur-mitra-jawa-tengah',
        categoryKey: 'kampus',
        category: { id: 'Kemitraan Kampus', zh: '校企合作' },
        title: {
            id: 'Penandatanganan MoU Campus Hiring & Program Magang bersama Universitas An Nuur dan Mitra Jawa Tengah',
            zh: '与安努尔大学及中爪哇高校签署校园招聘与实习合作协议',
        },
        summary: {
            id: 'Kolaborasi strategis antara dunia industri dan perguruan tinggi untuk mempercepat penyerapan talenta muda vokasi serta penguatan kompetensi bahasa Mandarin.',
            zh: '深化产学研战略合作，加速青年应用型人才培养与专业中文沟通能力提升。',
        },
        content: {
            id: [
                'Tim Human Resources PT Donlim Technology Indonesia menggelar sesi penandatanganan kerja sama bersama Universitas An Nuur serta jejaring kampus mitra di Jawa Tengah dan Indonesia.',
                'Program ini meliputi penyelenggaraan campus hiring terjadwal, penerimaan mahasiswa magang dan PKL pada divisi teknik serta operasional, hingga kelas persiapan karier industri manufaktur modern.',
                'Melalui sinergi ini, mahasiswa tingkat akhir memiliki jalur langsung untuk mengenal standar kualitas manufaktur kelas dunia sekaligus mengasah keterampilan komunikasi profesional Mandarin sebelum memasuki dunia kerja.',
            ],
            zh: [
                '印尼东菱科技人力资源团队与安努尔大学及中爪哇多所合作高校正式签署校企合作备忘录。',
                '合作内容涵盖定期校园宣讲与招聘、工程及运营部门实习实践项目，以及现代化智能制造职业发展指导课程。',
                '通过校企协同育人，应届生能够在步入职场前深入了解国际一流家电制造企业的质量体系，并提升专业中文沟通能力。',
            ],
        },
        highlights: {
            id: [
                'Program magang & PKL terstruktur di divisi Teknik, QA, dan Operasional.',
                'Campus hiring berkala langsung di lingkungan kampus mitra.',
                'Pengembangan kompetensi industri dan komunikasi profesional Mandarin.',
            ],
            zh: [
                '面向工程、品质及运营部门的系统化实习与实践项目。',
                '定期在合作院校开展校园宣讲与现场选拔。',
                '强化智能制造技能与专业中文职场沟通能力培养。',
            ],
        },
        author: { id: 'Campus Relations Donlim', zh: '东菱校企合作团队' },
        location: 'Demak & Jawa Tengah',
        image: '/image/hero-craft.jpg',
        date: '2026-11-24',
        readTime: { id: '4 menit baca', zh: '阅读约 4 分钟' },
    },
    {
        id: 1003,
        slug: 'laboratorium-qa-donlim-demak-standar-ekspor-global',
        categoryKey: 'perusahaan',
        category: { id: 'Perusahaan', zh: '企业资讯' },
        title: {
            id: 'Fasilitas Laboratorium QA & Pengujian Keamanan Produk Donlim Demak Raih Standar Ekspor Global',
            zh: '德马克基地品质检测实验室全面达到全球出口安全标准',
        },
        summary: {
            id: 'Investasi peralatan uji ketahanan dan keselamatan elektrikal terbaru memastikan setiap unit coffee maker dan air fryer memenuhi standar pasar Eropa dan Amerika Utara.',
            zh: '引入最新一代电气安全与耐久性检测设备，确保每一台咖啡机与空气炸锅均符合欧美出口标准。',
        },
        content: {
            id: [
                'Laboratorium Quality Assurance (QA) PT Donlim Technology Indonesia di Demak kini dilengkapi fasilitas pengujian beban kerja kontinu, kalibrasi suhu presisi, serta uji keselamatan kelistrikan berstandar internasional.',
                'Setiap lini produk peralatan dapur pintar menjalani serangkaian inspeksi ketat mulai dari komponen bahan baku hingga pengujian akhir sebelum dikemas untuk pengiriman ekspor.',
                'Peningkatan fasilitas ini menjadi bagian penting dari komitmen perusahaan dalam menjaga konsistensi mutu produk sekaligus menjadi sarana pembelajaran praktik bagi para engineer muda lokal.',
            ],
            zh: [
                '位于德马克的印尼东菱科技品质保证实验室已全面配备连续负载测试、精密温控校准及国际标准电气安全检测设备。',
                '每一条智能小家电产线均执行从原材料入厂到成品出货前的全流程严苛检测。',
                '实验室升级不仅保障了出口产品的高一致性品质，也为本地年轻工程师提供了实战化质量管理培训平台。',
            ],
        },
        highlights: {
            id: [
                'Pengujian ketahanan beban kerja kontinu dan kalibrasi suhu presisi.',
                'Memenuhi regulasi keselamatan elektrikal pasar Eropa dan Amerika Utara.',
                'Terintegrasi dengan program pelatihan Quality Engineer internal.',
            ],
            zh: [
                '配备连续负载耐久性测试与高精度温控校准设备。',
                '全面符合欧洲及北美市场电气安全法规要求。',
                '与内部质量工程师实战培训体系深度融合。',
            ],
        },
        author: { id: 'Divisi Quality Assurance', zh: '品质保证部' },
        location: 'JIPS Blok G-2, Demak',
        image: '/image/qa-lab.jpg',
        date: '2026-11-16',
        readTime: { id: '3 menit baca', zh: '阅读约 3 分钟' },
    },
    {
        id: 1004,
        slug: 'pelatihan-sertifikasi-k3-umum-injection-molding',
        categoryKey: 'pelatihan',
        category: { id: 'Pelatihan & K3', zh: '培训与安全' },
        title: {
            id: 'Pelatihan Sertifikasi K3 Umum & Keselamatan Operasional Injection Molding Bagi Karyawan Baru',
            zh: '新员工通用职业安全健康（K3）与注塑车间操作安全认证培训',
        },
        summary: {
            id: 'Sebanyak 85 karyawan baru mengikuti program orientasi keselamatan kerja, tanggap darurat, dan sertifikasi kompetensi teknis selama 5 hari di Training Center Donlim.',
            zh: '85 名新员工在东菱培训中心完成为期 5 天的职业安全、应急响应及技术操作认证课程。',
        },
        content: {
            id: [
                'Departemen HR & HSE menyelenggarakan pelatihan terpadu Keselamatan dan Kesehatan Kerja (K3) bagi angkatan karyawan baru divisi produksi dan molding.',
                'Peserta dibekali pemahaman standar Alat Pelindung Diri (APD), prosedur Lockout/Tagout (LOTO) mesin produksi, simulasi tanggap darurat, serta evaluasi kompetensi berbasis sistem CBT internal Donlim HR.',
                'Seluruh hasil sertifikasi tercatat secara digital pada sistem HR untuk memastikan pemantauan masa berlaku sertifikat dan pelatihan penyegaran secara berkala.',
            ],
            zh: [
                '人力资源部与安全环保部联合为生产及注塑部门新员工开展了为期 5 天的系统化职业健康安全（K3）培训。',
                '课程涵盖个人防护装备规范、设备挂牌上锁（LOTO）流程、应急演练，并通过东菱 HR 内部在线考试系统完成考核认证。',
                '所有培训与认证记录均已数字化归档至 HR 系统，便于持续追踪证书有效期与复训计划。',
            ],
        },
        highlights: {
            id: [
                'Diikuti 85 karyawan baru dari divisi Produksi dan Injection Molding.',
                'Mencakup standar APD, prosedur LOTO, dan simulasi tanggap darurat.',
                'Evaluasi kelulusan terintegrasi dengan sistem CBT & manajemen sertifikat Donlim HR.',
            ],
            zh: [
                '来自生产与注塑部门的 85 名新员工全员参训。',
                '覆盖个人防护规范、LOTO 安全流程与现场应急演练。',
                '考核结果直接接入东菱 HR 在线考试与证书管理系统。',
            ],
        },
        author: { id: 'Tim HR & HSE Donlim', zh: '东菱 HR 与安全环保团队' },
        location: 'Training Center Donlim, Demak',
        image: '/image/molding-facility.jpg',
        date: '2026-11-08',
        readTime: { id: '2 menit baca', zh: '阅读约 2 分钟' },
    },
    {
        id: 1005,
        slug: 'pengiriman-perdana-kontainer-ekspor-q4-demak',
        categoryKey: 'perusahaan',
        category: { id: 'Perusahaan', zh: '企业资讯' },
        title: {
            id: 'Pengiriman Perdana Kontainer Ekspor Q4 Menuju Pasar Eropa & Asia Pasifik dari Demak',
            zh: '德马克基地第四季度首批出口欧美及亚太市场货柜顺利发运',
        },
        summary: {
            id: 'Tonggak baru operasional PT Donlim Technology Indonesia dengan pengiriman perdana ribuan unit peralatan dapur pintar hasil karya tenaga kerja lokal Jawa Tengah.',
            zh: '数千台由中爪哇本地团队精心制造的智能小家电顺利装柜发运，标志着德马克基地运营迈上新台阶。',
        },
        content: {
            id: [
                'PT Donlim Technology Indonesia berhasil melepas pengiriman perdana kontainer ekspor kuartal keempat dari pabrik JIPS Demak melalui Pelabuhan Tanjung Emas Semarang.',
                'Ribuan unit peralatan dapur pintar telah melewati inspeksi kualitas akhir dan dikemas sesuai standar logistik internasional untuk memenuhi jadwal pengiriman mitra global.',
                'Capaian ini mencerminkan kesiapan penuh rantai pasok, tim logistik, dan kualitas manufaktur tenaga kerja lokal Jawa Tengah dalam bersaing di pasar ekspor dunia.',
            ],
            zh: [
                '印尼东菱科技第四季度首批出口货柜已由德马克 JIPS 工厂顺利发运，并经三宝垄丹戎艾玛斯港启航前往欧洲与亚太市场。',
                '数千台智能厨房小家电均通过出货前终检，并严格按照国际物流标准完成装箱交付。',
                '这一里程碑充分体现了中爪哇本地团队、供应链体系及制造工艺在国际市场的卓越交付实力。',
            ],
        },
        highlights: {
            id: [
                'Pengiriman perdana Q4 melalui Pelabuhan Tanjung Emas Semarang.',
                'Ribuan unit peralatan dapur pintar siap dipasarkan ke Eropa & Asia Pasifik.',
                'Bukti daya saing manufaktur dan talenta lokal Jawa Tengah.',
            ],
            zh: [
                '第四季度首批出口货柜经三宝垄丹戎艾玛斯港顺利发运。',
                '数千台智能小家电直发欧洲及亚太核心市场。',
                '充分彰显中爪哇本地制造团队的国际交付实力。',
            ],
        },
        author: { id: 'Corporate Communications', zh: '企业传播团队' },
        location: 'JIPS Demak & Pelabuhan Tanjung Emas',
        image: '/image/hero-export.jpg',
        date: '2026-10-29',
        readTime: { id: '3 menit baca', zh: '阅读约 3 分钟' },
    },
];

export const CATEGORY_TABS = [
    { key: 'all', id: 'Semua', zh: '全部' },
    { key: 'rekrutmen', id: 'Rekrutmen', zh: '招聘动态' },
    { key: 'kampus', id: 'Kemitraan Kampus', zh: '校企合作' },
    { key: 'perusahaan', id: 'Perusahaan', zh: '企业资讯' },
    { key: 'pelatihan', id: 'Pelatihan & K3', zh: '培训与安全' },
] as const;

export function findDummyNewsBySlug(slug: string): DummyNewsItem | undefined {
    return DUMMY_NEWS.find((item) => item.slug === slug);
}
