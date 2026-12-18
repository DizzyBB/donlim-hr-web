<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;

trait HasInlineTableUpdates
{
    public function inlineUpdateRecord(int $recordId, string $field, ?string $value): void
    {
        $this->inlineUpdateFields($recordId, [$field => $value]);
    }

    /**
     * @param  array<string, ?string>  $fields
     */
    public function inlineUpdateFields(int $recordId, array $fields): void
    {
        $allowed = $this->allowedInlineFields();
        $updates = [];

        foreach ($fields as $field => $value) {
            if (in_array($field, $allowed, true)) {
                $updates[$field] = $value === '' ? null : $value;
            }
        }

        if ($updates === []) {
            return;
        }

        $modelClass = static::getResource()::getModel();
        $record = $modelClass::find($recordId);
        if (! $record) {
            return;
        }

        $record->update($updates);

        Notification::make()
            ->title(__('Perubahan disimpan'))
            ->success()
            ->send();
    }

    /**
     * @return array<int, string>
     */
    protected function allowedInlineFields(): array
    {
        return [];
    }
}
