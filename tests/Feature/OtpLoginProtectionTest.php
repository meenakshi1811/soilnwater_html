<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\OtpGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class OtpLoginProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_email_gets_the_same_answer_as_a_registered_one(): void
    {
        $this->post(route('login.otp.send'), ['login_contact' => 'nobody@example.com'])
            ->assertRedirect(route('login.otp.form'))
            ->assertSessionHasNoErrors();

        $this->get(route('login.otp.form'))->assertOk();

        $this->post(route('login.otp.verify'), ['otp' => '123456'])->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_the_code_is_discarded_after_too_many_wrong_attempts(): void
    {
        $user = User::factory()->create();
        $cacheKey = 'login_otp_'.$user->id;
        Cache::put($cacheKey, [
            'otp' => '123456',
            'expires_at' => now()->addMinutes(5)->toIso8601String(),
        ], now()->addMinutes(5));
        $this->withSession(['otp_login_user_id' => $user->id]);

        for ($attempt = 1; $attempt < OtpGuard::MAX_FAILED_ATTEMPTS; $attempt++) {
            $this->post(route('login.otp.verify'), ['otp' => '000000'])->assertSessionHasErrors('otp');
            $this->assertNotNull(Cache::get($cacheKey));
        }

        $this->post(route('login.otp.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors(['otp' => OtpGuard::TOO_MANY_FAILURES_MESSAGE]);
        $this->assertNull(Cache::get($cacheKey));

        // The right code no longer works either: a new one has to be requested
        $this->post(route('login.otp.verify'), ['otp' => '123456']);
        $this->assertGuest();
    }

    public function test_sending_codes_is_rate_limited_per_address(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login.otp.send'), ['login_contact' => 'nobody@example.com'])
                ->assertSessionHasNoErrors();
        }

        $this->post(route('login.otp.send'), ['login_contact' => 'nobody@example.com'])
            ->assertSessionHasErrors('login_contact');
    }
}
