<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\Room;
use App\Models\TrainingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Versi PUBLIK (tanpa login, tanpa API) dari fitur Request Training & Pesan Ruang
 * Training, khusus untuk welcome.blade.php. Siapa pun yang tahu NIK bisa mengajukan
 * & melihat riwayat atas nama NIK itu — TIDAK ada verifikasi identitas tambahan.
 * Kalau nanti butuh lebih aman, pertimbangkan tambah kolom PIN sebagai verifikasi
 * kedua, atau arahkan ke Karyawan\TrainingRequestController yang pakai login.
 */
class PublicTrainingController extends Controller
{
    protected const MAX_RIWAYAT_PER_HALAMAN = 5;

    /**
     * Halaman welcome: form + (opsional) riwayat kalau ada ?nik=... di URL.
     */
    public function index(Request $request): View
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('welcome', compact('rooms'));
    }

    public function storeTraining(Request $request): RedirectResponse
    {
        if ($request->filled('estimated_budget')) {
            $rawBudget = preg_replace('/[^\d]/', '', (string) $request->input('estimated_budget'));
            $request->merge([
                'estimated_budget' => $rawBudget !== '' ? $rawBudget : null,
            ]);
        }

        $messages = [
            'nik.required' => 'NIK Pemohon wajib diisi.',
            'email.required' => 'Alamat email konfirmasi wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'title.required' => 'Nama / Judul Pelatihan wajib diisi.',
            'type.required' => 'Tipe pelatihan wajib dipilih (Internal atau Eksternal).',
            'estimated_budget.required' => 'Estimasi anggaran wajib diisi untuk pelatihan tipe eksternal.',
            'estimated_budget.numeric' => 'Estimasi anggaran harus berupa angka.',
            'estimated_budget.min' => 'Estimasi anggaran tidak boleh kurang dari 0.',
            'reason.required' => 'Alasan atau latar belakang kebutuhan pelatihan wajib diisi.',
            'objective.required' => 'Tujuan kompetensi pelatihan wajib diisi.',
            'room_id.required' => 'Ruangan training wajib dipilih untuk pelatihan tipe internal.',
            'room_id.exists' => 'Ruangan yang dipilih tidak valid atau tidak terdaftar.',
            'start_time.required' => 'Waktu mulai pelaksanaan wajib diisi.',
            'start_time.date' => 'Format waktu mulai tidak valid.',
            'end_time.required' => 'Waktu selesai pelaksanaan wajib diisi.',
            'end_time.date' => 'Format waktu selesai tidak valid.',
            'end_time.after' => 'Waktu selesai harus lebih lambat dari waktu mulai pelaksanaan.',
        ];

        $validated = $request->validateWithBag('training', [
            'nik' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:internal,external'],
            'estimated_budget' => [
                $request->input('type') === 'external' ? 'required' : 'nullable',
                'nullable',
                'numeric',
                'min:0',
            ],
            'reason' => ['required', 'string'],
            'objective' => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'room_id' => [
                $request->input('type') === 'internal' ? 'required' : 'nullable',
                'nullable',
                'exists:rooms,id',
            ],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
        ], $messages);

        return $this->simpan($validated, 'training', 'training', '#request-training');
    }

    /**
     * Pilihan tetap di dropdown form Pesan Ruang. "hrd" otomatis mengarah ke
     * record Room bernama "Ruang Pelatihan HRD" (dibuat otomatis kalau belum ada).
     * "lainnya" = ruangan bebas di luar data rooms, TIDAK ikut dicek bentrok jadwal.
     */
    protected const NAMA_RUANG_HRD = 'Ruang Pelatihan HRD';

    public function storeRoom(Request $request): RedirectResponse
    {
        $maxHours = (int) config('training.room_max_hours', 24);

        $messages = [
            'nik.required' => 'NIK Penanggung Jawab wajib diisi.',
            'email.required' => 'Alamat email konfirmasi wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'title.required' => 'Keperluan / Nama Acara wajib diisi.',
            'room_choice.required' => 'Pilihan ruangan wajib ditentukan.',
            'room_name_custom.required_if' => 'Nama ruangan khusus wajib diisi jika memilih opsi Ruangan Lainnya.',
            'start_time.required' => 'Waktu mulai pemakaian wajib diisi.',
            'start_time.date' => 'Format waktu mulai tidak valid.',
            'end_time.required' => 'Waktu selesai pemakaian wajib diisi.',
            'end_time.date' => 'Format waktu selesai tidak valid.',
            'end_time.after' => 'Waktu selesai harus lebih lambat dari waktu mulai pemakaian.',
        ];

        $validated = $request->validateWithBag('room', [
            'nik' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'room_choice' => ['required', 'in:hrd,lainnya'],
            'room_name_custom' => ['required_if:room_choice,lainnya', 'nullable', 'string', 'max:255'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
        ], $messages);

        $mulai = \Carbon\Carbon::parse($validated['start_time']);
        $selesai = \Carbon\Carbon::parse($validated['end_time']);

        if ($mulai->diffInMinutes($selesai) > $maxHours * 60) {
            return back()
                ->withErrors(['end_time' => "Durasi pemesanan ruangan maksimal {$maxHours} jam."], 'room')
                ->withInput();
        }

        if ($validated['room_choice'] === 'hrd') {
            // firstOrCreate aman dipanggil di sini karena ini handler POST (memang boleh menulis data),
            // beda dengan index() yang GET dan tidak boleh punya efek samping nulis ke DB.
            $ruangHrd = Room::firstOrCreate(
                ['name' => self::NAMA_RUANG_HRD],
                ['is_active' => true]
            );
            $validated['room_id'] = $ruangHrd->id;
            $validated['room_name_custom'] = null;
        } else {
            $validated['room_id'] = null;
            // room_name_custom sudah terisi dari input
        }

        $validated['type'] = 'internal';

        return $this->simpan($validated, 'room', 'room', '#pesan-ruang');
    }

    /**
     * Cari karyawan by NIK, cek bentrok ruangan (kalau ada room_id), simpan.
     */
    protected function simpan(array $data, string $kind, string $errorBag, string $anchor): RedirectResponse
    {
        $karyawan = Karyawan::where('nik', $data['nik'])->first();

        if (! $karyawan) {
            return back()
                ->withErrors(['nik' => 'NIK tidak ditemukan. Pastikan NIK yang diketik benar.'], $errorBag)
                ->withInput();
        }

        try {
            $trainingRequest = DB::transaction(function () use ($data, $kind, $karyawan) {
                if (! empty($data['room_id'])) {
                    Room::whereKey($data['room_id'])->lockForUpdate()->first();

                    $bentrok = TrainingRequest::query()
                        ->inRoom((int) $data['room_id'])
                        ->blocking()
                        ->overlapping($data['start_time'], $data['end_time'])
                        ->first();

                    if ($bentrok) {
                        throw new \RuntimeException(sprintf(
                            'Ruangan sudah terpakai pada %s - %s (%s).',
                            $bentrok->start_time->format('d/m/Y H:i'),
                            $bentrok->end_time->format('d/m/Y H:i'),
                            $bentrok->title
                        ));
                    }
                }

                return TrainingRequest::create([
                    'karyawan_id' => $karyawan->id,
                    'email' => $data['email'] ?? $karyawan->email,
                    'kind' => $kind,
                    'type' => $data['type'] ?? 'internal',
                    'estimated_budget' => ($kind === 'training' && ($data['type'] ?? 'internal') === 'external')
                        ? ($data['estimated_budget'] ?? null)
                        : null,
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'reason' => $data['reason'] ?? null,
                    'objective' => $data['objective'] ?? null,
                    'room_id' => $data['room_id'] ?? null,
                    'room_name_custom' => $data['room_name_custom'] ?? null,
                    'start_time' => $data['start_time'],
                    'end_time' => $data['end_time'],
                    'status' => TrainingRequest::STATUS_PENDING,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()], $errorBag)->withInput();
        }

        // Redirect balik ke welcome dengan ?nik=... supaya riwayat & pengajuan baru
        // langsung kelihatan, plus anchor supaya browser scroll ke kartu yang relevan.
        return redirect(route('welcome', ['nik' => $karyawan->nik]) . $anchor)
            ->with("success_{$kind}", "Pengajuan \"{$trainingRequest->title}\" berhasil dikirim dan menunggu persetujuan admin.");
    }
}
