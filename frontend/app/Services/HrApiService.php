<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class HrApiService
{
    /**
     * Daftar seluruh resource yang tersedia di Backend HR Data Bank API.
     * Nilai boolean menandakan apakah resource bersifat read-only.
     */
    public const RESOURCES = [
        // Master Data
        'departemens' => false,
        'posisis' => false,
        'karyawans' => false,
        'lowongans' => false,
        'lamarans' => false,
        'pemberkasan-mcus' => false,
        'users' => false,
        'roles' => false,

        // Examination
        'soals' => false,
        'ujians' => false,
        'soal-ujians' => false,
        'ujian-tokens' => false,
        'hasil-ujians' => false,
        'jawaban-pesertas' => false,

        // Training Management
        'rooms' => false,
        'training-requests' => false,
        'tna-plans' => false,
        'training-agreements' => false,
        'compensation-rules' => false,
        'training-activities' => false,

        // Certificate & Career
        'certificates' => false,
        'career-records' => false,

        // Management & CMS
        'internal-documents' => false,
        'news-posts' => false,
        'audit-logs' => true,

        // Recruitment ATS
        'recruitment-sources' => false,
        'recruitment-needs' => false,
        'interviews' => false,
        'offerings' => false,
        'onboardings' => false,

        // Public Portal & Kemitraan
        'pesan-kontaks' => false,
        'proposal-kemitraans' => false,
    ];

    private function client(bool $withAuth = true): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.hr_backend.url', 'http://127.0.0.1:8001/api'), '/');
        $token = (string) config('services.hr_backend.token', '');
        $timeout = max(60, (int) config('services.hr_backend.timeout', 10));

        $request = Http::baseUrl($baseUrl)
            ->withHeaders(array_merge([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ], $this->publicHostHeaders()))
            ->timeout($timeout);

        if ($withAuth && $token !== '') {
            $request = $request->withToken($token);
        }

        return $request;
    }

    /**
     * @return array<string, string>
     */
    private function publicHostHeaders(): array
    {
        if (app()->runningInConsole() || ! request()) {
            return [];
        }

        $host = request()->getHost();

        return $host !== '' ? ['X-Public-Host' => $host] : [];
    }

    private function assertResource(string $resource, bool $requireWritable = false): void
    {
        if (! array_key_exists($resource, self::RESOURCES)) {
            throw new InvalidArgumentException("Resource HR API tidak dikenal: {$resource}");
        }

        if ($requireWritable && self::RESOURCES[$resource] === true) {
            throw new InvalidArgumentException("Resource {$resource} bersifat read-only.");
        }
    }

    /**
     * @param  array<string, mixed>  $params  Mendukung per_page, all, search, sort_by, sort_dir, & filter kolom.
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function getList(string $resource, array $params = []): array
    {
        $this->assertResource($resource);

        return $this->send(fn () => $this->client()->get("/{$resource}", $params), "GET /{$resource}");
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function getDetail(string $resource, int|string $id): array
    {
        $this->assertResource($resource);

        return $this->send(fn () => $this->client()->get("/{$resource}/{$id}"), "GET /{$resource}/{$id}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function create(string $resource, array $data): array
    {
        $this->assertResource($resource, requireWritable: true);

        return $this->send(fn () => $this->client()->post("/{$resource}", $data), "POST /{$resource}");
    }

    /**
     * Mengirim data + file upload (multipart/form-data) ke resource HR API.
     *
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function createWithFile(string $resource, array $data, UploadedFile $file, string $fileField = 'cv'): array
    {
        return $this->createWithFiles($resource, $data, [$fileField => $file]);
    }

    /**
     * Mengirim data + banyak file upload (multipart/form-data) ke resource HR API.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile>  $files
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function createWithFiles(string $resource, array $data, array $files): array
    {
        $this->assertResource($resource, requireWritable: true);

        $baseUrl = rtrim((string) config('services.hr_backend.url', 'http://127.0.0.1:8001/api'), '/');
        $token = (string) config('services.hr_backend.token', '');
        $timeout = max(60, (int) config('services.hr_backend.timeout', 10));

        return $this->send(function () use ($baseUrl, $token, $timeout, $resource, $data, $files) {
            $request = Http::baseUrl($baseUrl)
                ->withHeaders($this->publicHostHeaders())
                ->acceptJson()
                ->timeout($timeout);

            if ($token !== '') {
                $request = $request->withToken($token);
            }

            foreach ($files as $field => $file) {
                $request = $request->attach($field, $file->getContent(), $file->getClientOriginalName());
            }

            return $request->post("/{$resource}", $data);
        }, "POST (multipart) /{$resource}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function update(string $resource, int|string $id, array $data): array
    {
        $this->assertResource($resource, requireWritable: true);

        return $this->send(fn () => $this->client()->put("/{$resource}/{$id}", $data), "PUT /{$resource}/{$id}");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function patch(string $resource, int|string $id, array $data): array
    {
        $this->assertResource($resource, requireWritable: true);

        return $this->send(fn () => $this->client()->patch("/{$resource}/{$id}", $data), "PATCH /{$resource}/{$id}");
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function remove(string $resource, int|string $id): array
    {
        $this->assertResource($resource, requireWritable: true);

        return $this->send(fn () => $this->client()->delete("/{$resource}/{$id}"), "DELETE /{$resource}/{$id}");
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function health(): array
    {
        return $this->send(fn () => $this->client(withAuth: false)->get('/health'), 'GET /health');
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function resources(): array
    {
        return $this->send(fn () => $this->client()->get('/resources'), 'GET /resources');
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function me(): array
    {
        return $this->send(fn () => $this->client()->get('/me'), 'GET /me');
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function login(string $identifier, string $password): array
    {
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'nik';

        return $this->send(
            fn () => $this->client(withAuth: false)->post('/login', [
                $field => $identifier,
                'password' => $password,
            ]),
            'POST /login'
        );
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function logout(): array
    {
        return $this->send(fn () => $this->client()->post('/logout'), 'POST /logout');
    }

    /**
     * Cek status lamaran berdasarkan NIK atau kode registrasi melalui endpoint khusus backend.
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function lookupLamaranStatus(string $query): array
    {
        return $this->send(
            fn () => $this->client()->get('/recruitment/lamaran-status', ['query' => $query]),
            'GET /recruitment/lamaran-status'
        );
    }

    /**
     * Ambil ringkasan seluruh lamaran, status pemberkasan, dan riwayat psikotes untuk Portal Kandidat.
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function getCandidateOverview(?string $nik, ?string $email): array
    {
        $params = [];
        if ($nik !== null && trim($nik) !== '') {
            $params['nik'] = trim($nik);
        }
        if ($email !== null && trim($email) !== '') {
            $params['email'] = trim($email);
        }

        return $this->send(
            fn () => $this->client()->get('/recruitment/candidate-overview', $params),
            'GET /recruitment/candidate-overview'
        );
    }

    /**
     * Daftarkan akun kandidat baru ke tabel users Backend HR (role Kandidat).
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function registerCandidate(array $payload): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/register', $payload),
            'POST /recruitment/kandidat/register'
        );
    }

    /**
     * Langkah 1 registrasi OTP: validasi data kandidat & kirim kode verifikasi 6 digit ke email.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function requestCandidateOtp(array $payload): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/register/request-otp', $payload),
            'POST /recruitment/kandidat/register/request-otp'
        );
    }

    /**
     * Langkah 2 registrasi OTP: verifikasi kode 6 digit & aktivasi akun kandidat.
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function verifyCandidateOtp(string $email, string $code): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/register/verify-otp', [
                'email' => $email,
                'code' => $code,
            ]),
            'POST /recruitment/kandidat/register/verify-otp'
        );
    }

    /**
     * Autentikasi atau pendaftaran kandidat via Google OAuth.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function googleAuthCandidate(array $payload): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/google-auth', $payload),
            'POST /recruitment/kandidat/google-auth'
        );
    }

    /**
     * Verifikasi kode OTP 6 digit untuk pendaftaran Google.
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function verifyGoogleOtp(string $email, string $code): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/google-auth/verify-otp', [
                'email' => $email,
                'code' => $code,
            ]),
            'POST /recruitment/kandidat/google-auth/verify-otp'
        );
    }

    /**
     * Kirim ulang kode OTP 6 digit untuk pendaftaran Google.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function resendGoogleOtp(array $payload): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/google-auth/resend-otp', $payload),
            'POST /recruitment/kandidat/google-auth/resend-otp'
        );
    }

    /**
     * Autentikasi kandidat (Email atau NIK + Password) ke Backend HR.
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function loginCandidate(string $identifier, string $password): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/kandidat/login', [
                'identifier' => $identifier,
                'password' => $password,
            ]),
            'POST /recruitment/kandidat/login'
        );
    }

    /**
     * Cek ke Backend HR apakah akun kandidat pada session masih aktif (belum dihapus oleh admin).
     *
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function checkCandidateSession(int $id): array
    {
        return $this->send(
            fn () => $this->client()->get("/recruitment/kandidat/session-check/{$id}"),
            "GET /recruitment/kandidat/session-check/{$id}"
        );
    }

    /**
     * Perbarui biodata kandidat pada tabel users Backend HR.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, UploadedFile>  $files
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function updateCandidateProfile(int $id, array $payload, array $files = []): array
    {
        if ($files === []) {
            return $this->send(
                fn () => $this->client()->patch("/recruitment/kandidat/{$id}", $payload),
                "PATCH /recruitment/kandidat/{$id}"
            );
        }

        $baseUrl = rtrim((string) config('services.hr_backend.url', 'http://127.0.0.1:8001/api'), '/');
        $token = (string) config('services.hr_backend.token', '');
        $timeout = max(60, (int) config('services.hr_backend.timeout', 10));

        return $this->send(function () use ($baseUrl, $token, $timeout, $id, $payload, $files): Response {
            $request = Http::baseUrl($baseUrl)
                ->withHeaders($this->publicHostHeaders())
                ->acceptJson()
                ->timeout($timeout);

            if ($token !== '') {
                $request = $request->withToken($token);
            }

            foreach ($files as $field => $file) {
                $request = $request->attach($field, $file->getContent(), $file->getClientOriginalName());
            }

            $multipartPayload = [];
            foreach ($payload as $key => $value) {
                if (is_array($value)) {
                    $multipartPayload[$key] = json_encode($value);
                } elseif (is_bool($value)) {
                    $multipartPayload[$key] = $value ? '1' : '0';
                } elseif ($value !== null) {
                    $multipartPayload[$key] = (string) $value;
                }
            }

            return $request->post("/recruitment/kandidat/{$id}", $multipartPayload);
        }, "POST (multipart) /recruitment/kandidat/{$id}");
    }

    /**
     * Kirim hasil dan seluruh jawaban psikotes dalam 1 transaksi atomik ke backend HR.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    public function submitPsikotesBatch(array $payload): array
    {
        return $this->send(
            fn () => $this->client()->post('/recruitment/psikotes/submit', $payload),
            'POST /recruitment/psikotes/submit'
        );
    }

    /**
     * @param  callable(): Response  $callback
     * @return array{ok: bool, status: int, data: mixed, meta: ?array<string, mixed>, error: ?string, errors: array<string, mixed>}
     */
    private function send(callable $callback, string $context): array
    {
        try {
            $response = $callback();
            $status = $response->status();
            $json = $response->json();

            if ($response->successful()) {
                $isPaginated = is_array($json) && array_key_exists('current_page', $json) && array_key_exists('data', $json);

                return [
                    'ok' => true,
                    'status' => $status,
                    'data' => is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json,
                    'meta' => $isPaginated ? [
                        'current_page' => $json['current_page'] ?? 1,
                        'last_page' => $json['last_page'] ?? 1,
                        'per_page' => $json['per_page'] ?? 15,
                        'total' => $json['total'] ?? 0,
                    ] : null,
                    'error' => null,
                    'errors' => [],
                ];
            }

            $message = match ($status) {
                401 => 'Autentikasi HR API gagal (401). Periksa HR_API_TOKEN di .env.',
                403 => 'Akses ke resource HR API ditolak (403 Forbidden).',
                404 => 'Data tidak ditemukan di Backend HR (404).',
                422 => $json['message'] ?? 'Validasi data gagal (422).',
                default => $json['message'] ?? "Terjadi kesalahan pada Backend HR ({$status}).",
            };

            return [
                'ok' => false,
                'status' => $status,
                'data' => null,
                'meta' => null,
                'error' => $message,
                'errors' => is_array($json['errors'] ?? null) ? $json['errors'] : [],
            ];
        } catch (ConnectionException $e) {
            Log::warning("HR API timeout/connection error [{$context}]", ['message' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 504,
                'data' => null,
                'meta' => null,
                'error' => 'Koneksi ke Backend HR timeout atau server tidak merespons.',
                'errors' => [],
            ];
        } catch (Throwable $e) {
            Log::error("HR API unexpected error [{$context}]", ['message' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 500,
                'data' => null,
                'meta' => null,
                'error' => 'Terjadi kesalahan saat menghubungi Backend HR.',
                'errors' => [],
            ];
        }
    }
}
