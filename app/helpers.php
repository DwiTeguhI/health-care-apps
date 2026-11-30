<?php

    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Str;

    if (!function_exists('getAliases')) {
        function getAliases(): array {
            return [
                ['label' => 'Tuan', 'value' => 'tuan', 'disabled' => false],
                ['label' => 'Nyonya', 'value' => 'nyonya', 'disabled' => false],
                ['label' => 'Nona', 'value' => 'nona', 'disabled' => false]
            ];
        }
    }

    if (!function_exists('getGenderFromAlias')) {
        function getGenderFromAlias(string $alias): string {
            switch ($alias) {
                case 'tuan':
                    return 'man';
                case 'nyonya':
                    return 'woman';
                case 'nona':
                    return 'woman';
                default:
                    return 'woman';
            }
        }
    }

    if (!function_exists('getGenderAs')) {
        function getGenderAs(string $gender): string {
            return $gender === 'man' ? 'Laki - Laki' : 'Perempuan';
        }
    }

    if (!function_exists('getEducationLevels')) {
        function getEducationLevels(): array {
            return [
                ['label' => 'SD', 'value' => 'SD', 'disabled' => false],
                ['label' => 'SMP', 'value' => 'SMP', 'disabled' => false],
                ['label' => 'SMA/SMK', 'value' => 'SMA/SMK', 'disabled' => false],
                ['label' => 'Sarjana', 'value' => 'Sarjana', 'disabled' => false],
                ['label' => 'Tidak sekolah', 'value' => 'Tidak sekolah', 'disabled' => false]
            ];
        }
    }

    if (!function_exists('getMaritalStatus')) {
        function getMaritalStatus(): array {
            return [
                ['label' => 'Menikah', 'value' => 'Menikah', 'disabled' => false],
                ['label' => 'Belum Menikah', 'value' => 'Belum Menikah', 'disabled' => false]
            ];
        }
    }

    if (!function_exists('generateMedicalNumber')) {
        function generateMedicalNumber(string $prefix = 'MR'): string {
            $datePart = Carbon::now()->format('Ymd');
            $baseNumber = $prefix . $datePart;
            
            $latestPatient = DB::table('patients')
                ->where('medical_number', 'like', $baseNumber . '%')
                ->orderBy('id', 'desc')
                ->first();

            $sequence = 1;
            if ($latestPatient) {
                $lastSequence = (int) substr($latestPatient->medical_number, -5);
                $sequence = $lastSequence + 1;
            }

            $paddedSequence = str_pad($sequence, 5, '0', STR_PAD_LEFT);
            return $baseNumber . $paddedSequence;
        }
    }

    if (!function_exists('generateAliasName')) {
        function generateAliasName(string $fullname): string {
            $cleanName = trim(preg_replace('/\s+/', ' ', $fullname));

            if (empty($cleanName)) {
                return '';
            }

            $words = explode(' ', $cleanName);

            if (count($words) === 1) {
                return Str::upper(Str::substr($words[0], 0, 2));
            }

            return Str::upper(Str::substr($words[0], 0, 1)) . Str::upper(Str::substr($words[1], 0, 1));
        }
    }

    if (!function_exists('calculateAge')) {
        function calculateAge(?string $birthdate): ?int {
            if (is_null($birthdate) || trim($birthdate) === '') {
                return 0;
            }

            try {
                return Carbon::parse($birthdate)->age;
            } catch (\Throwable $th) {
                return 0;
            }
        }
    }

    if (!function_exists('getIndonesianDayName')) {
        function getIndonesianDayName(int $dayOfWeek): string {
            $days = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ];
            return $days[$dayOfWeek] ?? 'Tidak Diketahui';
        }
    }

    if (!function_exists('getRoleLabel')) {
        function getRoleLabel(?string $role): string {
            $roles = [
                'superadmin' => 'Superadmin',
                'admin' => 'Admin',
                'doctor' => 'Dokter',
                'nurse' => 'Perawat',
                'patient' => 'Pasien',
            ];
            return $roles[strtolower((string) $role)] ?? ucfirst((string) $role);
        }
    }

    if (!function_exists('getPositionLabel')) {
        function getPositionLabel(?string $position): string {
            $positions = [
                'manager' => 'Manajer',
                'supervisor' => 'Supervisor',
                'staff' => 'Staf',
            ];
            return $positions[strtolower((string) $position)] ?? ucfirst((string) $position);
        }
    }

    if (!function_exists('getAppointmentStatusLabel')) {
        function getAppointmentStatusLabel(?string $status): string {
            $statuses = [
                'pending' => 'Menunggu',
                'confirmed' => 'Disetujui',
                'completed' => 'Selesai',
                'canceled' => 'Dibatalkan',
                'cancelled' => 'Dibatalkan',
            ];
            return $statuses[strtolower((string) $status)] ?? ucfirst((string) $status);
        }
    }

    if (!function_exists('getPaymentStatusLabel')) {
        function getPaymentStatusLabel(?string $status): string {
            $statuses = [
                'paid' => 'Lunas',
                'unpaid' => 'Belum Bayar',
                'refunded' => 'Dikembalikan',
            ];
            return $statuses[strtolower((string) $status)] ?? ucfirst((string) $status);
        }
    }

    if (!function_exists('getServiceTypeLabel')) {
        function getServiceTypeLabel(?string $type): string {
            $types = [
                'in_clinic' => 'Klinik',
                'clinic' => 'Klinik',
                'homecare' => 'Homecare',
                'hybrid' => 'Hybrid',
            ];
            return $types[strtolower((string) $type)] ?? ucfirst((string) $type);
        }
    }

    if (!function_exists('getDosageTypeLabel')) {
        function getDosageTypeLabel(?string $type): string {
            $types = [
                'tablet' => 'Tablet',
                'capsule' => 'Kapsul',
                'syrup' => 'Sirup',
                'inhaler' => 'Inhaler',
                'etc' => 'Lain-lain',
            ];
            return $types[strtolower((string) $type)] ?? ucfirst((string) $type);
        }
    }

    if (!function_exists('getClinicSettings')) {
        function getClinicSettings(): object {
            try {
                $settings = \App\Models\LandingSetting::first();
                if ($settings) {
                    return $settings;
                }
            } catch (\Throwable $e) {
                // fallback if DB not ready
            }

            return (object) [
                'hero_title' => 'CareFlow Clinic & Homecare',
                'hero_subtitle' => 'Layanan Kesehatan Modern Langsung ke Rumah Anda',
                'about_us_text' => 'Kami melayani kesehatan Anda baik di dalam klinik maupun kunjungan rumah (homecare) dengan tenaga medis profesional dan terpercaya.',
                'contact_phone' => '021-12345678',
                'contact_email' => 'info@careflow.com',
                'clinic_address' => 'Jl. Kebon Jeruk No. 10, RT 01/RW 03, Jakarta Barat, DKI Jakarta',
                'is_active' => true,
            ];
        }
    }

    if (!function_exists('getClinicName')) {
        function getClinicName(): string {
            return getClinicSettings()->hero_title ?: 'CareFlow Clinic & Homecare';
        }
    }

?>