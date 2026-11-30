<?php
    use App\Livewire\Forms\ProfileForm;
    use Illuminate\Support\Facades\Auth;

    use function Livewire\Volt\{form};
    form(ProfileForm::class, 'profile');

    $onChangePassword = function () {
        $result = $this->profile->updatePasswordAccount();
        if ($result['success']) {
            $this->dispatch('notify', type: 'success', message: 'Password berhasil diubah');

            sleep(3);
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            $this->redirectRoute('login', navigate: true);
        } else {
            $this->dispatch('notify', type: 'error', message: $result['message']);
            $this->profile->password = '';
            $this->profile->password_confirmation = '';
        }
    }
?>

<div class="bg-white rounded-lg p-5 space-y-5" >
    <div class="flex flex-row items-center gap-3 border-b border-slate-200 pb-2" >
        <x-icon name="key-round" class="size-5" />
        <h3 class="text-lg font-bold text-slate-800" >Ubah Kredensial Password</h3>
    </div>
    <div class="py-2" >
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <x-input id="profile.password" label="Password Baru" name="profile.password" type="password" autocomplete="off" 
                    placeholder="Masukkan password baru" :required="true" 
                    wire:model="profile.password" />
            </div>
            <div>
                <x-input label="Konfirmasi Password" id="profile.password_confirmation" name="profile.password_confirmation" type="password" placeholder="Masukkan password konfirmasi" :required="true"
                wire:model="profile.password_confirmation"/>
            </div>
        </div>
    </div>
    <div class="flex flex-row items-center justify-end border-t border-slate-200 pt-2">
        <x-button size="sm" wire:click="onChangePassword" wire:loading.attr="disabled" >
            Ubah Password
        </x-button>
    </div>
</div>
