<?php
    use App\Livewire\Forms\ProfileForm;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;

    use function Livewire\Volt\{state, on, mount, form, placeholder};

    form(ProfileForm::class, 'profile');
    state([
        'isEditing' => false,
        'aliases' => [],
        'maritals' => [],
        'levels' => [],
        'patient'
    ]);

    placeholder(function () {
        return view('livewire.placeholders.form-update-profile');
    });

    mount(function () {
        $userid = Auth::user()->id;

        $this->aliases = getAliases();
        $this->levels = getEducationLevels();
        $this->maritals = getMaritalStatus();

        $patient = DB::table('patients')
            ->where('userid', '=', $userid)
            ->first();

        error_log("userid : " . $userid . " patient " . json_encode($patient));

        $this->profile->fullname = optional($patient)->full_name ?? '';
        $this->profile->email = optional($patient)->email ?? '';
        $this->profile->identity = optional($patient)->identity_number ?? '';
        $this->profile->dob = optional($patient)->birthdate ?? '';
        $this->profile->alias = optional($patient)->alias ?? '';
        $this->profile->maritalStatus = optional($patient)->marital ?? '';
        $this->profile->phonenumber = optional($patient)->phone_number ?? '';
        $this->profile->religion = optional($patient)->religion ?? '';
        $this->profile->educationLevel = optional($patient)->education_level ?? '';
        $this->profile->patientid = optional($patient)->id ?? 0;

        $this->patient = $patient;
    });

    $onEdit = function () {
        $this->isEditing = true;
    };

    $onCancelEdit = function () {
        $patient = $this->patient;

        $this->profile->fullname = optional($patient)->full_name ?? '';
        $this->profile->email = optional($patient)->email ?? '';
        $this->profile->identity = optional($patient)->identity_number ?? '';
        $this->profile->dob = optional($patient)->birthdate ?? '';
        $this->profile->alias = optional($patient)->alias ?? '';
        $this->profile->maritalStatus = optional($patient)->marital ?? '';
        $this->profile->phonenumber = optional($patient)->phone_number ?? '';
        $this->profile->religion = optional($patient)->religion ?? '';
        $this->profile->educationLevel = optional($patient)->education_level ?? '';
        $this->profile->patientid = optional($patient)->id ?? 0;

        $this->isEditing = false;
    };

    $onUpdateData = function () {
        $result = $this->profile->updateDataProfile();
        if ($result['success']) {
            $this->dispatch('notify', type: 'success', message: $result['message']);
            $this->dispatch('updated-profile');

            $this->isEditing = false;
        } else {
            $this->onCancelEdit();
            $this->dispatch('notify', type: 'error', message: $result['message']);
        }
    }
?>

<div class="bg-white rounded-lg p-5 space-y-5">
    <div class="flex flex-row items-center gap-3 border-b border-slate-200 pb-2" >
        <x-icon name="user" class="size-5" />
        <h3 class="text-lg font-bold text-slate-800" >Ubah Profil Detil</h3>
    </div>
    <div class="py-2" >
        <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
            <div class="md:col-span-3">
                <x-input id="profile.fullname" label="Nama Lengkap" name="profile.fullname" type="text" autocomplete="off" 
                    placeholder="Masukkan nama Anda" :required="true" :disabled="!$isEditing"
                    wire:model="profile.fullname" />
            </div>
            <div class="md:col-span-3">
                <x-input id="profile.email" label="Email" name="profile.email" type="email" autocomplete="off" 
                    placeholder="Masukkan email Anda" :disabled="true" 
                    wire:model="profile.email" />
            </div>
            <div class="md:col-span-3" >
                <x-input label="NIK" id="profile.identity" name="profile.identity" type="text" placeholder="Masukkan NIK Anda" :required="true" :disabled="true" 
                wire:model="profile.identity"/>
            </div>
            <div>
                <x-input label="Tanggal Lahir" id="profile.dob" name="profile.dob" type="date" placeholder="Tanggal lahir Anda" :required="true" :disabled="!$isEditing" 
                wire:model="profile.dob"/>
            </div>
            <div>
                <x-select id="profile.alias" name="profile.alias" label="Gelar" :required="true" :options="$aliases" placeholder="Pilih Gelar" :disabled="true" :disabled="!$isEditing" wire:model="profile.alias" />
            </div>
            <div>
                <x-select id="profile.maritalStatus" name="profile.maritalStatus" label="Status Kawin" :required="true" :options="$maritals" placeholder="Pilih Status Kawin" :disabled="!$isEditing" wire:model="profile.maritalStatus" />
            </div>
            <div class="md:col-span-2">
                <x-input id="profile.phonenumber" label="Nomor Telepon" name="profile.phonenumber" type="number" autocomplete="off" 
                    placeholder="Masukkan nomor telepon Anda" :required="true" :disabled="!$isEditing" wire:model="profile.phonenumber" />
            </div>
            <div class="md:col-span-2" >
                <x-input label="Agama" id="profile.religion" name="profile.religion" type="text" placeholder="Agama" :required="true" :disabled="!$isEditing" wire:model="profile.religion" />
            </div>
            <div class="md:col-span-2" >
                <x-select id="profile.educationLevel" name="profile.educationLevel" label="Tingkat Pendidikan" :required="true" :options="$levels" placeholder="Pilih Tingkat Pendidikan" :disabled="!$isEditing" wire:model="profile.educationLevel" />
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
