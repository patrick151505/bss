<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\EduApplication;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Education Assistance requirements: each tick is saved at once and logged;
 * the Edit form's Save logs which requirements changed. Runs on the local
 * database inside a transaction that is rolled back.
 */
class EducationChecklistTest extends TestCase
{
    use DatabaseTransactions;

    private EduApplication $record;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        Setting::query()->whereKey(1)->update(['auto_lock_minutes' => 0]);

        $this->record = EduApplication::with('program.requirements')->whereHas('program.requirements')->first()
            ?? $this->markTestSkipped('Needs an Education Assistance beneficiary whose program has requirements.');
        $this->user = User::role('Super Admin')->first() ?? $this->markTestSkipped('Needs a Super Admin.');
        $this->actingAs($this->user);
        $this->record->submitted()->detach();
    }

    public function test_a_tick_is_saved_and_logged_once(): void
    {
        $req = $this->record->program->requirements->first();
        $url = route('education.applications.checklist', $this->record);

        $this->postJson($url, ['requirement_id' => $req->id, 'submitted' => true])->assertOk()->assertJsonPath('done', 1);
        $this->assertTrue($this->record->submitted()->whereKey($req->id)->exists());
        $this->assertSame((int) $this->user->id, (int) $this->record->submitted()->whereKey($req->id)->first()->pivot->checked_by);

        // Ticking again changes nothing and doesn't log twice.
        $this->postJson($url, ['requirement_id' => $req->id, 'submitted' => true])->assertOk();
        $this->assertSame(1, $this->logs("Requirement submitted: \"{$req->name}\""));

        $this->postJson($url, ['requirement_id' => $req->id, 'submitted' => false])->assertOk()->assertJsonPath('done', 0);
        $this->assertFalse($this->record->submitted()->whereKey($req->id)->exists());
        $this->assertSame(1, $this->logs("Requirement removed: \"{$req->name}\""));
    }

    public function test_a_requirement_of_another_program_is_refused(): void
    {
        $other = \App\Models\EduRequirement::where('program_id', '!=', $this->record->program_id)->value('id') ?? 999999999;
        $this->postJson(route('education.applications.checklist', $this->record), ['requirement_id' => $other, 'submitted' => true])->assertNotFound();
    }

    public function test_saving_the_edit_form_logs_which_requirements_changed(): void
    {
        [$a, $b] = $this->record->program->requirements->take(2)->all() + [null, null];
        $this->record->submitted()->attach($a->id, ['checked_by' => $this->user->id]);
        $before = $this->record->submitted()->whereKey($a->id)->first()->pivot->created_at;

        $form = $this->get(route('education.applications.edit', $this->record))->assertOk()->assertSee('Each tick is saved right away');
        $data = $this->formFields($this->record) + ['submitted' => $b ? [$b->id] : []];
        $this->put(route('education.applications.update', $this->record), $data)->assertSessionHasNoErrors()->assertRedirect();

        $log = ActivityLog::where('subject_type', 'edu_application')->where('subject_id', $this->record->id)->latest('id')->value('description');
        $this->assertStringContainsString('Requirements removed: ' . $a->name, $log);
        if ($b) {
            $this->assertStringContainsString('Requirements submitted: ' . $b->name, $log);
        }
        unset($form, $before);
    }

    private function logs(string $text): int
    {
        return ActivityLog::where('subject_type', 'edu_application')->where('subject_id', $this->record->id)
            ->where('description', 'like', '%' . $text . '%')->count();
    }

    /** The fields the edit form sends, from the record as it is. */
    private function formFields(EduApplication $a): array
    {
        return collect($a->getAttributes())->except(['id', 'status', 'created_at', 'updated_at', 'created_by', 'updated_by', 'decided_by', 'decided_at'])
            ->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)
            ->filter(fn ($v) => $v !== null)->all();
    }
}
