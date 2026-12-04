<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/** Login dengan username (bukan email). Akun nonaktif ditolak lewat User::canAccessPanel(). */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Username')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['autocapitalize' => 'none']);
    }

    /** @return array<string, mixed> */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'username' => strtolower(trim($data['username'])),
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => 'Username atau password salah, atau akun nonaktif.',
        ]);
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Masuk ke SG Management';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Lupa password? Hubungi owner untuk reset.';
    }
}
