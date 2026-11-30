<?php

namespace App\Livewire\Forms;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Validate;
use Livewire\Form;

class ProfileForm extends Form {

    // profile
    public int $patientid = 0;
    public string $fullname = '';
    public string $email = '';
    public string $identity = '';
    public string $dob = '';
    public string $alias = '';
    public string $maritalStatus = '';
    public string $phonenumber = '';
    public string $religion = '';
    public string $educationLevel = '';

    // emergency contact
    public int $contactid = 0;
    public string $contactname = '';
    public string $contactstatus = '';
    public string $contactphone = '';

    // address
    public int $addressid = 0;
    public string $address = '';

    // change password
    public string $password = '';
    public string $password_confirmation = '';

    public function updateDataProfile(): array {
        $this->validate(
            [
                'fullname' => 'required|min:5|max:100',
                'dob' => 'required',
                'alias' => 'required',
                'religion' => 'required|min:4|max:50',
                'educationLevel' => 'required',
                'maritalStatus' => 'required',
                'phonenumber' => 'required|numeric|digits_between:12,15'
            ],
            [
                'fullname.required' => 'Nama lengkap harus diisi',
                'fullname.min' => 'Nama lengkap minimal 5 karakter',
                'fullname.max' => 'Nama lengkap maksimal 100 karakter',
                'identity.required' => 'NIK harus diisi',
                'dob.required' => 'Tanggal lahir harus diisi',
                'alias.required' => 'Gelar harus dipilih',
                'religion.required' => 'Agama harus diisi',
                'religion.min' => 'Agama minimal 4 karakter',
                'religion.max' => 'Agama maksimal 50 karakter',
                'educationLevel.required' => 'Tingkat pendidikan harus dipilih',
                'maritalStatus.required' => 'Status kawin harus dipilih',
                'phonenumber.required' => 'Nomor telepon harus diisi',
                'phonenumber.numeric' => 'Nomor telepon harus berupa angka',
                'phonenumber.digits_between' => 'Nomor telepon harus terdiri dari 12-15 angka'
            ]
        );

        $now = Carbon::now();
        try {
            DB::table('patients')
                ->where('id', '=', $this->patientid)
                ->update([
                    'full_name' => $this->fullname,
                    'alias' => $this->alias,
                    'birthdate' => $this->dob,
                    'religion' => $this->religion,
                    'marital' => $this->maritalStatus,
                    'education_level' => $this->educationLevel,
                    'gender' => getGenderFromAlias($this->alias),
                    'phone_number' => $this->phonenumber,
                    'updated_at' => $now,
                ]);

            return [
                'success' => true,
                'message' => 'Berhasil mengubah data'
            ];
        } catch (\Throwable $th) {
            error_log("update.profile : " . $th->getMessage());
            return [
                'success' => false,
                'message' => "Terjadi kesalahan saat mengubah data!"
            ];
        }
    }

    public function updateEmergencyContact(): array {
        $this->validate(
            [
                'contactname' => 'required|min:5|max:100',
                'contactstatus' => 'required',
                'contactphone' => 'required|numeric|digits_between:12,15'
            ],
            [
                'contactname.required' => 'Nama harus diisi',
                'contactname.min' => 'Nama minimal 5 karakter',
                'contactname.max' => 'Nama maksimal 100 karakter',
                'contactstatus.required' => 'Hubungan harus diisi',
                'contactphone.required' => 'Nomor telepon harus diisi',
                'contactphone.numeric' => 'Nomor telepon harus berupa angka',
                'contactphone.digits_between' => 'Nomor telepon harus terdiri dari 12-15 angka'
            ]
        );

        $now = Carbon::now();
        try {

            if ($this->contactid <= 0) {
                DB::table('patient_contacts')
                    ->insert([
                        'patient_id' => $this->patientid,
                        'name' => $this->contactname,
                        'status' => $this->contactstatus,
                        'phone' => $this->contactphone,
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                return [
                    'success' => true,
                    'message' => 'Berhasil menambah data'
                ];
            } else {
                DB::table('patient_contacts')
                    ->where('id', '=', $this->contactid)
                    ->update([
                        'name' => $this->contactname,
                        'status' => $this->contactstatus,
                        'phone' => $this->contactphone,
                        'updated_at' => $now
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Berhasil mengubah data'
                    ];
            }

        } catch (\Throwable $th) {
            error_log("update.emergency-contact : " . $th->getMessage());
            return [
                'success' => false,
                'message' => "Terjadi kesalahan saat mengubah data!"
            ];
        }
    }

    public function updateAddress(): array {
        $this->validate(
            [
                'address' => 'required',
            ],
            [
                'address.required' => 'Alamat harus diisi',
            ]
        );

        $now = Carbon::now();
        try {

            if ($this->addressid <= 0) {
                DB::table('patient_addresses')
                    ->insert([
                        'patient_id' => $this->patientid,
                        'type' => 'lain',
                        'detail' => $this->address,
                        'is_primary' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                return [
                    'success' => true,
                    'message' => 'Berhasil menambah data'
                ];
            } else {
                DB::table('patient_addresses')
                    ->where('id', '=', $this->addressid)
                    ->update([
                        'detail' => $this->address,
                        'updated_at' => $now
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Berhasil mengubah data'
                    ];
            }

        } catch (\Throwable $th) {
            error_log("update.emergency-contact : " . $th->getMessage());
            return [
                'success' => false,
                'message' => "Terjadi kesalahan saat mengubah data!"
            ];
        }
    }

    public function updatePasswordAccount(): array {
        $this->validate(
            [
                'password' => 'required|min:6|confirmed',
            ],
            [
                'password.required' => 'Password baru harus diisi',
                'password.min' => 'Minimal password adalah 6 karakter',
                'password.confirmed' => 'Konfirmasi password'
            ]
        );

        $userid = Auth::user()->id;
        $now = Carbon::now();
        try {
            DB::table('users')
                ->where('id', '=', $userid)
                ->update([
                    'password' => Hash::make($this->password),
                    'updated_at' => $now
                ]);

            return [
                'success' => true,
                'message' => 'Berhasil merubah password'
            ];
        } catch (\Throwable $th) {
            error_log("update.emergency-contact : " . $th->getMessage());
            return [
                'success' => false,
                'message' => "Terjadi kesalahan saat mengubah data!"
            ];
        }
    }
}
