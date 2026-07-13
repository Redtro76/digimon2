<?php

namespace App\Filament\Pages\Auth;

use App\Listeners\LogUserLogin;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    protected static string $layout = 'filament.layouts.auth';

    public function mount(): void
    {
        parent::mount();

        if ($this->rememberedLoginUser() !== null) {
            $this->form->fill([
                'login' => $this->rememberedLoginUser()->email,
            ]);
        }
    }

    public function rememberedLoginUser(): ?User
    {
        if (request()->boolean('another_profile')) {
            return null;
        }

        $userId = request()->cookie(LogUserLogin::LAST_LOGIN_USER_COOKIE);

        if (! is_numeric($userId)) {
            return null;
        }

        return User::query()->find((int) $userId);
    }

    public function usingRememberedLoginProfile(): bool
    {
        return $this->rememberedLoginUser() !== null;
    }

    protected function getEmailFormComponent(): Component
    {
        if ($this->usingRememberedLoginProfile()) {
            return Hidden::make('login')
                ->default($this->rememberedLoginUser()->email);
        }

        return TextInput::make('login')
            ->label(__('Username or email address'))
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()
            ->label($this->usingRememberedLoginProfile() ? __('Continue') : __('Enter dashboard'))
            ->color('primary');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $login = Str::lower($data['login']);

        return [
            filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username' => $login,
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
