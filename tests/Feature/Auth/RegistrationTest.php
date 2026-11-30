<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register(): void
    {
        $uniqueNik = (string) random_int(1000000000000000, 9999999999999999);
        $uniqueEmail = 'test_' . uniqid() . '@example.com';

        $component = Volt::test('pages.auth.register')
            ->set('username', 'user_' . uniqid())
            ->set('email', $uniqueEmail)
            ->set('password', 'password')
            ->set('fullname', 'Test User Baru')
            ->set('identity', $uniqueNik)
            ->set('dob', '1995-05-15')
            ->set('alias', 'tuan')
            ->set('religion', 'Islam')
            ->set('educationLevel', 'Sarjana')
            ->set('maritalStatus', 'Belum Menikah')
            ->set('phoneNumber', '081234567890')
            ->set('address', 'Test Address');

        $component->call('register');

        $component->assertRedirect('/login');

        $this->assertGuest();
    }
}
