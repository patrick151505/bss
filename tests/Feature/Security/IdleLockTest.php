<?php

namespace Tests\Feature\Security;

use App\Models\TrustedDevice;

class IdleLockTest extends SecurityTestCase
{
    public function test_idle_session_locks_pages_and_background_requests(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);
        $this->get(route('profile.edit'))->assertOk();

        $this->travel(6)->minutes();

        // A page after the idle time (e.g. a laptop waking up) goes to the lock page.
        $this->get(route('profile.edit'))->assertRedirect(route('lock.show'));
        $this->get(route('lock.show'))->assertOk()->assertSee('Screen locked');
        // Background requests get 423, saves too.
        $this->getJson(route('profile.edit'))->assertStatus(423);
        $this->put(route('profile.update-info'), ['name' => 'Changed'], ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(423);
        $this->put(route('profile.update-info'), ['name' => 'Changed'])->assertRedirect(route('lock.show'));
        $this->assertNotSame('Changed', $user->fresh()->name);
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'screen_locked']);
    }

    public function test_activity_keeps_the_session_open(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);

        for ($i = 0; $i < 4; $i++) {
            $this->travel(3)->minutes();
            $this->postJson(route('lock.ping'))->assertOk()->assertJson(['locked' => false]);
        }
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_background_checks_alone_do_not_keep_it_open(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);

        $this->travel(3)->minutes();
        $this->getJson(route('lock.status'))->assertJson(['locked' => false]);
        $this->travel(3)->minutes();
        $this->getJson(route('lock.status'))->assertJson(['locked' => true]);
    }

    public function test_a_late_ping_locks_instead_of_reviving(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);
        $this->travel(6)->minutes();
        $this->postJson(route('lock.ping'))->assertStatus(423);
        $this->getJson(route('lock.status'))->assertJson(['locked' => true]);
    }

    public function test_unlock_with_password(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);
        $this->get(route('profile.edit'));
        $this->travel(6)->minutes();
        $this->get(route('profile.edit'))->assertRedirect(route('lock.show'));

        $this->postJson(route('lock.unlock'), ['password' => 'wrong'])->assertStatus(422)->assertJson(['ok' => false]);
        $this->postJson(route('lock.unlock'), ['password' => self::PASSWORD])->assertOk()
            ->assertJson(['ok' => true, 'redirect' => route('profile.edit')]);
        $this->get(route('profile.edit'))->assertOk();
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'unlocked']);
    }

    public function test_unlock_with_the_pin_of_this_device(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user, '482915');
        $this->travel(6)->minutes();
        $this->get(route('profile.edit'))->assertRedirect(route('lock.show'));
        $this->get(route('lock.show'))->assertSee('Enter your PIN to continue.');

        $this->postJson(route('lock.unlock'), ['pin' => '000001'])->assertStatus(422);
        $this->postJson(route('lock.unlock'), ['pin' => '482915'])->assertOk()->assertJson(['ok' => true]);
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_too_many_wrong_unlock_tries_log_out_and_forget_the_device(): void
    {
        $user = $this->makeUser();
        $this->loginAndSetPin($user, '482915');
        $this->travel(6)->minutes();
        $this->getJson(route('lock.status'));
        $this->postJson(route('lock.engage'));

        $max = config('security.lock.max_unlock_tries');
        for ($i = 1; $i < $max; $i++) {
            $this->postJson(route('lock.unlock'), ['password' => 'wrong-' . $i])->assertStatus(422);
        }
        $this->postJson(route('lock.unlock'), ['password' => 'wrong-last'])->assertStatus(401)
            ->assertJson(['logout' => true, 'redirect' => route('login')]);

        $this->assertGuest();
        $this->assertSame(0, TrustedDevice::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('eb_login_logs', ['user_id' => $user->id, 'event' => 'lock_logout']);
    }

    public function test_a_screen_without_the_overlay_comes_back_after_unlocking(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);
        $raffle = url('/events/1/raffle');
        $this->postJson(route('lock.engage'), ['return' => $raffle])->assertJson(['locked' => true]);
        $this->postJson(route('lock.unlock'), ['password' => self::PASSWORD])->assertJson(['ok' => true, 'redirect' => $raffle]);

        // Only pages of this system are remembered.
        $this->postJson(route('lock.engage'), ['return' => 'https://evil.example/phish']);
        $this->postJson(route('lock.unlock'), ['password' => self::PASSWORD])->assertJson(['ok' => true, 'redirect' => url('/')]);
    }

    public function test_session_expired_underneath_sends_to_login(): void
    {
        $this->postJson(route('lock.ping'))->assertStatus(401);
        $this->get(route('lock.show'))->assertRedirect(route('login'));
    }

    public function test_zero_minutes_turns_auto_lock_off(): void
    {
        $this->setLockMinutes(0);
        $user = $this->makeUser();
        $this->passwordLogin($user, false);

        $this->travel(3)->hours();
        $this->setLockMinutes(0);
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('id="idle-lock"', false);
    }

    public function test_the_lock_overlay_is_on_pages_when_enabled(): void
    {
        $user = $this->makeUser();
        $this->passwordLogin($user, false);
        $this->get(route('profile.edit'))->assertOk()->assertSee('id="idle-lock"', false);
    }

    public function test_settings_saves_the_minutes(): void
    {
        $admin = $this->makeUser();
        $admin->givePermissionTo(['settings.view', 'settings.edit']);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->passwordLogin($admin, false);

        $setting = \App\Models\Setting::instance();
        $this->post(route('settings.update'), ['barangay_name' => $setting->barangay_name, 'auto_lock_minutes' => 12])
            ->assertSessionHasNoErrors();

        $this->resetSettingCache();
        $this->assertSame(12, (int) \App\Models\Setting::instance()->auto_lock_minutes);

        $this->post(route('settings.update'), ['barangay_name' => $setting->barangay_name, 'auto_lock_minutes' => -1])
            ->assertSessionHasErrors('auto_lock_minutes');
    }
}
