<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    public function test_can_switch_language_to_mandarin(): void
    {
        $response = $this->get('/lang/zh_CN');

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'zh_CN');
        $response->assertCookie('filament_language_switch_locale', 'zh_CN');
    }

    public function test_can_switch_language_to_indonesia(): void
    {
        $response = $this->withSession(['locale' => 'zh_CN'])->get('/lang/id');

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'id');
        $response->assertCookie('filament_language_switch_locale', 'id');
    }

    public function test_invalid_locale_does_not_change_to_unsupported(): void
    {
        $response = $this->get('/lang/fr');

        $response->assertRedirect();
        $this->assertNotEquals('fr', session('locale'));
    }

    public function test_login_page_renders_in_mandarin_when_locale_is_zh_cn(): void
    {
        $response = $this->withSession(['locale' => 'zh_CN'])->get('/login');

        $response->assertSuccessful();
        $response->assertSee('登录门户');
        $response->assertSee('电子邮箱或工号 (NIK)');
        $response->assertSee('密码');
        $response->assertSee('首页');
    }

    public function test_login_page_renders_in_indonesia_by_default(): void
    {
        $response = $this->get('/login');

        $response->assertSuccessful();
        $response->assertSee('Masuk ke Portal');
        $response->assertSee('Email atau NIK Karyawan');
    }

    public function test_admin_panel_sidebar_renders_in_mandarin_when_locale_is_zh_cn(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin');

        $response->assertSuccessful();
        $response->assertSee('主数据');
        $response->assertSee('员工数据');
        $response->assertSee('在线考试');
        $response->assertSee('题库管理');
        $response->assertSee('招聘与职业发展');
        $response->assertSee('黑名单');
        $response->assertSee('候选人账号');
        $response->assertSee('管理员设置');
    }

    public function test_admin_dashboard_stats_widget_renders_in_mandarin(): void
    {
        app()->setLocale('zh_CN');
        $test = \Livewire\Livewire::test(\App\Filament\Widgets\StatsOverview::class);
        $test->assertSee('员工总数');
        $test->assertSee('题库管理');
        $test->assertSee('考试列表');
        $test->assertSee('待审批培训');
        $test->assertSee('待人工判分');
    }

    public function test_admin_users_table_and_form_render_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // Check Users Table (/admin/users)
        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/users');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('姓名');
        $tableResponse->assertSee('电子邮箱');
        $tableResponse->assertSee('关联员工');

        // Check Users Create Form (/admin/users/create)
        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/users/create');

        $formResponse->assertSuccessful();
        $formResponse->assertSee('账号信息');
        $formResponse->assertSee('完整姓名');
        $formResponse->assertSee('密码');
    }

    public function test_admin_soals_table_and_form_render_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // Check Soals Table (/admin/soals)
        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/soals');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('添加试题');
        $tableResponse->assertSee('导入试题');
        $tableResponse->assertSee('试题内容');
        $tableResponse->assertSee('试题类型');
        $tableResponse->assertSee('分类');
        $tableResponse->assertSee('参考答案 / 评分标准');

        // Check Soals Create Form (/admin/soals/create)
        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/soals/create');

        $formResponse->assertSuccessful();
        $formResponse->assertSee('试题分类与内容');
        $formResponse->assertSee('试题类型');
        $formResponse->assertSee('题目描述');
        $formResponse->assertSee('备选选项列表');
        $formResponse->assertSee('正确答案');
    }

    public function test_admin_ujian_form_placeholders_and_suffixes_render_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // 1. Ujian Form (React Exam Builder)
        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/ujians/create');

        $formResponse->assertSuccessful();
        $formResponse->assertSee('ujian-builder-root');
        $formResponse->assertSee('ujian-builder-props');

        // 2. Token Form (Manajemen Token di Ujian Token Resource)
        $tokenFormResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/ujian-tokens/create');

        $tokenFormResponse->assertSuccessful();
        $tokenFormResponse->assertSee('使用名额');
        $tokenFormResponse->assertSee('不限');
        $tokenFormResponse->assertSee('人');
        $tokenFormResponse->assertSee('备注 / 考试场次');
        $tokenFormResponse->assertSee('例如：上午场 / 第1批次');
    }

    public function test_admin_ujians_table_total_bobot_and_generate_token_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Bahasa Mandarin Multi Token ' . time(),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);

        \App\Models\UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'ZH_A_' . rand(100, 999),
            'is_active' => true,
        ]);
        \App\Models\UjianToken::create([
            'ujian_id' => $ujian->id,
            'token' => 'ZH_B_' . rand(100, 999),
            'is_active' => true,
        ]);

        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/ujians');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('口令列表');
        $tableResponse->assertSee('总分值');
        $tableResponse->assertSee('分');
        $tableResponse->assertSee('生成口令');
        $tableResponse->assertSee('+ 1 个其他口令');
    }

    public function test_admin_ujian_tokens_table_renders_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/ujian-tokens');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('创建新口令');
        $tableResponse->assertSee('口令代码');
        $tableResponse->assertSee('关联考试');
        $tableResponse->assertSee('备注 / 考试场次');
        $tableResponse->assertSee('状态');
        $tableResponse->assertSee('名额使用情况');
        $tableResponse->assertSee('启用');
    }

    public function test_admin_hasil_ujians_table_renders_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/hasil-ujians');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('考生');
        $tableResponse->assertSee('考试名称');
        $tableResponse->assertSee('状态');
        $tableResponse->assertSee('最终成绩');
        $tableResponse->assertSee('单选题得分');
        $tableResponse->assertSee('问答题得分');
        $tableResponse->assertSee('结束时间');
    }

    public function test_admin_training_requests_table_and_form_render_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // Check Training Requests Table (/admin/training-requests)
        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/training-requests');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('申请人');
        $tableResponse->assertSee('电子邮箱');
        $tableResponse->assertSee('培训 / 借室主题');
        $tableResponse->assertSee('申请类型');
        $tableResponse->assertSee('培训室');

        // Check Training Requests Create Form (/admin/training-requests/create)
        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/training-requests/create');

        $formResponse->assertSuccessful();
        $formResponse->assertSee('申请基本信息');
        $formResponse->assertSee('活动 / 培训主题');
        $formResponse->assertSee('申请人');
        $formResponse->assertSee('申请人邮箱 (接收审批通知)');
        $formResponse->assertSee('时间与培训室安排');
        $formResponse->assertSee('开始时间');
        $formResponse->assertSee('结束时间');
        $formResponse->assertSee('系统登记的培训室');
        $formResponse->assertSee('培训需求说明');
        $formResponse->assertSee('审批状态');
    }

    public function test_admin_hasil_ujian_edit_form_renders_uraian_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // Create Ujian with Soal Uraian and Hasil Ujian
        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Evaluasi Mandarin ' . time(),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 60,
        ]);
        $soal = \App\Models\Soal::create([
            'pertanyaan' => 'Ceritakan pengalaman kerja Anda',
            'tipe' => 'ur',
            'kategori' => 'Interview',
            'opsi' => null,
            'kunci' => 'Jujur dan komunikatif',
        ]);
        \App\Models\SoalUjian::create([
            'ujian_id' => $ujian->id,
            'soal_id' => $soal->id,
            'bobot' => 20,
        ]);

        $karyawan = \App\Models\Karyawan::first() ?? \App\Models\Karyawan::create([
            'user_id' => $admin->id,
            'nik' => 'TEST' . rand(1000, 9999),
            'posisi' => 'Staff',
            'status' => 'Aktif',
            'tanggal_masuk' => now()->toDateString(),
        ]);
        $hasil = \App\Models\HasilUjian::create([
            'ujian_id' => $ujian->id,
            'karyawan_id' => $karyawan->id,
            'status' => 'belum_dinilai',
            'nilai_total' => 0,
        ]);
        \App\Models\JawabanPeserta::create([
            'hasil_ujian_id' => $hasil->id,
            'soal_id' => $soal->id,
            'tipe' => 'ur',
            'jawaban_teks' => 'Saya berpengalaman selama 3 tahun.',
        ]);

        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get("/admin/hasil-ujians/{$hasil->id}/edit");

        $formResponse->assertSuccessful();
        $formResponse->assertSee('问答题作答答卷');
        $formResponse->assertSee('第 1 题');
        $formResponse->assertSee('最高 20 分');
        $formResponse->assertSee('考生作答:');
        $formResponse->assertSee('参考答案 / 评分标准:');
        $formResponse->assertSee('得分 (满分 20 分)');
        $formResponse->assertSee('分');
    }

    public function test_admin_departemen_table_and_form_render_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // Check Departemens Table (/admin/departemens)
        $tableResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/departemens');

        $tableResponse->assertSuccessful();
        $tableResponse->assertSee('添加部门');
        $tableResponse->assertSee('部门名称');
        $tableResponse->assertSee('员工人数');

        // Check Departemens Create Form (/admin/departemens/create)
        $formResponse = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/departemens/create');

        $formResponse->assertSuccessful();
        $formResponse->assertSee('部门信息');
        $formResponse->assertSee('部门名称');
        $formResponse->assertSee('例如：Human Resources (人力资源)');
    }

    public function test_admin_ujians_edit_relation_manager_renders_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $ujian = \App\Models\Ujian::create([
            'nama_ujian' => 'Ujian Relasi Token ' . time(),
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 45,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get("/admin/ujians/{$ujian->id}/edit");

        $response->assertSuccessful();
        $response->assertSee('关联考试口令');
        $response->assertSee('添加口令');
    }

    public function test_admin_calendar_training_renders_in_mandarin(): void
    {
        $admin = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $response = $this->actingAs($admin)
            ->withSession(['locale' => 'zh_CN'])
            ->get('/admin/calendar-training');

        $response->assertSuccessful();
        $response->assertSee('培训与借室日程日历');
        $response->assertSee('申请培训 / 借室');
        $response->assertSee('申请列表');
        $response->assertSee('所有培训室');
        $response->assertSee('包含待审批');
        $response->assertSee('已批准');
        $response->assertSee('待审批');
    }

    public function test_karyawan_dashboard_motivational_banner_renders_in_mandarin(): void
    {
        $user = \App\Models\User::factory()->create();
        $karyawan = \App\Models\Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'KRY' . rand(10000, 99999),
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->withSession(['locale' => 'zh_CN'])
            ->get(route('karyawan.dashboard'));

        $response->assertSuccessful();
        $response->assertSee('概览');
        $response->assertSee('欢迎回来');
        $response->assertSee('自我提升与潜能开发');
        $response->assertSee('成功始于不断学习和提升专业技能的意愿。');
        $response->assertSee('品质承诺与精益求精');
        $response->assertSee('团队协作与高效协同');
        $response->assertSee('持续改善与创新突破');
        $response->assertSee('待考模块');
        $response->assertSee('前往考试中心');
        $response->assertSee('已完成的 CBT 测评');
        $response->assertSee('东菱 CBT 能力测评');
        $response->assertSee('申请与预约');
    }

    public function test_karyawan_exam_portal_page_renders_in_mandarin(): void
    {
        $user = \App\Models\User::factory()->create();
        $karyawan = \App\Models\Karyawan::create([
            'user_id' => $user->id,
            'nik' => 'KRY' . rand(10000, 99999),
            'role' => 'karyawan',
        ]);

        $response = $this->actingAs($karyawan, 'karyawan')
            ->withSession(['locale' => 'zh_CN'])
            ->get(route('karyawan.ujian.index'));

        $response->assertSuccessful();
        $response->assertSee('CBT 岗位能力考试中心');
        $response->assertSee('东菱印尼公司员工在线能力测评与考核系统。');
        $response->assertSee('当前可参与的考试');
        $response->assertSee('CBT 测评历史成绩');
        $response->assertSee('您已完成的 CBT 专业能力测评历史得分汇总。');
        $response->assertSee('暂无已完成的考试记录。');
    }
}
