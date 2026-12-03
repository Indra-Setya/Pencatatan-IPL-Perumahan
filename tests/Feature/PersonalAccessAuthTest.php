<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PersonalAccessAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_visitor_is_redirected_to_login_when_pin_is_configured(): void
    {
        config()->set('ipl.access_pin', 'secret-pin-99');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('payments.index'))->assertRedirect(route('login'));
        $this->get(route('arrears.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_valid_pin_and_logout(): void
    {
        config()->set('ipl.access_pin', 'secret-pin-99');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Buka Buku Kas IPL');

        $this->post(route('login.attempt'), ['pin' => 'wrong-pin'])
            ->assertSessionHasErrors('pin');

        $this->post(route('login.attempt'), ['pin' => 'secret-pin-99'])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_bcrypt_hashed_pin_config(): void
    {
        config()->set('ipl.access_pin', Hash::make('my-strong-pass'));

        $this->post(route('login.attempt'), ['pin' => 'my-strong-pass'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        config()->set('ipl.access_pin', 'secret-pin-99');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), ['pin' => 'salah'])
                ->assertSessionHasErrors('pin');
        }

        $this->post(route('login.attempt'), ['pin' => 'secret-pin-99'])
            ->assertSessionHasErrors('pin');
    }
}
