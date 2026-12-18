<?php

namespace App\Filament\Resources\Certificates;

use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Certificates\Pages\EditCertificate;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\Certificates\Schemas\CertificateForm;
use App\Filament\Resources\Certificates\Tables\CertificatesTable;
use App\Models\Certificate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    public static function getNavigationGroup(): ?string
    {
        return __('Certificate');
    }

    public static function getNavigationLabel(): string
    {
        return __('Data Sertifikat');
    }

    public static function getModelLabel(): string
    {
        return __('Sertifikat');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Data Sertifikat');
    }

    public static function getNavigationBadge(): ?string
    {
        $cutoff = now('Asia/Jakarta')->startOfDay()->addDays(30)->toDateString();
        $expirySql = Certificate::effectiveExpirySql();
        $urgent = Certificate::query()
            ->where('is_renewed', false)
            ->whereRaw("{$expirySql} IS NOT NULL")
            ->whereRaw("DATE({$expirySql}) <= ?", [$cutoff])
            ->count();

        return $urgent > 0 ? (string) $urgent : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        $today = now('Asia/Jakarta')->startOfDay()->toDateString();
        $expirySql = Certificate::effectiveExpirySql();
        $hasExpired = Certificate::query()
            ->where('is_renewed', false)
            ->whereRaw("{$expirySql} IS NOT NULL")
            ->whereRaw("DATE({$expirySql}) < ?", [$today])
            ->exists();

        return $hasExpired ? 'danger' : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return CertificateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CertificatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
            'create' => CreateCertificate::route('/create'),
            'edit' => EditCertificate::route('/{record}/edit'),
        ];
    }
}
