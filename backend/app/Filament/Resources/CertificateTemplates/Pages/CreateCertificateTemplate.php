<?php

namespace App\Filament\Resources\CertificateTemplates\Pages;

use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Models\CertificateTemplate;
use Filament\Resources\Pages\CreateRecord;

class CreateCertificateTemplate extends CreateRecord
{
    protected static string $resource = CertificateTemplateResource::class;

    protected string $view = 'filament.resources.certificate-templates.builder';

    /**
     * @return array<string, mixed>
     */
    public function getBuilderProps(): array
    {
        return [
            'mode' => 'create',
            'initialTemplate' => null,
            'defaultLayout' => CertificateTemplate::defaultLayout(),
            'endpoints' => [
                'indexUrl' => CertificateTemplateResource::getUrl('index'),
                'storeUrl' => route('admin.certificate-templates-builder.store'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
