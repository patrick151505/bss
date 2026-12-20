<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AttendanceLog;
use App\Models\Attendance;
use App\Models\Citizen;
use App\Models\CitizenId;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Attendance: who can time in (tags, flags, age) and until when, Time In / Time Out at the kiosk,
 * double scans, the 16-hour "No time out", staff fixes and voids, the
 * report. Runs on the local database inside a transaction that is rolled back.
 */
class AttendanceTest extends TestCase
{
    use DatabaseTransactions;

    private Citizen $citizen;
    private User $kiosk;
    private User $admin;
    private Tag $tag;
    private Attendance $att;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        $this->setKiosk(true);
        $this->travelTo(now()->setTime(8, 0));

        $this->citizen = Citizen::whereNotNull('qrcode')->where('qrcode', '!=', '')->first()
            ?? $this->markTestSkipped('Needs an active citizen with a Barangay ID QR code.');
        $this->citizen->forceFill(['bday' => now()->subYears(30)->toDateString(), 'is_pwd' => 0, 'is_soloparents' => 0, 'voters' => 1])->saveQuietly();
        $this->citizen->refresh();
        AttendanceLog::withoutGlobalScopes()->where('citizen_id', $this->citizen->id)->delete();
        CitizenId::withoutGlobalScopes()->where('citizen_id', $this->citizen->id)->update(['valid_until' => now()->addYear()]);

        // Only the attendances made by these tests count.
        Attendance::query()->update(['is_active' => false]);
        $this->tag = Tag::create(['name' => 'Test Tanod '.uniqid(), 'color' => '#6366f1']);
        $this->citizen->allTags()->attach($this->tag->id, ['expires_at' => null, 'created_at' => now()]);
        $this->att = Attendance::create(['name' => 'Tanod duty', 'tag_ids' => [$this->tag->id], 'tag_match' => 'any', 'is_active' => true]);

        $this->kiosk = $this->makeUser('Kiosk', ['name' => 'Hall Kiosk']);
        $this->admin = $this->makeUser('Super Admin', ['name' => 'Test Admin '.uniqid()]);
    }

    /** Sign in as another account with a fresh session (the session check would sign a switched user out). */
    private function asUser(User $u): static
    {
        if (auth()->id() !== $u->id) {
            $this->flushSession();
            app('auth')->forgetGuards();
        }

        return $this->actingAs($u);
    }

    private function makeUser(string $role, array $attrs = []): User
    {
        $u = User::forceCreate($attrs + [
            'name'      => 'Test User '.uniqid(),
            'email'     => 'att-test-'.uniqid().'@example.test',
            'password'  => bcrypt('Secret-pass-123'),
            'is_active' => true,
        ]);
        $u->assignRole($role);

        return $u;
    }

    /** Settings → Kiosks → Show "Time In / Time Out" (off by default). */
    private function setKiosk(bool $on): void
    {
        Setting::query()->whereKey(1)->update(['auto_lock_minutes' => 0, 'kiosk_attendance' => $on]);
        $prop = new \ReflectionProperty(Setting::class, 'cachedInstance');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }

    private function scan(array $extra = [])
    {
        return $this->asUser($this->kiosk)->postJson(route('kiosk.attendance'), ['code' => $this->citizen->qrcode] + $extra);
    }

    private function logs()
    {
        return AttendanceLog::withoutGlobalScopes()->where('citizen_id', $this->citizen->id)->orderBy('id')->get();
    }

    // ── Who can time in ──────────────────────────────────────────────────────────────

    public function test_conditions_tags_flags_and_age(): void
    {
        $c = $this->citizen;
        $other = Tag::create(['name' => 'Other '.uniqid(), 'color' => '#000']);
        $r = fn (array $a) => new Attendance($a + ['tag_match' => 'any']);

        $this->assertTrue($r(['tag_ids' => [$this->tag->id, $other->id]])->matches($c));
        $this->assertFalse($r(['tag_ids' => [$this->tag->id, $other->id], 'tag_match' => 'all'])->matches($c));
        $this->assertTrue($r(['flags' => ['voter']])->matches($c));
        $this->assertFalse($r(['flags' => ['voter', 'pwd']])->matches($c));
        $this->assertFalse($r(['flags' => ['senior']])->matches($c));
        $this->assertTrue($r(['age_min' => 18, 'age_max' => 30])->matches($c));
        $this->assertFalse($r(['age_min' => 31])->matches($c));
        $this->assertFalse($r([])->matches($c), 'No conditions includes no one.');

        // The "included" count agrees with the kiosk check.
        foreach ([['tag_ids' => [$this->tag->id]], ['tag_ids' => [$this->tag->id, $other->id], 'tag_match' => 'all'], ['flags' => ['voter'], 'age_max' => 30], ['age_min' => 31]] as $a) {
            $x = $r($a);
            $this->assertSame($x->matches($c), $x->citizenQuery()->whereKey($c->id)->exists(), json_encode($a));
        }

        // A tag past its end date no longer counts.
        $c->allTags()->updateExistingPivot($this->tag->id, ['expires_at' => now()->subDay()->toDateString()]);
        $this->assertFalse($r(['tag_ids' => [$this->tag->id]])->matches($c->fresh()));
        $this->assertFalse($r(['tag_ids' => [$this->tag->id]])->citizenQuery()->whereKey($c->id)->exists());
    }

    // ── Kiosk ──────────────────────────────────────────────────────────────

    public function test_time_in_then_time_out_with_hours(): void
    {
        $this->scan()->assertOk()->assertJsonPath('action', 'in')->assertJsonPath('attendance', 'Tanod duty')->assertJsonPath('time_in', '8:00 AM');

        $this->travel(1)->minutes();
        $this->scan()->assertOk()->assertJsonPath('repeat', true)->assertJsonPath('message', 'Already timed in at 8:00 AM.');
        $this->assertCount(1, $this->logs());

        $this->travelTo(now()->setTime(17, 30));
        $this->scan()->assertOk()->assertJsonPath('action', 'out')->assertJsonPath('hours', '9h 30m')->assertJsonPath('today_total', '9h 30m');
        $log = $this->logs()->first();
        $this->assertSame(AttendanceLog::CLOSED, $log->status);
        $this->assertSame(570, $log->minutes);
        $this->assertSame($this->kiosk->id, (int) $log->in_kiosk_id);
        $this->assertSame($this->kiosk->id, (int) $log->out_kiosk_id);

        $this->travel(1)->minutes();
        $this->scan()->assertOk()->assertJsonPath('repeat', true)->assertJsonPath('message', 'Already timed out at 5:30 PM.');

        $this->travel(5)->minutes();
        $this->scan()->assertOk()->assertJsonPath('action', 'in');
        $this->assertCount(2, $this->logs());
        $acts = ActivityLog::where('subject_type', 'citizen')->where('subject_id', $this->citizen->id)->pluck('description');
        $this->assertSame(2, $acts->filter(fn ($d) => str_contains($d, 'timed in for "Tanod duty" at the kiosk (Hall Kiosk)'))->count());
        $this->assertSame(1, $acts->filter(fn ($d) => str_contains($d, 'timed out of "Tanod duty"') && str_contains($d, '9h 30m'))->count());
    }

    public function test_a_session_over_midnight_counts_its_hours(): void
    {
        $this->travelTo(now()->setTime(22, 0));
        $this->scan()->assertJsonPath('action', 'in');
        $this->travelTo(now()->addDay()->setTime(2, 15));
        $this->scan()->assertJsonPath('action', 'out')->assertJsonPath('hours', '4h 15m');
        $this->assertSame(255, $this->logs()->first()->minutes);
    }

    public function test_no_time_out_after_16_hours(): void
    {
        $this->scan()->assertJsonPath('action', 'in');
        $this->travel(17)->hours();
        // The next scan is a new Time In; the old session is closed with 0 hours.
        $this->scan()->assertJsonPath('action', 'in');
        [$old, $new] = $this->logs()->all();
        $this->assertSame(AttendanceLog::NO_OUT, $old->status);
        $this->assertSame(0, $old->minutes);
        $this->assertSame(AttendanceLog::OPEN, $new->status);

        // The hourly job closes it too, without a scan.
        $this->travel(17)->hours();
        $this->assertSame(1, AttendanceLog::closeStale());
    }

    public function test_people_not_included_or_with_an_expired_id_are_refused(): void
    {
        $this->citizen->allTags()->detach($this->tag->id);
        $this->scan()->assertStatus(422)->assertJsonPath('message', 'You are not included in any attendance. Please ask the staff.');

        $this->citizen->allTags()->attach($this->tag->id, ['expires_at' => null, 'created_at' => now()]);
        CitizenId::withoutGlobalScopes()->create(['citizen_id' => $this->citizen->id, 'valid_until' => now()->subDay()]);
        $this->scan()->assertStatus(422)->assertJsonPath('message', 'Your Barangay ID has expired. Please go to the counter to renew it.');
        $this->assertCount(0, $this->logs());

        $this->asUser($this->kiosk)->postJson(route('kiosk.attendance'), ['code' => 'NOPE-'.uniqid()])->assertNotFound();
    }

    public function test_being_in_two_attendances_asks_which_one(): void
    {
        $second = Attendance::create(['name' => 'Voters desk', 'flags' => ['voter'], 'tag_match' => 'any', 'is_active' => true]);
        $this->scan()->assertOk()->assertJsonCount(2, 'choose');
        $this->assertCount(0, $this->logs());

        $this->scan(['attendance_id' => $second->id])->assertJsonPath('action', 'in')->assertJsonPath('attendance', 'Voters desk');
        // Time Out goes to the open session, no question asked.
        $this->travel(2)->hours();
        $this->scan()->assertJsonPath('action', 'out')->assertJsonPath('attendance', 'Voters desk');

        // An attendance the person isn't in can't be forced.
        $this->travel(5)->minutes();
        $nope = Attendance::create(['name' => 'PWD only', 'flags' => ['pwd'], 'tag_match' => 'any', 'is_active' => true]);
        $this->scan(['attendance_id' => $nope->id])->assertStatus(422);
    }

    public function test_time_in_only_between_the_start_and_end_dates(): void
    {
        $this->att->update(['starts_on' => today()->addDays(3)]);
        $this->scan()->assertStatus(422)->assertJsonPath('message', '"Tanod duty" starts on '.today()->addDays(3)->format('M d, Y').'. Please come back then.');

        $this->att->update(['starts_on' => today()->subDays(10), 'ends_on' => today()->subDay()]);
        $this->scan()->assertStatus(422)->assertJsonPath('message', '"Tanod duty" ended on '.today()->subDay()->format('M d, Y').'. Please ask the staff.');
        $this->assertCount(0, $this->logs());

        // Last day: still open, and someone timed in can Time Out after it ends.
        $this->att->update(['ends_on' => today()]);
        $this->travelTo(now()->setTime(20, 0));
        $this->scan()->assertJsonPath('action', 'in');
        $this->travelTo(now()->addDay()->setTime(1, 0));
        $this->assertSame('ended', $this->att->fresh()->state());
        $this->scan()->assertJsonPath('action', 'out');
    }

    public function test_whole_attendance_period_runs_from_start_to_end(): void
    {
        $this->att->update(['starts_on' => today()->subDays(5), 'ends_on' => today()->addDays(5)]);
        $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'period' => 'whole']))
            ->assertOk()->assertSee(today()->subDays(5)->format('M d, Y').' – '.today()->format('M d, Y'));
    }

    public function test_hidden_on_the_kiosk_until_switched_on(): void
    {
        $this->setKiosk(false);
        $this->scan()->assertForbidden()->assertJsonPath('message', 'Time In / Time Out is not available at this kiosk. Please ask the staff.');
        $this->assertCount(0, $this->logs());
        $this->asUser($this->kiosk)->get(route('kiosk.home'))->assertOk()->assertDontSee('data-choice="attendance"', false);
        $this->asUser($this->admin)->get(route('attendance.index'))->assertSee('Time In / Time Out is hidden on the kiosk.');

        // Turning it on in Settings → Kiosks doesn't touch the Register switch.
        $register = (bool) Setting::instance()->kiosk_register;
        $this->asUser($this->admin)->post(route('settings.kiosks.options'), ['kiosk_attendance' => 1])->assertSessionHas('success');
        $this->assertTrue((bool) Setting::query()->find(1)->kiosk_attendance);
        $this->assertSame($register, (bool) Setting::query()->find(1)->kiosk_register);

        $this->setKiosk(true);
        $this->asUser($this->kiosk)->get(route('kiosk.home'))->assertOk()->assertSee('data-choice="attendance"', false)->assertSee('Tanod duty');
        $this->scan()->assertOk()->assertJsonPath('action', 'in');
    }

    public function test_only_kiosk_accounts_reach_the_scan(): void
    {
        $viewer = $this->makeUser('Viewer');
        $this->asUser($viewer)->postJson(route('kiosk.attendance'), ['code' => $this->citizen->qrcode])->assertForbidden();
    }

    // ── Staff fixes ────────────────────────────────────────────────────────

    public function test_fixing_times_needs_the_permission_and_a_reason_and_is_logged(): void
    {
        $this->scan();
        $log = $this->logs()->first();
        $this->travelTo(now()->setTime(18, 0));

        $staff = $this->makeUser('Staff');
        $this->asUser($staff)->patch(route('attendance.logs.update', $log), ['time_in' => today()->format('Y-m-d').'T07:30', 'reason' => 'x'])->assertForbidden();

        $url = route('attendance.logs.update', $log);
        $this->asUser($this->admin)->patch($url, ['time_in' => today()->format('Y-m-d').'T07:30', 'time_out' => today()->format('Y-m-d').'T17:00'])
            ->assertSessionHasErrors('reason');
        $this->asUser($this->admin)->patch($url, ['time_in' => today()->format('Y-m-d').'T07:30', 'time_out' => today()->format('Y-m-d').'T07:00', 'reason' => 'r'])
            ->assertSessionHasErrors('time_out');

        $this->asUser($this->admin)->patch($url, ['time_in' => today()->format('Y-m-d').'T07:30', 'time_out' => today()->format('Y-m-d').'T17:00', 'reason' => 'Forgot to scan out'])
            ->assertSessionHasNoErrors();
        $log->refresh();
        $this->assertSame(AttendanceLog::CLOSED, $log->status);
        $this->assertSame(570, $log->minutes);
        $this->assertSame('08:00', $log->original_time_in->format('H:i'));
        $this->assertNull($log->original_time_out);
        $this->assertSame('Forgot to scan out', $log->edit_reason);
        $this->assertTrue(ActivityLog::where('subject_id', $this->citizen->id)->where('description', 'like', 'Edited the time log%Reason: Forgot to scan out')->exists());

        // A second fix keeps the first recorded times.
        $this->asUser($this->admin)->patch($url, ['time_in' => today()->format('Y-m-d').'T07:45', 'time_out' => today()->format('Y-m-d').'T17:00', 'reason' => 'Again']);
        $this->assertSame('08:00', $log->fresh()->original_time_in->format('H:i'));
    }

    public function test_void_keeps_the_log_but_it_no_longer_counts(): void
    {
        $this->scan();
        $this->travel(3)->hours();
        $this->scan();
        $log = $this->logs()->first();

        $this->asUser($this->admin)->post(route('attendance.logs.void', $log), [])->assertSessionHasErrors('reason');
        $this->asUser($this->admin)->post(route('attendance.logs.void', $log), ['reason' => 'Wrong ID scanned'])->assertSessionHasNoErrors();
        $this->assertSame(AttendanceLog::VOID, $log->fresh()->status);

        $csv = $this->asUser($this->admin)->get(route('attendance.csv', ['attendance' => $this->att, 'period' => 'today']))->streamedContent();
        $this->assertStringNotContainsString('Tanod duty', explode("Time logs", $csv)[1]);

        // A voided log can't be changed again.
        $this->asUser($this->admin)->post(route('attendance.logs.void', $log), ['reason' => 'again'])->assertStatus(422);
    }

    public function test_staff_cannot_change_their_own_attendance(): void
    {
        $this->scan();
        $log = $this->logs()->first();
        $this->travel(1)->hours();

        // A non-Super Admin role with the fix permission can't change their own time log.
        \Spatie\Permission\Models\Role::findOrCreate('Timekeeper', 'web')->givePermissionTo(['attendance.view', 'attendance.edit']);
        $self = $this->makeUser('Timekeeper', ['name' => "{$this->citizen->fname} {$this->citizen->lname}"]);
        $this->asUser($self)->post(route('attendance.logs.void', $log), ['reason' => 'mine'])->assertForbidden();
        $this->asUser($self)->patch(route('attendance.logs.update', $log), ['time_in' => today()->format('Y-m-d').'T06:00', 'reason' => 'mine'])->assertForbidden();
        $this->asUser($self)->get(route('attendance.show', ['attendance' => $this->att, 'period' => 'today']))->assertOk()->assertSee('Your own record');
        $this->assertSame(AttendanceLog::OPEN, $log->fresh()->status);
    }

    public function test_super_admin_can_change_their_own_attendance_and_it_is_logged(): void
    {
        $this->scan();
        $log = $this->logs()->first();
        $this->travel(1)->hours();

        $self = $this->makeUser('Super Admin', ['name' => "{$this->citizen->fname} {$this->citizen->lname}"]);
        $this->asUser($self)->get(route('attendance.show', ['attendance' => $this->att, 'period' => 'today']))
            ->assertOk()->assertDontSee('Your own record')->assertSee('Fix the times');
        $this->asUser($self)->patch(route('attendance.logs.update', $log), ['time_in' => now()->subHours(3)->format('Y-m-d\TH:i'), 'reason' => 'Forgot to scan'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertTrue($log->fresh()->isEdited());

        $entry = \App\Models\ActivityLog::where('subject_type', 'citizen')->where('subject_id', $this->citizen->id)->latest('id')->first();
        $this->assertStringStartsWith('Edited their own time log', $entry->description);
        $this->assertStringContainsString('Reason: Forgot to scan', $entry->description);
    }

    public function test_edited_log_shows_its_history(): void
    {
        $this->scan();
        $log = $this->logs()->first();
        $this->travel(2)->hours();
        $day = $log->time_in->format('Y-m-d');

        $this->asUser($this->admin)->patch(route('attendance.logs.update', $log), ['time_in' => $day.'T06:00', 'reason' => 'First fix reason'])->assertSessionHasNoErrors();
        $this->asUser($this->admin)->patch(route('attendance.logs.update', $log), ['time_in' => $day.'T06:30', 'reason' => 'Second fix reason'])->assertSessionHasNoErrors();

        $page = $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'period' => 'whole']))->assertOk();
        $page->assertSee('Time log history')->assertSee('attHistory(', false)
            ->assertSee('First fix reason')->assertSee('Second fix reason');
        // Both fixes are listed in order, with the times before and after.
        $html = $page->getContent();
        $this->assertLessThan(strpos($html, 'Second fix reason'), strpos($html, 'First fix reason'));
        $this->assertStringContainsString('6:00 AM', $html);
        $this->assertStringContainsString('6:30 AM', $html);
    }

    // ── Duty hours: late, undertime, absent ─────────────────────────────────────────────────

    private function schedule(array $extra = []): void
    {
        $this->att->update($extra + ['duty_start' => '08:00:00', 'duty_end' => '17:00:00', 'grace_minutes' => 15, 'duty_days' => [1, 2, 3, 4, 5]]);
    }

    public function test_late_and_undertime_follow_the_duty_hours(): void
    {
        $this->schedule();
        $mon = \Carbon\Carbon::parse('next monday');

        // 8:15 with 15 minutes grace: on time.
        $this->travelTo($mon->copy()->setTime(8, 15));
        $this->scan()->assertOk()->assertJsonPath('action', 'in')->assertJsonMissingPath('late');
        // Lunch out at 12:00: the kiosk says it's before the duty end.
        $this->travelTo($mon->copy()->setTime(12, 0));
        $this->scan()->assertOk()->assertJsonPath('action', 'out')->assertJsonPath('undertime', '5h 00m')->assertJsonPath('duty_end', '5:00 PM');
        // Back at 1:00 PM: a second Time In of the day is never late.
        $this->travelTo($mon->copy()->setTime(13, 0));
        $this->scan()->assertOk()->assertJsonMissingPath('late');
        // Out at 4:30 PM: 30 minutes undertime.
        $this->travelTo($mon->copy()->setTime(16, 30));
        $this->scan()->assertOk()->assertJsonPath('undertime', '30m');

        // Tuesday 8:16: late 16 minutes, counted from 8:00.
        $this->travelTo($mon->copy()->addDay()->setTime(8, 16));
        $this->scan()->assertOk()->assertJsonPath('late', '16m')->assertJsonPath('duty_start', '8:00 AM');

        $week = ['attendance' => $this->att, 'period' => 'this_week'];
        $this->asUser($this->admin)->get(route('attendance.show', $week + ['status' => 'late']))
            ->assertOk()->assertSee('Late 16m')->assertSee('8:16 AM')->assertDontSee('8:15 AM');
        $this->asUser($this->admin)->get(route('attendance.show', $week + ['status' => 'undertime']))
            ->assertOk()->assertSee('Undertime 30m')->assertSee('4:30 PM')->assertDontSee('12:00 PM');
        // Only the day's last Time Out counts: Monday has one undertime, not two.
        $this->asUser($this->admin)->get(route('attendance.show', $week + ['tab' => 'summary']))
            ->assertOk()->assertSee('Duty 8:00 AM – 5:00 PM · Mon–Fri · 15 min grace')->assertSee('16m')->assertSee('30m');

        $csv = $this->asUser($this->admin)->get(route('attendance.csv', $week))->assertOk()->streamedContent();
        $this->assertStringContainsString('Days late', $csv);
        $this->assertMatchesRegularExpression('/,1,16,1,30,/', $csv);
        $this->asUser($this->admin)->get(route('attendance.print', $week + ['details' => 1]))->assertOk()->assertSee('Late 16m')->assertSee('Undertime 30m');
    }

    public function test_days_off_are_never_late(): void
    {
        $this->schedule();
        $this->travelTo(\Carbon\Carbon::parse('next saturday')->setTime(10, 0));
        $this->scan()->assertOk()->assertJsonPath('action', 'in')->assertJsonMissingPath('late');
    }

    public function test_absent_days_count_duty_days_without_time_in(): void
    {
        $mon = \Carbon\Carbon::parse('next monday');
        $this->schedule(['starts_on' => $mon->toDateString()]);
        // A second person in the attendance who never times in.
        $other = Citizen::where('id', '!=', $this->citizen->id)->whereNotNull('bday')->first();
        $other->allTags()->attach($this->tag->id, ['expires_at' => null, 'created_at' => now()]);

        foreach ([0, 2] as $add) { // Monday and Wednesday
            $this->travelTo($mon->copy()->addDays($add)->setTime(8, 0));
            $this->scan();
            $this->travelTo($mon->copy()->addDays($add)->setTime(17, 0));
            $this->scan();
        }

        // Thursday before the duty end: Thursday doesn't count yet (Mon–Wed = 3 duty days).
        $this->travelTo($mon->copy()->addDays(3)->setTime(9, 0));
        $page = $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'tab' => 'summary', 'period' => 'this_week', 'sort' => 'absent']))->assertOk();
        $html = $page->getContent();
        $page->assertSee("{$other->lname}, {$other->fname}")->assertSee('3 days')->assertSee('1 day');
        // Most absent first.
        $this->assertLessThan(strpos($html, "{$this->citizen->lname}, {$this->citizen->fname}"), strpos($html, "{$other->lname}, {$other->fname}"));

        // After 5:00 PM Thursday counts too.
        $this->travelTo($mon->copy()->addDays(3)->setTime(17, 30));
        $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'tab' => 'summary', 'period' => 'this_week']))
            ->assertOk()->assertSee('4 days')->assertSee('2 days');
    }

    public function test_duty_hours_are_checked_on_save(): void
    {
        $base = ['name' => 'Office', 'tag_ids' => [$this->tag->id], 'is_active' => 1, 'has_schedule' => 1];
        $this->asUser($this->admin)->post(route('attendance.store'), $base + ['duty_start' => '08:00', 'duty_end' => '07:00', 'duty_days' => [1]])->assertSessionHasErrors('duty_end');
        $this->asUser($this->admin)->post(route('attendance.store'), $base + ['duty_start' => '08:00'])->assertSessionHasErrors('duty_days');
        $this->asUser($this->admin)->post(route('attendance.store'), $base + ['duty_days' => [1]])->assertSessionHasErrors('duty_start');

        $this->asUser($this->admin)->post(route('attendance.store'), $base + ['duty_start' => '07:30', 'duty_end' => '16:30', 'grace_minutes' => 10, 'duty_days' => [1, 3, 5]])->assertSessionHasNoErrors();
        $a = Attendance::where('name', 'Office')->latest('id')->first();
        $this->assertSame('7:30 AM – 4:30 PM · Mon, Wed, Fri · 10 min grace', $a->scheduleText());

        // Turning duty hours off clears them.
        $this->asUser($this->admin)->put(route('attendance.update', $a), ['name' => 'Office', 'tag_ids' => [$this->tag->id], 'is_active' => 1, 'has_schedule' => 0, 'duty_start' => '07:30', 'duty_days' => [1]])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->hasSchedule());
    }

    // ── Export and managing attendances ───────────────────────────────────────────────────

    public function test_report_totals_per_person(): void
    {
        $this->scan();
        $this->travelTo(now()->setTime(12, 0));
        $this->scan();                       // 4h
        $this->travelTo(now()->setTime(13, 0));
        $this->scan();
        $this->travelTo(now()->setTime(17, 30));
        $this->scan();                       // 4h 30m

        $csv = $this->asUser($this->admin)->get(route('attendance.csv', ['attendance' => $this->att, 'period' => 'today']))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString("{$this->citizen->lname}, {$this->citizen->fname}", $csv);
        $this->assertMatchesRegularExpression('/\n"?[^\n]*",1,2,"?8h 30m"?,8\.5,0/', $csv);

        $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'tab' => 'summary', 'period' => 'today']))->assertOk()->assertSee('8h 30m');
        $this->asUser($this->admin)->get(route('attendance.index'))->assertOk()->assertSee('Tanod duty');
        $this->asUser($this->admin)->get(route('attendance.show', ['attendance' => $this->att, 'period' => 'today']))->assertOk()->assertSee('1:00 PM')->assertSee('5:30 PM');
        $this->asUser($this->admin)->get(route('attendance.print', ['attendance' => $this->att, 'period' => 'today', 'details' => 1]))->assertOk()->assertSee('8h 30m');
    }

    public function test_citizen_history_lists_attendance(): void
    {
        $this->scan();
        $this->travel(2)->hours();
        $this->scan();

        $json = $this->asUser($this->admin)->getJson(route('citizens.activity', ['id' => $this->citizen->id]))->assertOk()->json();
        $this->assertSame(1, $json['counts']['attendance'] ?? null);
        $item = collect($json['items'])->firstWhere('cat', 'attendance');
        $this->assertNotNull($item);
        $this->assertStringContainsString('2h 00m', $item['sub'] ?? '');
        // The Time In / Time Out entries are not repeated under Record.
        $this->assertFalse(collect($json['items'])->contains(fn ($i) => $i['cat'] === 'records' && str_contains($i['title'], 'timed')));

        $this->asUser($this->admin)->get(route('citizens.show', $this->citizen->id))->assertOk()->assertSee('tab-attendance');
    }

    public function test_an_attendance_with_logs_cannot_be_deleted(): void
    {
        $this->scan();
        $this->asUser($this->admin)->delete(route('attendance.destroy', $this->att))->assertSessionHas('error');
        $this->assertNotNull($this->att->fresh());

        $empty = Attendance::create(['name' => 'Empty', 'flags' => ['pwd'], 'tag_match' => 'any']);
        $this->asUser($this->admin)->delete(route('attendance.destroy', $empty))->assertSessionHas('success');
        $this->assertNull($empty->fresh());
    }

    public function test_an_attendance_needs_at_least_one_condition(): void
    {
        $this->asUser($this->admin)->post(route('attendance.store'), ['name' => 'Everyone', 'is_active' => 1])->assertSessionHasErrors('tag_ids');
        $this->asUser($this->admin)->post(route('attendance.store'), ['name' => 'Seniors', 'flags' => ['senior'], 'is_active' => 1])
            ->assertRedirect();
        $this->assertSame(['senior'], Attendance::where('name', 'Seniors')->first()->flags);
    }
}
