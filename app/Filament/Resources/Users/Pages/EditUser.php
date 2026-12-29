<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string
    {
        return ($this->record->isManagedByMetabase() ? 'Atur Akses · ' : 'Ubah Akun · ').$this->record->name;
    }

    /**
     * Status akun disembunyikan dari serialisasi model, jadi harus diisi sendiri ke formulir.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['account_status'] = $this->record->account_status;

        return $data;
    }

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
