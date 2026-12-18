@php
    $tokensData = $tokens->map(function ($t) {
        return [
            'id' => $t->id,
            'token' => $t->token,
            'keterangan' => $t->keterangan ?: '-',
            'status' => __($t->status_label),
            'status_color' => $t->status_color,
            'jumlah_digunakan' => (int) $t->jumlah_digunakan,
            'kuota_penggunaan' => $t->kuota_penggunaan ? (int) $t->kuota_penggunaan : null,
            'is_active' => (bool) $t->is_active,
            'masa_berlaku_mulai' => $t->masa_berlaku_mulai ? $t->masa_berlaku_mulai->format('d/m/Y H:i') : null,
            'masa_berlaku_selesai' => $t->masa_berlaku_selesai ? $t->masa_berlaku_selesai->format('d/m/Y H:i') : null,
        ];
    })->values()->all();
@endphp

<div
    x-data="{
        mode: 'list', // 'list' | 'create'
        ujianId: {{ $ujian->id }},
        tokens: {{ \Illuminate\Support\Js::from($tokensData) }},
        storeUrl: '/admin/ujian-tokens/quick-store',
        csrfToken: '{{ csrf_token() }}',
        copiedToken: null,
        isSubmitting: false,
        errorMessage: '',
        successToast: '',
        form: {
            token: '',
            keterangan: '',
            kuota_penggunaan: '',
            masa_berlaku_mulai: '',
            masa_berlaku_selesai: '',
            is_active: true
        },

        get activeTokensCount() {
            return this.tokens.filter(t => t.is_active).length;
        },

        openCreateView() {
            this.generateRandomToken();
            this.form.keterangan = '';
            this.form.kuota_penggunaan = '';
            this.form.masa_berlaku_mulai = '';
            this.form.masa_berlaku_selesai = '';
            this.form.is_active = true;
            this.errorMessage = '';
            this.mode = 'create';
        },

        generateRandomToken() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let res = '';
            for (let i = 0; i < 6; i++) {
                res += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            this.form.token = res;
        },

        copy(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
                this.copiedToken = text;
                setTimeout(() => {
                    if (this.copiedToken === text) this.copiedToken = null;
                }, 2000);
            }
        },

        async submitCreateToken() {
            if (!this.form.token || !this.form.token.trim()) {
                this.errorMessage = '{{ __('Kode token wajib diisi.') }}';
                return;
            }

            this.errorMessage = '';
            this.isSubmitting = true;

            try {
                const csrf = document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || this.csrfToken;

                const payload = {
                    ujian_id: this.ujianId,
                    token: this.form.token.trim().toUpperCase(),
                    keterangan: this.form.keterangan ? this.form.keterangan.trim() : null,
                    kuota_penggunaan: this.form.kuota_penggunaan ? parseInt(this.form.kuota_penggunaan) : null,
                    masa_berlaku_mulai: this.form.masa_berlaku_mulai || null,
                    masa_berlaku_selesai: this.form.masa_berlaku_selesai || null,
                    is_active: this.form.is_active ? 1 : 0
                };

                const response = await fetch(this.storeUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (!response.ok) {
                    const err = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || '{{ __('Gagal menyimpan token.') }}');
                    throw new Error(err);
                }

                if (data.success && data.token) {
                    this.tokens.unshift(data.token);
                    this.mode = 'list';
                    this.successToast = data.message || '{{ __('Token berhasil dibuat!') }}';
                    setTimeout(() => {
                        this.successToast = '';
                    }, 4000);
                }
            } catch (e) {
                this.errorMessage = e.message || '{{ __('Terjadi kesalahan sistem saat menyimpan token.') }}';
            } finally {
                this.isSubmitting = false;
            }
        }
    }"
    style="display: flex; flex-direction: column; gap: 14px;"
>
    <style>
        .token-modal-header-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-header-bar {
            border-bottom-color: #27272a !important;
        }
        .token-modal-summary {
            font-size: 13px;
            color: #64748b;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary {
            color: #94a3b8 !important;
        }
        .token-modal-summary strong,
        .token-modal-summary span.ujian-title {
            font-weight: 700;
            color: #0f172a;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary strong,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-summary span.ujian-title {
            color: #f8fafc !important;
        }
        .token-table-wrap {
            max-height: 55vh;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table-wrap {
            border-color: #27272a !important;
        }
        .token-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }
        .token-table thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            white-space: nowrap;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table thead th {
            background-color: #18181b !important;
            border-bottom-color: #27272a !important;
            color: #a1a1aa !important;
        }
        .token-table tbody tr {
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.15s ease;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr {
            border-bottom-color: #27272a !important;
        }
        .token-table tbody tr:hover {
            background-color: #f8fafc;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }
        .token-table tbody td {
            padding: 10px 14px;
            vertical-align: middle;
        }
        .token-form-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-card {
            background: #18181b !important;
            border-color: #27272a !important;
            box-shadow: none !important;
        }
        .token-form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-label {
            color: #e4e4e7 !important;
        }
        .token-form-input {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
            outline: none;
            transition: all 0.15s ease;
        }
        .token-form-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-input {
            background: #27272a !important;
            border-color: #3f3f46 !important;
            color: #ffffff !important;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-form-input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25) !important;
        }
        .token-btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 8px;
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .token-btn-secondary:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-secondary {
            background: #27272a !important;
            border-color: #3f3f46 !important;
            color: #d4d4d8 !important;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-secondary:hover {
            background: #3f3f46 !important;
            color: #ffffff !important;
        }
        .token-btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 20px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            background: #2563eb;
            border: none;
            color: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .token-btn-primary:hover {
            background: #1d4ed8;
        }
        .token-btn-random {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 14px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .token-btn-random:hover {
            background: #e2e8f0;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-random {
            background: #27272a !important;
            border-color: #3f3f46 !important;
            color: #d4d4d8 !important;
        }
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-btn-random:hover {
            background: #3f3f46 !important;
            color: #ffffff !important;
        }
    </style>

    <!-- ======================================================== -->
    <!-- TAMPILAN 1: DAFTAR TOKEN (MODE LIST)                      -->
    <!-- ======================================================== -->
    <div x-show="mode === 'list'" x-cloak style="display: flex; flex-direction: column; gap: 14px;">
        <!-- Header Bar: Summary + Button Buat Token Baru -->
        <div class="token-modal-header-bar">
            <div class="token-modal-summary">
                <span class="ujian-title">{{ $ujian->nama_ujian }}</span>
                &bull;
                <span>
                    {{ __('Total') }} <strong x-text="tokens.length"></strong> {{ __('Token') }}
                    (<span style="font-weight: 600; color: #16a34a;" x-text="activeTokensCount"></span> {{ __('Aktif') }})
                </span>
            </div>

            <x-filament::button
                type="button"
                x-on:click="openCreateView()"
                icon="heroicon-m-plus"
                size="sm"
                color="primary"
            >
                {{ __('Buat Token Baru') }}
            </x-filament::button>
        </div>

        <!-- Alert Notifikasi Berhasil (Transient) -->
        <template x-if="successToast">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #ecfdf5; border: 1px solid #6ee7b7; border-radius: 8px; color: #065f46; font-size: 13px; font-weight: 500;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <svg style="width: 18px; height: 18px; color: #10b981; flex-shrink: 0;" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <span x-text="successToast"></span>
                </div>
                <button type="button" x-on:click="successToast = ''" style="background: none; border: none; cursor: pointer; color: #047857; font-size: 16px; line-height: 1;">&times;</button>
            </div>
        </template>

        <!-- Tabel Daftar Token -->
        <div class="token-table-wrap">
            <table class="token-table">
                <thead>
                    <tr>
                        <th>{{ __('Kode Token') }}</th>
                        <th>{{ __('Keterangan / Sesi') }}</th>
                        <th style="text-align: center;">{{ __('Status') }}</th>
                        <th style="text-align: center;">{{ __('Penggunaan Kuota') }}</th>
                        <th>{{ __('Masa Berlaku') }}</th>
                        <th style="text-align: right;">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="t in tokens" :key="t.id">
                        <tr>
                            <!-- Kode Token + Copy -->
                            <td style="white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span class="token-code-badge" x-text="t.token"></span>
                                    <button
                                        type="button"
                                        x-on:click="copy(t.token)"
                                        style="background: transparent; border: 1px solid rgba(156, 163, 175, 0.25); border-radius: 6px; padding: 4px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;"
                                        :title="copiedToken === t.token ? '{{ __('Tersalin!') }}' : '{{ __('Salin Kode') }}'"
                                    >
                                        <template x-if="copiedToken === t.token">
                                            <svg style="width: 14px; height: 14px; color: #10b981;" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
                                            </svg>
                                        </template>
                                        <template x-if="copiedToken !== t.token">
                                            <svg style="width: 14px; height: 14px; color: #94a3b8;" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12A1.5 1.5 0 0 1 17 6.622V12.5a1.5 1.5 0 0 1-1.5 1.5h-1v-3.379a3 3 0 0 0-.879-2.121L10.5 5.379A3 3 0 0 0 8.379 4.5H7v-1Z" />
                                                <path fill-rule="evenodd" d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-5.879a1.5 1.5 0 0 0-.44-1.06L9.44 6.439A1.5 1.5 0 0 0 8.378 6H4.5Zm4.75 1.25a.75.75 0 0 0-1.5 0v2.5h-2.5a.75.75 0 0 0 0 1.5h2.5v2.5a.75.75 0 0 0 1.5 0v-2.5h2.5a.75.75 0 0 0 0-1.5h-2.5v-2.5Z" clip-rule="evenodd" />
                                            </svg>
                                        </template>
                                    </button>
                                </div>
                            </td>

                            <!-- Keterangan / Sesi -->
                            <td style="font-size: 12px;" x-text="t.keterangan || '-'"></td>

                            <!-- Status Badge -->
                            <td style="text-align: center; white-space: nowrap;">
                                <span
                                    style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600;"
                                    :style="{
                                        background: t.status_color === 'success' ? '#dcfce7' : (t.status_color === 'danger' ? '#fee2e2' : (t.status_color === 'warning' ? '#fef3c7' : '#e0f2fe')),
                                        color: t.status_color === 'success' ? '#15803d' : (t.status_color === 'danger' ? '#b91c1c' : (t.status_color === 'warning' ? '#b45309' : '#0369a1'))
                                    }"
                                    x-text="t.status"
                                ></span>
                            </td>

                            <!-- Kuota -->
                            <td style="text-align: center; white-space: nowrap; font-size: 12px;">
                                <span style="font-weight: 700;" x-text="t.jumlah_digunakan"></span>
                                <span style="color: #94a3b8;" x-text="'/ ' + (t.kuota_penggunaan ? t.kuota_penggunaan : '∞') + ' {{ __('Peserta') }}'"></span>
                            </td>

                            <!-- Masa Berlaku -->
                            <td style="white-space: nowrap; font-size: 12px; color: #64748b;">
                                <template x-if="t.masa_berlaku_mulai || t.masa_berlaku_selesai">
                                    <div>
                                        <div style="font-weight: 500;" x-text="t.masa_berlaku_mulai || '-'"></div>
                                        <div style="font-size: 11px; color: #94a3b8;" x-text="'&darr; {{ __('s/d') }} ' + (t.masa_berlaku_selesai || '{{ __('Seterusnya') }}')"></div>
                                    </div>
                                </template>
                                <template x-if="!t.masa_berlaku_mulai && !t.masa_berlaku_selesai">
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; background: #dcfce7; color: #15803d;">
                                        {{ __('Tanpa Batas') }}
                                    </span>
                                </template>
                            </td>

                            <!-- Action Link -->
                            <td style="text-align: right; white-space: nowrap;">
                                <a
                                    :href="'/admin/ujian-tokens/' + t.id + '/edit'"
                                    target="_blank"
                                    style="font-size: 12px; font-weight: 600; color: #3b82f6; text-decoration: none;"
                                >
                                    {{ __('Edit') }} &rarr;
                                </a>
                            </td>
                        </tr>
                    </template>

                    <template x-if="tokens.length === 0">
                        <tr>
                            <td colspan="6" style="padding: 32px; text-align: center; color: #94a3b8; font-size: 13px;">
                                {{ __('Belum ada token untuk ujian ini.') }}
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- TAMPILAN 2: FORMULIR BUAT TOKEN BARU (MODE CREATE)        -->
    <!-- ======================================================== -->
    <div x-show="mode === 'create'" x-cloak style="display: flex; flex-direction: column; gap: 14px;">
        <!-- Header Bar: Tombol Kembali + Judul Form -->
        <div class="token-modal-header-bar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <button
                    type="button"
                    x-on:click="mode = 'list'"
                    :disabled="isSubmitting"
                    class="token-btn-secondary"
                >
                    &larr; {{ __('Kembali ke Daftar Token') }}
                </button>
                <div style="border-left: 1px solid rgba(156, 163, 175, 0.3); padding-left: 10px;">
                    <h3 style="font-size: 14px; font-weight: 700; margin: 0;">
                        {{ __('Buat Token Ujian Baru') }}
                    </h3>
                    <p style="font-size: 11px; color: #64748b; margin: 0;">
                        {{ $ujian->nama_ujian }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Form Card Container (Clean Light & Dark Mode) -->
        <div class="token-form-card">
            <div x-on:keydown.enter="submitCreateToken()" style="display: flex; flex-direction: column; gap: 16px;">

                <!-- Alert Error jika ada -->
                <template x-if="errorMessage">
                    <div style="padding: 10px 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #b91c1c; font-size: 12px; font-weight: 500;" x-text="errorMessage"></div>
                </template>

                <!-- Input Kode Token -->
                <div>
                    <label class="token-form-label">
                        {{ __('Kode Token') }} <span style="color: #ef4444;">*</span>
                    </label>
                    <div style="display: flex; gap: 8px;">
                        <input
                            type="text"
                            x-model="form.token"
                            required
                            maxlength="50"
                            placeholder="Contoh: DONLIM01"
                            class="token-form-input"
                            style="flex: 1; font-family: ui-monospace, SFMono-Regular, monospace; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;"
                        />
                        <button
                            type="button"
                            x-on:click="generateRandomToken()"
                            class="token-btn-random"
                            title="{{ __('Generate Acak') }}"
                        >
                            <svg style="width: 15px; height: 15px;" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 0 1-9.201 2.466l-.312-.311h2.433a.75.75 0 0 0 0-1.5H3.75a.75.75 0 0 0-.75.75v4.482a.75.75 0 0 0 1.5 0v-2.128l.45.45a7 7 0 0 0 11.758-3.176.75.75 0 0 0-1.396-.533ZM4.688 8.576a5.5 5.5 0 0 1 9.201-2.466l.312.311h-2.433a.75.75 0 0 0 0 1.5h4.482a.75.75 0 0 0 .75-.75V2.689a.75.75 0 0 0-1.5 0v2.128l-.45-.45A7 7 0 0 0 3.292 7.543a.75.75 0 0 0 1.396.533Z" clip-rule="evenodd" />
                            </svg>
                            {{ __('Acak') }}
                        </button>
                    </div>
                </div>

                <!-- Input Keterangan / Sesi -->
                <div>
                    <label class="token-form-label">
                        {{ __('Keterangan / Sesi') }}
                    </label>
                    <input
                        type="text"
                        x-model="form.keterangan"
                        placeholder="{{ __('Contoh: Sesi Pagi / Batch 1') }}"
                        class="token-form-input"
                    />
                </div>

                <!-- Input Batas Kuota -->
                <div>
                    <label class="token-form-label">
                        {{ __('Batas Kuota Penggunaan') }}
                    </label>
                    <div style="position: relative;">
                        <input
                            type="number"
                            min="1"
                            x-model="form.kuota_penggunaan"
                            placeholder="{{ __('Tak terbatas (biarkan kosong)') }}"
                            class="token-form-input"
                            style="padding-right: 75px;"
                        />
                        <span style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #94a3b8; pointer-events: none;">
                            {{ __('Peserta') }}
                        </span>
                    </div>
                </div>

                <!-- Dua Kolom: Mulai Berlaku & Berakhir -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div>
                        <label class="token-form-label">
                            {{ __('Mulai Berlaku') }}
                        </label>
                        <input
                            type="datetime-local"
                            x-model="form.masa_berlaku_mulai"
                            class="token-form-input"
                        />
                    </div>
                    <div>
                        <label class="token-form-label">
                            {{ __('Berakhir') }}
                        </label>
                        <input
                            type="datetime-local"
                            x-model="form.masa_berlaku_selesai"
                            class="token-form-input"
                        />
                    </div>
                </div>

                <!-- Toggle Aktif -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 4px;">
                    <span class="token-form-label" style="margin-bottom: 0;">
                        {{ __('Status Token Aktif') }}
                    </span>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" x-model="form.is_active" style="width: 16px; height: 16px; accent-color: #2563eb; cursor: pointer;" />
                        <span style="margin-left: 8px; font-size: 12px; color: #64748b;" x-text="form.is_active ? '{{ __('Aktif') }}' : '{{ __('Nonaktif') }}'"></span>
                    </label>
                </div>

                <!-- Footer Form: Tombol Batal & Simpan -->
                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 8px; padding-top: 14px; border-top: 1px solid rgba(156, 163, 175, 0.2);">
                    <button
                        type="button"
                        x-on:click="mode = 'list'"
                        :disabled="isSubmitting"
                        class="token-btn-secondary"
                    >
                        {{ __('Batal') }}
                    </button>
                    <button
                        type="button"
                        x-on:click="submitCreateToken()"
                        :disabled="isSubmitting"
                        class="token-btn-primary"
                    >
                        <template x-if="isSubmitting">
                            <svg style="animation: spin 1s linear infinite; width: 14px; height: 14px; color: white;" fill="none" viewBox="0 0 24 24">
                                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </template>
                        <span x-text="isSubmitting ? '{{ __('Menyimpan...') }}' : '{{ __('Simpan Token') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
