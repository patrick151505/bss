<?php

namespace Tests\Feature\Security;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Shared set-up for the PIN login and auto-lock tests. Runs on the local database inside
 * a transaction that is rolled back after every test, so nothing is left behind.
 * Carries the session and device cookies from one request to the next like a browser.
 */
abstract class SecurityTestCase extends TestCase
{
    use DatabaseTransactions;

    protected const PASSWORD = 'Correct-Horse-9';

    protected function setUp(): void
    {
        parent::setUp();
        // The app's own URL has a sub-folder (/Eb-Konrix/public); test requests use the plain root.
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        // Send cookies with JSON requests too, like the browser's fetch() does.
        $this->withCredentials();
        RateLimiter::clear('pin-ip|127.0.0.1');
        RateLimiter::clear('unlock-ip|127.0.0.1');
        $this->setLockMinutes(5);
    }

    protected function makeUser(array $attrs = []): User
    {
        return User::forceCreate(array_merge([
            'name'      => 'Test Staff ' . uniqid(),
            'email'     => 'pin-test-' . uniqid() . '@example.test',
            'password'  => bcrypt(self::PASSWORD),
            'is_active' => true,
        ], $attrs));
    }

    protected function setLockMinutes(int $minutes): void
    {
        Setting::query()->whereKey(1)->update(['auto_lock_minutes' => $minutes]);
        $this->resetSettingCache();
    }

    protected function resetSettingCache(): void
    {
        $prop = new \ReflectionProperty(Setting::class, 'cachedInstance');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }

    /** Keep the cookies a response set (session, device), like a browser would. */
    protected function carry(TestResponse $res): TestResponse
    {
        foreach ($res->headers->getCookies() as $cookie) {
            $name = $cookie->getName();
            if ($cookie->getExpiresTime() !== 0 && $cookie->getExpiresTime() < time()) {
                unset($this->defaultCookies[$name]);
                continue;
            }
            $this->defaultCookies[$name] = $res->getCookie($name)->getValue();
        }
        $this->resetSettingCache();
        return $res;
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->resetSettingCache();
        // The guard keeps the user in memory between test requests; a browser only has its cookies.
        $this->app['auth']->forgetGuards();
        return $this->carry(parent::call($method, $uri, $parameters, $cookies, $files, $server, $content));
    }

    protected function passwordLogin(User $user, bool $keep = true): TestResponse
    {
        return $this->post('/login', array_filter([
            'email'    => $user->email,
            'password' => self::PASSWORD,
            'remember' => $keep ? '1' : null,
        ]));
    }

    /** Password login with "Keep me logged in" and a PIN chosen for this device. */
    protected function loginAndSetPin(User $user, string $pin = '482915'): void
    {
        $this->passwordLogin($user)->assertRedirect(route('login.pin-setup'));
        $this->post(route('login.pin-setup.store'), ['pin' => $pin, 'pin_confirmation' => $pin])->assertSessionHasNoErrors();
    }

    protected function logout(): void
    {
        $this->post(route('logout'));
    }
}
