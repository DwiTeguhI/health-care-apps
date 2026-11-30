<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_gender_and_alias_helpers(): void
    {
        $aliases = getAliases();
        $this->assertCount(3, $aliases);
        $this->assertSame('man', getGenderFromAlias('tuan'));
        $this->assertSame('woman', getGenderFromAlias('nyonya'));
        $this->assertSame('woman', getGenderFromAlias('nona'));
        $this->assertSame('Laki - Laki', getGenderAs('man'));
        $this->assertSame('Perempuan', getGenderAs('woman'));
    }

    public function test_alias_name_and_age_calculation(): void
    {
        $this->assertSame('AS', generateAliasName('Ahmad Subagjo'));
        $this->assertSame('AH', generateAliasName('Ahmad'));
        $this->assertSame('', generateAliasName('   '));

        $this->assertSame(0, calculateAge(null));
        $this->assertSame(0, calculateAge(''));
        $this->assertGreaterThan(20, calculateAge('1990-01-01'));
    }

    public function test_indonesian_localization_helpers(): void
    {
        $this->assertSame('Senin', getIndonesianDayName(1));
        $this->assertSame('Minggu', getIndonesianDayName(7));

        $this->assertSame('Dokter', getRoleLabel('doctor'));
        $this->assertSame('Perawat', getRoleLabel('nurse'));
        $this->assertSame('Pasien', getRoleLabel('patient'));
        $this->assertSame('Admin', getRoleLabel('admin'));
        $this->assertSame('Superadmin', getRoleLabel('superadmin'));

        $this->assertSame('Manajer', getPositionLabel('manager'));
        $this->assertSame('Supervisor', getPositionLabel('supervisor'));
        $this->assertSame('Staf', getPositionLabel('staff'));

        $this->assertSame('Menunggu', getAppointmentStatusLabel('pending'));
        $this->assertSame('Disetujui', getAppointmentStatusLabel('confirmed'));
        $this->assertSame('Selesai', getAppointmentStatusLabel('completed'));
        $this->assertSame('Dibatalkan', getAppointmentStatusLabel('canceled'));

        $this->assertSame('Lunas', getPaymentStatusLabel('paid'));
        $this->assertSame('Belum Bayar', getPaymentStatusLabel('unpaid'));

        $this->assertSame('Klinik', getServiceTypeLabel('in_clinic'));
        $this->assertSame('Homecare', getServiceTypeLabel('homecare'));
        $this->assertSame('Hybrid', getServiceTypeLabel('hybrid'));

        $this->assertSame('Sirup', getDosageTypeLabel('syrup'));
        $this->assertSame('Kapsul', getDosageTypeLabel('capsule'));
    }
}

