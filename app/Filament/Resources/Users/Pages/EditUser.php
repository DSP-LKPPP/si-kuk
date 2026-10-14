<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function afterSave(): void
    {
        if ($this->record->account_status === 'approved' && ! $this->record->approved_at) {
            $this->record->forceFill([
                'approved_at' => now(),
                'approved_by' => Auth::id(),
            ])->save();
        } elseif ($this->record->account_status !== 'approved') {
            $this->record->forceFill([
                'approved_at' => null,
                'approved_by' => null,
            ])->save();
        }
    }
}
