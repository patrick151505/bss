<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('citizens:format-names', function () {
    // "JUAN DELA CRUZ" / "juan dela cruz" → "Juan Dela Cruz" for every stored citizen and online registration.
    $c = \App\Support\NameCase::formatTable('eb_citizen');
    $r = \App\Support\NameCase::formatTable('eb_citizen_registrations');
    $this->info("Names tidied: {$c} citizens, {$r} online registrations.");
})->purpose('Put citizen names in one style: first letter of each word in capitals');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
