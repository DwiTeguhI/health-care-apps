<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate(
            [
                'email' => 'required|email',
            ],
            [
                'email.required' => 'Email harus diisi',
                'email.email' => 'Email tidak valid'
            ]
        );

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->dispatch('notify', type: 'error', message: __($status));
            return;
        }

        $this->reset('email');
        $this->dispatch('notify', type: 'success', message: 'Kami berhasil mengirimkan email untuk reset password');
    }
}; ?>
<div class="bg-white py-8 px-6 shadow-sm rounded-2xl sm:px-10 border border-slate-100" >
    <div class="mb-6">
        <h3 class="text-lg font-bold text-slate-800">Portal Lupa Password</h3>
    </div>

    <form wire:submit="sendPasswordResetLink" class="space-y-2">
        <div>
            <x-input label="Email" id="email" name="email" type="email" placeholder="Masukkan email Anda" wire:model="email">
                <x-slot:icon>
                    <x-icon name="mail" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>

        <div class="flex items-center">
            <x-button type="submit" class="w-full" >
                Kirm tautan reset password
            </x-button>
        </div>
    </form>
    <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-center text-xs text-slate-500">
            <a href="{{ route('login') }}" class="text-sm font-bold text-blue-400 hover:text-blue-600 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" wire:navigate >Kembali ke halaman login</a>
        </p>
    </div>
</div>
