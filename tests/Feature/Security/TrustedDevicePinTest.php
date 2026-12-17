<?php

namespace Tests\Feature\Security;

use App\Models\LoginLog;
use App\Models\TrustedDevice;
use App\Support\TrustedDevices;

class TrustedDevicePinTest extends SecurityTestCase
{
    public function test_keep_me_logged_in_offers_a_pin_and_it_is_stored_hashed(): void
    {
        $user = $this->makeUser();

        $this->passwordLogin($user)->assertRedirect(route('login.pin-setup'));
        $this->get(route('login.pin-setup'))->assertOk()->assertSee('Choose a PIN for this device');

        $res = $this->post(route('login.pin-setup.store'), ['pin' => '482915', 'pin_confirmation' => '482915']);
        $res->assertSessionHasNoErrors();

        $device = TrustedDevice::where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame('482915', $device->pin_hash);
        $this->assertTrue(password_verify('482915', $device->pin_hash));
        $this->assertSame(64, strlen($device->token_hash));

        // Cookie: long random token (only its hash is stored), httpOnly, SameSite=Lax.
        $cookie = $res->getCookie(TrustedDevices::cookieName());
        $this->assertSame(64, strlen($cookie->getValue()));
        $this->assertNotSame($cookie->getValue(), $device->token_hash);
        $this->assertSame(hash('sha256', $cookie->getValue()), $device->token_hash);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower($cookie->getSameSite()));
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'pin_set']);
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'login', 'note' => 'Keep me logged in']);
    }

    public function test_the_pin_step_can_be_skipped(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user);

        $this->post(route('login.pin-setup.skip'))->assertRedirect();
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->assertAuthenticatedAs($user);
        // The step is closed afterwards.
        $this->get(route('login.pin-setup'))->assertRedirect();
    }

    public function test_without_keep_me_logged_in_there_is_no_pin_step(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false)->assertRedirect();
        $this->assertStringNotContainsString('pin-setup', (string) $this->passwordLogin($user, false)->headers->get('Location'));
        $this->get(route('login.pin-setup'))->assertRedirect();
    }

    public function test_weak_and_mismatched_pins_are_rejected(): void
    {
        foreach (['111111', '123456', '654321', '345678', '121212', '123123'] as $weak) {
            $this->assertTrue(TrustedDevices::isWeakPin($weak), $weak);
        }
        $this->assertFalse(TrustedDevices::isWeakPin('482915'));

        $user = $this->makeUser();
        $this->passwordLogin($user);

        $this->post(route('login.pin-setup.store'), ['pin' => '000000', 'pin_confirmation' => '000000'])->assertSessionHasErrors('pin');
        $this->post(route('login.pin-setup.store'), ['pin' => '123456', 'pin_confirmation' => '123456'])->assertSessionHasErrors('pin');
        $this->post(route('login.pin-setup.store'), ['pin' => '482915', 'pin_confirmation' => '482916'])->assertSessionHasErrors('pin');
        $this->post(route('login.pin-setup.store'), ['pin' => '4829', 'pin_confirmation' => '4829'])->assertSessionHasErrors('pin');
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
    }

    public function test_setting_a_pin_is_rate_limited(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user);
        \Illuminate\Support\Facades\RateLimiter::clear('pin-setup|' . $user->id);

        for ($i = 0; $i < config('security.device.setup_tries'); $i++) {
            $this->post(route('login.pin-setup.store'), ['pin' => '111111', 'pin_confirmation' => '111111']);
        }
        $this->post(route('login.pin-setup.store'), ['pin' => '482915', 'pin_confirmation' => '482915'])
            ->assertSessionHasErrors('pin');
        $this->assertStringStartsWith('Too many tries.', session('errors')->first('pin'));
    }

    public function test_the_login_page_asks_only_for_the_pin_and_the_pin_logs_in(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);
        $this->logout();
        $this->assertGuest();

        $this->get('/login')->assertOk()->assertSee('Welcome back, ' . $user->name)
            ->assertSee('Use password instead')->assertSee('Forget this device');
        $this->get('/login?with=password')->assertOk()->assertSee('Email Address');

        $sessionBefore = $this->defaultCookies[config('session.cookie')] ?? null;
        $this->post(route('login.pin'), ['pin' => '482915'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionBefore, $this->defaultCookies[config('session.cookie')] ?? null, 'session regenerated');
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'pin_login']);
        // The PIN is never written to the log.
        $this->assertSame(0, LoginLog::where('user_id', $user->id)->where('note', 'like', '%482915%')->count());
    }

    public function test_too_many_wrong_pins_forget_the_device(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);
        $this->logout();

        $max = config('security.device.max_pin_tries');
        for ($i = 1; $i < $max; $i++) {
            $this->post(route('login.pin'), ['pin' => '000001'])->assertSessionHasErrors('pin');
        }
        $this->assertSame(1, TrustedDevice::where('user_id', $user->id)->count());

        $this->post(route('login.pin'), ['pin' => '000001'])->assertRedirect(route('login', ['with' => 'password']));
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->assertGuest();
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'device_forgotten']);

        // Even the right PIN no longer works.
        $this->post(route('login.pin'), ['pin' => '482915']);
        $this->assertGuest();
    }

    public function test_pin_tries_are_rate_limited_per_ip(): void
    {
        $this->defaultCookies[TrustedDevices::cookieName()] = str_repeat('ab', 32);
        for ($i = 0; $i < config('security.device.ip_tries'); $i++) {
            $this->post(route('login.pin'), ['pin' => '482915']);
        }
        $this->post(route('login.pin'), ['pin' => '482915'])->assertSessionHasErrors('pin');
    }

    public function test_expired_forged_and_deactivated_devices_are_refused(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);
        $this->logout();

        // Expired
        TrustedDevice::where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);
        $this->post(route('login.pin'), ['pin' => '482915'])->assertRedirect(route('login', ['with' => 'password']));
        $this->assertGuest();

        // Forged token
        $this->defaultCookies[TrustedDevices::cookieName()] = str_repeat('ab', 32);
        $this->post(route('login.pin'), ['pin' => '482915']);
        $this->assertGuest();

        // Deactivated user: devices are forgotten as soon as the account is deactivated.
        $other = $this->makeUser();
        $this->loginAndSetPin($other);
        $this->logout();
        $other->update(['is_active' => false]);
        $this->assertSame(0, TrustedDevice::where('user_id', $other->id)->count());
        $this->post(route('login.pin'), ['pin' => '482915']);
        $this->assertGuest();
    }

    public function test_a_device_only_logs_in_its_own_user(): void
    {
        $alice = $this->makeUser();
        $bob   = $this->makeUser();
        $this->loginAndSetPin($alice, '482915');
        $this->logout();
        $aliceCookie = $this->defaultCookies[TrustedDevices::cookieName()];

        $this->loginAndSetPin($bob, '736104');
        $this->logout();

        // Alice's old cookie was replaced on this browser; her device row is gone.
        $this->defaultCookies[TrustedDevices::cookieName()] = $aliceCookie;
        $this->post(route('login.pin'), ['pin' => '482915']);
        $this->assertGuest();

        // Bob's device with Alice's PIN does not work, and never logs Alice in.
        unset($this->defaultCookies[TrustedDevices::cookieName()]);
        $this->loginAndSetPin($bob, '736104');
        $this->logout();
        $this->post(route('login.pin'), ['pin' => '482915'])->assertSessionHasErrors('pin');
        $this->assertGuest();
        $this->post(route('login.pin'), ['pin' => '736104']);
        $this->assertAuthenticatedAs($bob);
    }

    public function test_changing_the_password_forgets_the_devices(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);

        $this->put(route('profile.update-password'), [
            'current_password'      => self::PASSWORD,
            'password'              => 'New-Password-77x',
            'password_confirmation' => 'New-Password-77x',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->logout();
        $this->post(route('login.pin'), ['pin' => '482915']);
        $this->assertGuest();
    }

    public function test_sign_out_everywhere_needs_the_password_and_forgets_all_devices(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);

        $this->post(route('profile.sign-out-everywhere'), ['signout_password' => 'wrong'])->assertSessionHasErrors('signout_password');
        $this->assertSame(1, TrustedDevice::where('user_id', $user->id)->count());

        $this->post(route('profile.sign-out-everywhere'), ['signout_password' => self::PASSWORD])->assertSessionHasNoErrors();
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'signout_all']);
    }

    public function test_a_user_can_remove_only_their_own_device(): void
    {
        $alice = $this->makeUser();
        $this->loginAndSetPin($alice);
        $device = TrustedDevice::where('user_id', $alice->id)->firstOrFail();
        $this->logout();
        unset($this->defaultCookies[TrustedDevices::cookieName()]);

        $bob = $this->makeUser();
        $this->passwordLogin($bob, false);
        $this->delete(route('profile.devices.destroy', $device))->assertNotFound();
        $this->assertModelExists($device);

        $this->logout();
        $this->passwordLogin($alice, false);
        $this->delete(route('profile.devices.destroy', $device))->assertRedirect();
        $this->assertModelMissing($device);
    }

    public function test_forget_this_device_on_the_login_page(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);
        $this->logout();

        $this->post(route('login.device.forget'))->assertRedirect(route('login', ['with' => 'password']));
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->get('/login')->assertSee('Email Address');
    }

    public function test_expired_devices_are_cleaned_up(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user);
        TrustedDevice::where('user_id', $user->id)->update(['expires_at' => now()->subDay()]);

        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($e) => $e->description === 'trusted-devices:prune');
        $this->assertNotNull($event);
        $event->run($this->app);

        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
    }

    public function test_the_old_remember_me_cookie_is_not_set(): void
    {
        $user = $this->makeUser();
        $res = $this->passwordLogin($user);
        foreach ($res->headers->getCookies() as $c) {
            $this->assertStringNotContainsString('remember_web', $c->getName());
        }
    }
}
