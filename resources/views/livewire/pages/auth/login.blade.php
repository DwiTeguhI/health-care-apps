<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();
        $this->form->authenticate();
        Session::regenerate();
        $user = Auth::user();
        if ($user->role == 'patient') {
            $patient = DB::table('patients')
                ->where('userid', '=', $user->id)
                ->select(['medical_number', 'full_name', 'phone_number'])
                ->first();

            if ($patient) {
                session([
                    'fullname' => $patient->full_name,
                    'medical_number' => $patient->medical_number,
                    'phone_number' => $patient->phone_number,
                ]);
            }
        } else {
            $employee = DB::table('employees')
                ->where('userid', '=', $user->id)
                ->select(['id', 'full_name', 'specialist', 'position', 'phone_number'])
                ->first();

            if ($employee) {
                session([
                    'employeeid' => $employee->id,
                    'fullname' => $employee->full_name,
                    'specialist' => $employee->specialist,
                    'position' => $employee->position,
                    'phone_number' => $employee->phone_number,
                ]);
            }
        }
        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="bg-white py-8 px-6 shadow-sm rounded-2xl sm:px-10 border border-slate-100" >
    <div class="mb-6">
        <h3 class="text-lg font-bold text-slate-800">Portal Login</h3>
        <p class="text-xs text-slate-400">Masuk untuk membuka dasbor aplikasi</p>
    </div>

    <form wire:submit="login" class="space-y-2">
        <div>
            <x-input label="Email" id="email" name="form.email" type="email" placeholder="Masukkan email Anda" wire:model="form.email">
                <x-slot:icon>
                    <x-icon name="mail" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>
        <div>
            <x-input label="Password" id="password" name="form.password" type="password" placeholder="Masukkan password Anda" wire:model="form.password">
                <x-slot:icon>
                    <x-icon name="key-round" class="size-4" />
                </x-slot:icon>
            </x-input>
        </div>

        <div class="flex flex-row items-center justify-between">
            @if (Route::has('password.request'))
                <a class="text-sm font-bold text-blue-400 hover:text-blue-600 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}" wire:navigate>
                    Lupa Password ?
                </a>
            @endif
        </div>

        <!-- Remember Me -->
        {{-- <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div> --}}

        <div class="flex items-center">
            <x-button type="submit" class="w-full" >
                Masuk
            </x-button>
        </div>
    </form>
     <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-center text-xs text-slate-500">
            bukan member klinik ? 
            <a href="{{ route('register') }}" class="text-sm font-bold text-blue-400 hover:text-blue-600 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" wire:navigate >Daftar</a>
        </p>
    </div>
</div>
