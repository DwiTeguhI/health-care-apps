<?php

    use App\Livewire\Forms\ProfileForm;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;

    use function Livewire\Volt\{state, mount, form, placeholder};
    form(ProfileForm::class, 'profile');
    state([
        'isEditing' => false,
        'userid',
        'emergency',
    ]);

    placeholder(function () {
        return view('livewire.placeholders.form-update-contact');
    });

    mount(function () {
        $this->userid = Auth::user()->id;
        $patient = DB::table('patients')->where('userid', '=', $this->userid)
            ->select(['id', 'userid'])->first();

        $this->profile->patientid = optional($patient)->id ?? 0;
        $this->emergency = DB::table('patient_contacts')
            ->where('patient_id', '=', $this->profile->patientid)
            ->select(['*'])->first();

        $this->profile->contactid = optional($this->emergency)->id ?? 0;
        $this->profile->contactname = optional($this->emergency)->name ?? '';
        $this->profile->contactstatus = optional($this->emergency)->status ?? '';
        $this->profile->contactphone = optional($this->emergency)->phone ?? '';

    });

    $onEdit = function () {
        $this->emergency = DB::table('patient_contacts')
            ->where('patient_id', '=', $this->profile->patientid)
            ->select(['*'])->first();

        $this->profile->contactid = optional($this->emergency)->id ?? 0;
        $this->profile->contactname = optional($this->emergency)->name ?? '';
        $this->profile->contactstatus = optional($this->emergency)->status ?? '';
        $this->profile->contactphone = optional($this->emergency)->phone ?? '';

        $this->isEditing = true;
    };
    $onUpdateData = function () {
        $result = $this->profile->updateEmergencyContact();
        if ($result['success']) {
            $this->dispatch('notify', type: 'success', message: $result['message']);
            $this->isEditing = false;
        } else {
            $this->onCancelEdit();
            $this->dispatch('notify', type: 'error', message: $result['message']);
        }
    };
    $onCancelEdit = function () {
        $this->profile->contactid = optional($this->emergency)->id ?? 0;
        $this->profile->contactname = optional($this->emergency)->name ?? '';
        $this->profile->contactstatus = optional($this->emergency)->status ?? '';
        $this->profile->contactphone = optional($this->emergency)->phone ?? '';

        $this->isEditing = false;
    };
?>

<div class="bg-white rounded-lg p-5 space-y-5" >
    <div class="flex flex-row items-center gap-3 border-b border-slate-200 pb-2" >
        <x-icon name="phone-call" class="size-5" />
        <h3 class="text-lg font-bold text-slate-800" >Ubah Kontak Darurat</h3>
    </div>
    <div class="py-2" >
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div>
                <x-input id="profile.contactname" label="Nama Lengkap" name="profile.contactname" type="text" autocomplete="off" 
                    placeholder="Masukkan nama lengkap" :required="true" :disabled="!$isEditing"
                    wire:model="profile.contactname" />
            </div>
            <div>
                <x-input label="Hubungan" id="profile.contactstatus" name="profile.contactstatus" type="text" placeholder="Keluarga/Teman/Dll" :required="true" :disabled="!$isEditing"
                wire:model="profile.contactstatus"/>
            </div>
            <div>
                <x-input id="profile.contactphone" label="Nomor Telepon" name="profile.contactphone" type="number" autocomplete="off" 
                    placeholder="Masukkan nomor telepon" :required="true" :disabled="!$isEditing" wire:model="profile.contactphone" />
            </div>
        </div>
    </div>
    <div class="flex flex-row items-center justify-end border-t border-slate-200 pt-2">
        @if (!$isEditing)
            <x-button size="sm" variant="success" wire:click="onEdit" wire:loading.attr="disabled" >
                Ubah Data
            </x-button>
        @else
            <div class="flex flex-row items-center gap-2" >
                <x-button size="sm" wire:click="onUpdateData" wire:loading.attr="disabled" >
                    Simpan
                </x-button>
                <x-button size="sm" variant="danger" wire:click="onCancelEdit" >
                    Batalkan
                </x-button>
            </div>
        @endif
    </div>
</div>
