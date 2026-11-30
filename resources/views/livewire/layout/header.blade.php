<?php

    use App\Livewire\Actions\Logout;
    use Livewire\Volt\Component;

    new class extends Component {
        public function logout(Logout $logout): void {
            $logout();
            $this->redirect('/login', navigate: true);
        }
    }; 
?>

<header class="w-full h-[64px] bg-white shadow flex flex-row gap-6 items-center justify-between p-3" >
    <div class="flex flex-row gap-4 md:hidden">
        <button class="size-8 border rounded border-slate-200 text-slate-200 flex items-center justify-center"
            x-on:click="onsidebar = true"
        >
            <x-icon name="menu" class="size-4" />
        </button>
    </div>
    <div class="flex flex-row items-center md:w-full md:justify-end gap-4">
        <x-dropdown>
            <x-slot name="trigger" >
                <button class="size-8 bg-blue-200 text-blue-500 rounded-full flex items-center justify-center cursor-pointer" >
                    <x-icon name="user-circle-round" class="size-4" />
                </button>
            </x-slot>
            <x-slot name="content" >
                <x-dropdown-link :href="route('profile')" wire:navigate >
                    Profil
                </x-dropdown-link>
                <button wire:click="logout" class="w-full text-start">
                    <x-dropdown-link>
                        Keluar
                    </x-dropdown-link>
                </button>
            </x-slot>
        </x-dropdown>
    </div>
</header>
