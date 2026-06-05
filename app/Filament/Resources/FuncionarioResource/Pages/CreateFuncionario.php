<?php

namespace App\Filament\Resources\FuncionarioResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\FuncionarioResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateFuncionario extends CreateRecord
{
    protected static string $resource = FuncionarioResource::class;

    private ?string $generatedPassword = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['role'] = UserRole::Funcionario;
        $data['must_change_password'] = true;

        if (empty($data['password'])) {
            $this->generatedPassword = Str::password(16);
            $data['password'] = $this->generatedPassword;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->generatedPassword !== null) {
            Notification::make()
                ->title('Funcionário criado')
                ->body("Password gerada: {$this->generatedPassword} — copie agora, não será mostrada novamente.")
                ->success()
                ->persistent()
                ->send();
        } else {
            Notification::make()
                ->title('Funcionário criado')
                ->body('O funcionário deverá alterar a password no primeiro acesso.')
                ->success()
                ->send();
        }
    }
}
