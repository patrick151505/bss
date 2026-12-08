<?php

use App\Support\NameCase;
use Illuminate\Database\Migrations\Migration;

/**
 * Citizens' names in one style: first letter of each word in capitals ("JUAN DELA CRUZ" and
 * "juan dela cruz" → "Juan Dela Cruz"; roman numerals stay "III"; "JR" → "Jr."). New and edited
 * names are kept this way by the Citizen and CitizenRegistration models. Only names that change
 * are written; "last updated" dates are left alone. Run again any time with
 * `php artisan citizens:format-names` (e.g. after importing citizens straight into the database).
 */
return new class extends Migration
{
    public function up(): void
    {
        NameCase::formatTable('eb_citizen');
        NameCase::formatTable('eb_citizen_registrations');
    }

    public function down(): void
    {
        // The old capitals are not kept; nothing to undo.
    }
};
