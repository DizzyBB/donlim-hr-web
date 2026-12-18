<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offering;
use App\Models\SystemSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OfferingLetterPdfController extends Controller
{
    public function download(Offering $offering): Response
    {
        Gate::authorize('view', $offering);

        $offering->loadMissing(['lamaran', 'departemen', 'creator']);

        $companyName = (string) SystemSetting::getValue('company_name', 'PT Donlim Technology Indonesia');
        $companyAddress = (string) SystemSetting::getValue('company_address', 'Kawasan Industri JIPS, Demak, Jawa Tengah, Indonesia');
        $hrSignatory = (string) SystemSetting::getValue('offering_signatory_name', 'HRD Manager');

        $pdf = Pdf::loadView('pdf.offering-letter', [
            'offering' => $offering,
            'companyName' => $companyName,
            'companyAddress' => $companyAddress,
            'hrSignatory' => $hrSignatory,
        ])->setPaper('a4');

        $filename = 'Offering-Letter-'.str($offering->kode_offering)->slug().'.pdf';

        return $pdf->stream($filename);
    }

    public function exportList(): Response
    {
        Gate::authorize('viewAny', Offering::class);

        $offerings = Offering::query()->with(['lamaran'])->orderByDesc('id')->get();
        $companyName = (string) SystemSetting::getValue('company_name', 'PT Donlim Technology Indonesia');
        $companyAddress = (string) SystemSetting::getValue('company_address', 'Kawasan Industri JIPS, Demak, Jawa Tengah, Indonesia');

        $pdf = Pdf::loadView('pdf.offerings-list', [
            'offerings' => $offerings,
            'companyName' => $companyName,
            'companyAddress' => $companyAddress,
        ])->setPaper('a4', 'landscape');

        $filename = 'Rekap-Offering-'.now('Asia/Jakarta')->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }
}
