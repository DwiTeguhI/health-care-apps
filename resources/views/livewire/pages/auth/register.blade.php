<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

new #[Layout('layouts.guest')] class extends Component
{
    public ?\stdClass $patientSelected = null;
    public string $username = '';
    public string $email = '';
    public string $password = '';
    public bool $disabledEmail = false;

    public string $medicalNumber = '';
    public string $fullname = '';
    public string $identity = '';
    public string $alias = '';
    public string $dob = '';
    public string $religion = '';
    public string $educationLevel = '';
    public string $maritalStatus = '';
    public string $phoneNumber = '';

    public int $addressId = 0;
    public string $address = '';

    public array $aliases = [];
    public array $educations = [];
    public array $marital = [];


    public function mount(): void {
        $this->aliases = getAliases();
        $this->educations = getEducationLevels();
        $this->marital = getMaritalStatus();
    }

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $this->validate(
            [
                'username' => 'required|min:3|max:50',
                'email' => 'required|email|max:100',
                'password' => 'required|min:6',
                'fullname' => 'required|min:5|max:100',
                'identity' => 'required|numeric|min_digits:16|max_digits:16',
                'dob' => 'required',
                'alias' => 'required',
                'religion' => 'required|min:4|max:50',
                'educationLevel' => 'required',
                'maritalStatus' => 'required',
                'phoneNumber' => 'required|numeric|digits_between:12,15',
                'address' => 'required'
            ],
            [
                'username.required' => 'Username harus diisi',
                'username.min' => 'Username minimal 3 karakter',
                'username.max' => 'Username maksimal 50 karakter',
                'email.required' => 'Email harus diisi',
                'email.email' => 'Email tidak valid',
                'email.max' => 'Email maksimal 100 karakter',
                'password.required' => 'Password harus diisi',
                'password.min' => 'Password minimal 6 karakter',
                'fullname.required' => 'Nama lengkap harus diisi',
                'fullname.min' => 'Nama lengkap minimal 5 karakter',
                'fullname.max' => 'Nama lengkap maksimal 100 karakter',
                'identity.required' => 'NIK harus diisi',
                'identity.numeric' => 'NIK harus berupa angka',
                'identity.min_digits' => 'NIK harus terdiri dari 16 angka',
                'identity.max_digits' => 'NIK harus terdiri dari 16 angka',
                'dob.required' => 'Tanggal lahir harus diisi',
                'alias.required' => 'Gelar harus dipilih',
                'religion.required' => 'Agama harus diisi',
                'religion.min' => 'Agama minimal 4 karakter',
                'religion.max' => 'Agama maksimal 50 karakter',
                'educationLevel.required' => 'Tingkat pendidikan harus dipilih',
                'maritalStatus.required' => 'Status kawin harus dipilih',
                'phoneNumber.required' => 'Nomor telepon harus diisi',
                'phoneNumber.numeric' => 'Nomor telepon harus berupa angka',
                'phoneNumber.digits_between' => 'Nomor telepon harus terdiri dari 12-15 angka',
                'address.required' => 'Alamat harus diisi'
            ]
        );

        DB::beginTransaction();
        $now = Carbon::now();
        try {
            if ($this->patientSelected) {
                $userid = DB::table('users')
                    ->insertGetId([
                        'name' => $this->fullname,
                        'username' => $this->username,
                        'email' => $this->email,
                        'password' => Hash::make($this->password),
                        'role' => 'patient'
                    ]);

                DB::table('patients')
                    ->where('id', '=', $this->patientSelected->id)
                    ->update([
                        'userid' => $userid,
                        'full_name' => $this->fullname,
                        'identity_number' => $this->identity,
                        'alias' => $this->alias,
                        'birthdate' => $this->dob,
                        'religion' => $this->religion,
                        'education_level' => $this->educationLevel,
                        'marital' => $this->maritalStatus,
                        'gender' => getGenderFromAlias($this->alias),
                        'phone_number' => $this->phoneNumber,
                        'email' => $this->email,
                        'updated_at' => $now
                    ]);

                if ($this->addressId > 0) {
                    DB::table('patient_addresses')
                        ->where('id', '=', $this->addressId)
                        ->update([
                            'detail' => $this->address,
                            'updated_at' => $now
                        ]);
                } else {
                    DB::table('patient_addresses')
                        ->insert([
                            'patient_id' => $this->patientSelected->id,
                            'type' => 'lain',
                            'detail' => $this->address,
                            'is_primary' => true,
                            'created_at' => $now,
                            'updated_at' => $now
                        ]);
                }
            } else {
                $patient = DB::table('patients')
                    ->where('identity_number', '=', $this->identity)
                    ->orWhere('email', '=', $this->email)
                    ->first();

                if ($patient) {
                    if ($patient->identity_number === $this->identity) {
                        throw new \Exception('Data NIK sudah terdaftar');
                    }
                    
                    if ($patient->email === $this->email) {
                        throw new \Exception('Data email sudah terdaftar');
                    }
                }

                $userid = DB::table('users')
                    ->insertGetId([
                        'name' => $this->fullname,
                        'username' => $this->username,
                        'email' => $this->email,
                        'password' => Hash::make($this->password),
                        'role' => 'patient'
                    ]);

                $patientId = DB::table('patients')
                    ->insertGetId([
                        'userid' => $userid,
                        'medical_number' => generateMedicalNumber(),
                        'full_name' => $this->fullname,
                        'identity_number' => $this->identity,
                        'alias' => $this->alias,
                        'birthdate' => $this->dob,
                        'religion' => $this->religion,
                        'marital' => $this->maritalStatus,
                        'education_level' => $this->educationLevel,
                        'gender' => getGenderFromAlias($this->alias),
                        'phone_number' => $this->phoneNumber,
                        'email' => $this->email,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                    
                DB::table('patient_addresses')
                    ->insert([
                        'patient_id' => $patientId,
                        'type' => 'lain',
                        'detail' => $this->address,
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
            }

            DB::commit();
            $this->dispatch('notify', type: 'success', message: 'Berhasil mendaftarkan akun');
            $this->redirect(route('login', absolute: false), navigate: true);
        } catch (\Exception $e) {
            DB::rollBack();
            error_log('register : ' . $e->getMessage());
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (\Throwable $th) {
            DB::rollBack();
            error_log('register : ' . $th->getMessage());
            $this->dispatch('notify', type: 'error', message: 'Terjadi kesalahan saat mendaftarkan akun');
        }
    }

    public function checkMedicalNumber(): void {
        $this->validate(
            ['medicalNumber' => 'required'],
            ['medicalNumber.required' => 'Nomor Rekam Medis tidak boleh kosong'],
            ['medicalNumber' => 'Nomor Rekam Medis']
        );

        try {
            $patient = DB::table('patients')
                ->where('medical_number', '=', $this->medicalNumber)
                ->first();

            if (!$patient) {
                $this->dispatch('notify', type: 'error', message: 'Nomor rekam medis tidak ditemukan');
                return;
            }

            if ($patient->userid != NULL || $patient->userid != '') {
                $this->dispatch('notify', type: 'error', message: 'Data dengan nomor rekam medis sudah terdaftar');
                return;
            }

            $this->disabledEmail = true;
            $this->email = $patient->email;
            $this->fullname = $patient->full_name;
            $this->identity = $patient->identity_number;
            $this->alias = $patient->alias;
            $this->dob = $patient->birthdate;
            $this->religion = $patient->religion;
            $this->educationLevel = $patient->education_level;
            $this->maritalStatus = $patient->marital;;
            $this->phoneNumber = $patient->phone_number;

            // getting address
            $address = DB::table('patient_addresses')
                ->where('patient_id', '=', $patient->id)
                ->orderBy('is_primary', 'desc')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($address) {
                $this->addressId = $address->id;
                $this->address = $address->detail;
            }

            $this->patientSelected = $patient;
            $this->dispatch('notify', type: 'success', message: 'Nomor rekam medis tersedia');
        } catch (\Throwable $th) {
            $this->dispatch('notify', type: 'error', message: 'Terjadi kesalahan saat memeriksa nomor rekam medis');
        }
    }
}; ?>

<div class="bg-white py-8 px-6 shadow-sm rounded-2xl sm:px-10 border border-slate-100">
    <div class="mb-6">
        <h3 class="text-lg font-bold text-slate-800">Portal Registrasi</h3>
        <p class="text-xs text-slate-400">Daftarkan akun untuk membuka dasbor aplikasi</p>
    </div>

    <div class="mb-3 space-y-3 border-b border-slate-100 pb-3">
        <div>
            <x-input id="medicalNumber" name="medicalNumber" label="Nomor Rekam Medis" placeholder="Masukkan nomor rekam medis" wire:model="medicalNumber" />
        </div>

        <div>
            <x-button type="button" class="w-full" wire:click="checkMedicalNumber" >
                Cek Nomor Rekam Medis
            </x-button>
            <span class="text-xs text-slate-400 mt-1">*gunakan nomor rekam medis yang terdaftar di klinik</span>
        </div>
    </div>
    
    <form wire:submit="register" class="space-y-3">
        <div>
            <x-input label="Username" id="username" name="username" type="text" placeholder="Masukkan username Anda" wire:model="username" :required="true" />
        </div>
        <div>
            <x-input label="Email" id="email" name="email" type="email" placeholder="Masukkan email Anda" wire:model="email" :required="true" :disabled="$disabledEmail" />
        </div>
        <div>
            <x-input label="Password" id="password" name="password" type="password" placeholder="Masukkan password Anda" wire:model="password" :required="true" />
        </div>
        <div>
            <x-input label="Nama Lengkap" id="fullname" name="fullname" type="text" placeholder="Masukkan nama Anda" wire:model="fullname" :required="true" />
        </div>
        <div>
            <x-input label="NIK" id="identity" name="identity" type="text" placeholder="Masukkan NIK Anda" wire:model="identity" :required="true" />
        </div>
        <div>
            <x-select id="alias" name="alias" label="Gelar" :required="true" :options="$aliases" wire:model="alias" placeholder="Pilih Gelar" />
        </div>
        <div>
            <x-input label="Tanggal Lahir" id="dob" name="dob" type="date" placeholder="Tanggal lahir Anda" wire:model="dob" :required="true" />
        </div>
        <div>
            <x-input label="Agama" id="religion" name="religion" type="text" placeholder="Agama" wire:model="religion" :required="true" />
        </div>
        <div>
            <x-select id="educationLevel" name="educationLevel" label="Tingkat Pendidikan" :required="true" :options="$educations" wire:model="educationLevel" placeholder="Pilih Tingkat Pendidikan" />
        </div>
        <div>
            <x-select id="maritalStatus" name="maritalStatus" label="Status Kawin" :required="true" :options="$marital" wire:model="maritalStatus" placeholder="Pilih Status Kawin" />
        </div>
        <div>
            <x-input label="Nomor Telepon" id="phoneNumber" name="phoneNumber" type="text" placeholder="Masukkan nomor telepon Anda" wire:model="phoneNumber" :required="true" />
        </div>
        <div>
            <x-input label="Alamat" id="address" name="address" type="textarea" placeholder="Masukkan alamat Anda" wire:model="address" :required="true" />
        </div>

        <div class="flex items-center">
            <x-button type="submit" class="w-full" >
                Daftar
            </x-button>
        </div>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-center text-xs text-slate-500">
            Sudah memiliki akun ? 
            <a href="{{ route('login') }}" class="text-sm font-bold text-blue-400 hover:text-blue-600 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" wire:navigate >Masuk</a>
        </p>
    </div>
</div>
