<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_mhs_unsoed_email(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'nim_nip' => 'H1D022001',
            'location' => 'FMIPA',
            'email' => 'test@mhs.unsoed.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@mhs.unsoed.ac.id')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertSame('H1D022001', $user->nim_nip);
        $this->assertSame('FMIPA', $user->location);
    }

    public function test_new_users_can_register_with_unsoed_email(): void
    {
        $response = $this->post('/register', [
            'name' => 'Dosen Test',
            'nim_nip' => '198501012010121002',
            'location' => 'FT',
            'email' => 'dosen@unsoed.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_rejects_non_unsoed_email_domain(): void
    {
        $response = $this->post('/register', [
            'name' => 'External User',
            'nim_nip' => 'H1D022099',
            'email' => 'test@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_nim_nip(): void
    {
        $response = $this->post('/register', [
            'name' => 'No Nim User',
            'email' => 'nonim@mhs.unsoed.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('nim_nip');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_requires_valid_location(): void
    {
        $missing = $this->post('/register', [
            'name' => 'No Location User',
            'nim_nip' => 'H1D022088',
            'email' => 'noloc@mhs.unsoed.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $missing->assertSessionHasErrors('location');

        $invalid = $this->post('/register', [
            'name' => 'Invalid Location User',
            'nim_nip' => 'H1D022089',
            'location' => 'INVALID_CODE',
            'email' => 'invloc@mhs.unsoed.ac.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $invalid->assertSessionHasErrors('location');
        $this->assertDatabaseCount('users', 0);
    }
}
