<?php

namespace App\Livewire\Forms;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;
use App\Services\LdapApiService;
use App\Models\User;

class LoginForm extends Form
{
    #[Validate('required|string')]
    public string $username = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $api = new LdapApiService();

        $ldapData = $api->authenticate(
            $this->username,
            $this->password
        );

        //Verifica se o usuário tem login
        if (!$ldapData) {
            throw ValidationException::withMessages([
                'form.username' => 'Verifique o usuário ou a senha',
            ]);
        }

        //Converte os dados 
        $userLdap = collect($ldapData['data'])->first(function($perfil){
            foreach($perfil as $linha){
                if (str_starts_with($linha, 'Sistema:')) {
                        return trim(substr($linha, 9)) === config('app.name');
                }
            }
            return false;
        });
        if (! $userLdap){
            throw ValidationException::withMessages([
                'form.username' => 'Usuário não possui acesso a esse sistema',
            ]);
        }

        //Atualiza ou cadastra o usuário no Banco
        $userData = [];
        foreach($userLdap as $linha){
            [$campo, $valor] = explode(':', $linha, 2);
            $userData[$campo] = $valor;
        }

        $user = User::updateOrCreate(
            ['login' => $userData['Login'] ?? null ],
            [
                'login' => $userData['Login'],
                'name' => $userData['Nome de Guerra'],
                'email' => strtolower($userData['Email']) ?? null,
                'matricula' => $userData['Matricula'] ?? null,
                'cargo' => $userData['Cargo'] ?? null,
                'ome_disposicao' => $userData['Ome Disposição'] ?? null,
                'id_ome_disposicao' => (int)($userData['Id Ome Disposição'] ?? null),
                'secao' => $userData['Secao'] ?? null,
            ]
        );
        Auth::login($user, $this->remember);
        session()->regenerate();
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.username' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->username).'|'.request()->ip());
    }
}
