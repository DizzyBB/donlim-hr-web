<?php

namespace App\Filament\Resources\CertificateTemplates\Pages;

use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Models\CertificateTemplate;
use Filament\Resources\Pages\EditRecord;

class EditCertificateTemplate extends EditRecord
{
    protected static string $resource = CertificateTemplateResource::class;

    protected string $view = 'filament.resources.certificate-templates.builder';

    /**
     * @return array<string, mixed>
     */
    public function getBuilderProps(): array
    {
        $record = $this->record;

        return [
            'mode' => 'edit',
            'initialTemplate' => [
                'id' => $record->id,
                'name' => $record->name,
                'description' => $record->description,
                'orientation' => $record->orientation,
                'is_active' => (bool) $record->is_active,
                'background_url' => $record->background_url,
                'layout_config' => $record->layout_config ?: CertificateTemplate::defaultLayout(),
            ],
            'defaultLayout' => CertificateTemplate::defaultLayout(),
            'endpoints' => [
                'indexUrl' => CertificateTemplateResource::getUrl('index'),
                'updateUrl' => route('admin.certificate-templates-builder.update', $record),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
