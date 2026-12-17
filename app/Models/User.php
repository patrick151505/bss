<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'photo',
        'password',
        'is_active',
        'landing_route',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
    ];

    /**
     * PIN devices are forgotten whenever the password changes (also "Sign out everywhere",
     * which re-saves it) or the account is deactivated: the PIN only re-opens a session on
     * a device that was verified with the current password.
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged('password') || ($user->wasChanged('is_active') && !$user->is_active)) {
                $user->trustedDevices()->delete();
            }
        });
    }

    public function trustedDevices()
    {
        return $this->hasMany(TrustedDevice::class);
    }

    /**
     * Selectable landing pages a user can be redirected to after login.
     * Keys are route names; each entry has the picker label and the permission
     * that guards that route (null = no permission required beyond being logged in).
     */
    public static function landingRoutes(): array
    {
        return [
            'dashboard.activity'    => ['label' => 'Activity Dashboard', 'permission' => 'dashboard.activity'],
            'citizens.index'        => ['label' => 'Citizens',           'permission' => 'citizens.view'],
            'households.index'      => ['label' => 'Households',         'permission' => 'households.view'],
            'citizens.ids.index'    => ['label' => 'Citizen IDs',        'permission' => 'citizen_ids.view'],
            'citizens.demographics' => ['label' => 'Demographics',       'permission' => 'citizens.demographics'],
            'blotters.index'        => ['label' => 'Blotter',            'permission' => 'blotter.view'],
            'health.index'          => ['label' => 'Health Check-ups',   'permission' => 'health.view'],
            'legislation.index'     => ['label' => 'Ordinances & Resolutions', 'permission' => 'legislation.view'],
            'events.index'          => ['label' => 'Events',             'permission' => 'events.view'],
            'inventory.items.index'    => ['label' => 'Inventory — Items',    'permission' => 'inventory_items.view'],
            'inventory.schedule.index' => ['label' => 'Inventory — Schedule', 'permission' => 'inventory_schedule.view'],
            ...(\App\Support\Plan::has('budget')
                ? ['budget.index' => ['label' => 'Budget', 'permission' => 'budget.view']]
                : []),
            'documents.dashboard'   => ['label' => 'Documents',          'permission' => 'documents.view'],
            'birthdays.index'       => ['label' => 'Birthdays',          'permission' => 'birthdays.view'],
            'settings.index'        => ['label' => 'Settings',           'permission' => 'settings.view'],
            'kiosk.home'            => ['label' => 'Kiosk screen',       'permission' => 'kiosk.use'],
        ];
    }

    /**
     * Landing page options as [route name => label], for validation and pickers.
     */
    public static function landingRouteOptions(): array
    {
        return array_map(fn ($o) => $o['label'], static::landingRoutes());
    }

    /**
     * Resolve the route this user should land on after login, or null to use
     * the system default. Returns null when the stored landing page no longer
     * exists or the user's role lacks permission for it.
     */
    public function resolveLandingRoute(): ?string
    {
        $landing = $this->landing_route;

        if (! $landing || ! \Illuminate\Support\Facades\Route::has($landing)) {
            return null;
        }

        $option = static::landingRoutes()[$landing] ?? null;
        if (! $option) {
            return null;
        }

        if ($option['permission'] && ! $this->can($option['permission'])) {
            return null;
        }

        return $landing;
    }

    /**
     * The first page this user may open: their own landing page if allowed,
     * otherwise the first landing option their role has permission for.
     * Used when the Activity Dashboard (the default home) is not allowed.
     */
    public function firstAllowedRoute(): ?string
    {
        if ($landing = $this->resolveLandingRoute()) {
            return $landing;
        }
        foreach (static::landingRoutes() as $route => $opt) {
            if (\Illuminate\Support\Facades\Route::has($route) && (! $opt['permission'] || $this->can($opt['permission']))) {
                return $route;
            }
        }
        return null;
    }

    /** Forgot password: send the barangay-branded email instead of Laravel's default. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordLink($token));
    }

    /** Zones this account is limited to (none = all zones). See App\Support\ZoneAccess. */
    public function zones()
    {
        return $this->belongsToMany(Address::class, 'eb_user_zones', 'user_id', 'address_id')
            ->withoutGlobalScope(\App\Support\ZoneAccess::SCOPE)
            ->ordered();
    }
}
