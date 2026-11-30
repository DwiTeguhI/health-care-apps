<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate(
            [
                'token' => ['required'],
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string', 'confirmed', 'min:6']
            ],
            [
                'token.required' => 'Token tidak valid',
                'email.required' => 'Email harus diisi',
                'email.string' => 'Email tidak valid',
                'password.required' => 'Password harus diisi',
                'password.confirmed' => 'Password tidak sama',
                'password.min' => 'Password minimal 6 karakter'
            ]
        );

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->dispatch('notify', type: 'error', message: __($status));
            return;
        }

        $this->dispatch('notify', type: 'success', message: 'Password berhasil diubah');
        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div class="bg-white py-8 px-6 shadow-sm rounded-2xl sm:px-10 border border-slate-100" >
    <form wire:submit="resetPassword" class="space-y-2">
        <div>
            <x-input label="Email" id="email" name="email" type="email" placeholder="Masukkan email Anda" wire:model="email">
                <x-slot:icon>
                    <x-icon name="mail" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>

        <div>
            <x-input label="Password" id="password" name="password" type="password" placeholder="Masukkan password Anda" wire:model="password">
                <x-slot:icon>
                    <x-icon name="key-round" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>

        <div>
            <x-input label="Konfirmasi Password" id="password_confirmation" name="password_confirmation" type="password" placeholder="Masukkan ulang password Anda" wire:model="password_confirmation">
                <x-slot:icon>
                    <x-icon name="key-round" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>

        <div class="flex items-center">
            <x-button type="submit" class="w-full" >
                Reset Password
            </x-button>
        </div>
    </form>
</div>
