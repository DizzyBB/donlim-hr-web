<?php

namespace App\Http\Middleware;

use App\Http\Controllers\CandidatePortalController;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'candidate' => $request->session()->get(CandidatePortalController::SESSION_KEY),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'lamaran_success' => fn () => $request->session()->get('lamaran_success'),
                'psikotes_success' => fn () => $request->session()->get('psikotes_success'),
                'pemberkasan_mcu_success' => fn () => $request->session()->get('pemberkasan_mcu_success'),
                'kandidat_profile_saved' => fn () => $request->session()->get('kandidat_profile_saved'),
                'kandidat_notice' => fn () => $request->session()->get('kandidat_notice'),
                'kontak_success' => fn () => $request->session()->get('kontak_success'),
                'proposal_kemitraan_success' => fn () => $request->session()->get('proposal_kemitraan_success'),
            ],
        ];
    }
}
