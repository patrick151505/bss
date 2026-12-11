<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $tags = Tag::withCount([
                'citizens',
                // Past the end date, waiting for staff to remove or renew.
                'citizens as ended_count'  => fn ($q) => $q->where('eb_citizen_tag.expires_at', '<', $today),
                // Ending within 30 days.
                'citizens as ending_count' => fn ($q) => $q->whereBetween('eb_citizen_tag.expires_at', [$today, now()->addDays(30)->toDateString()]),
            ])->orderBy('name')->get();
        return view('tags.index', compact('tags'));
    }

    /** Ends: never, after a number of days / weeks / months / years, or on a set date. */
    private function expiryRules(): array
    {
        return [
            'expire_mode'  => 'nullable|in:never,after,date',
            'expire_value' => 'nullable|required_if:expire_mode,after|integer|min:1|max:999',
            'expire_unit'  => 'nullable|required_with:expire_value|in:' . implode(',', array_keys(Tag::EXPIRE_UNITS)),
            'expire_date'  => 'nullable|required_if:expire_mode,date|date_format:Y-m-d',
        ];
    }

    private function expiryData(Request $request): array
    {
        $mode  = $request->input('expire_mode') ?: ($request->integer('expire_value') ? 'after' : 'never');
        $value = $mode === 'after' ? ($request->integer('expire_value') ?: null) : null;
        return [
            'expire_value' => $value,
            'expire_unit'  => $value ? $request->input('expire_unit') : null,
            'expire_date'  => $mode === 'date' ? $request->input('expire_date') : null,
        ];
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:50|unique:eb_tags,name',
            'color'       => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'description' => 'nullable|string|max:255',
        ] + $this->expiryRules());

        $tag = Tag::create($request->only('name', 'color', 'description') + $this->expiryData($request));

        ActivityLog::record('created', 'tag', $tag->id,
            "Tag \"{$tag->name}\" was created",
            ['name' => $tag->name, 'color' => $tag->color, 'description' => $tag->description]
        );

        return response()->json(['ok' => true, 'tag' => $tag]);
    }

    public function update(Request $request, Tag $tag)
    {
        $request->validate([
            'name'        => 'required|string|max:50|unique:eb_tags,name,' . $tag->id,
            'color'       => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'description' => 'nullable|string|max:255',
        ] + $this->expiryRules());

        $fields = ['name', 'color', 'description', 'expire_value', 'expire_unit', 'expire_date'];
        $old = $tag->only($fields);
        $tag->update($request->only('name', 'color', 'description') + $this->expiryData($request));

        // Turned to "Never ends": no citizen's tag has an end date any more.
        if (! $tag->expires) {
            DB::table('eb_citizen_tag')->where('tag_id', $tag->id)->whereNotNull('expires_at')->update(['expires_at' => null]);
        }
        // Set to end on a date (or the date changed): it ends that day for everyone who has it.
        if ($tag->expire_mode === 'date' && $tag->expire_date->toDateString() !== ($old['expire_date'] ?? null)?->toDateString()) {
            DB::table('eb_citizen_tag')->where('tag_id', $tag->id)->update(['expires_at' => $tag->expire_date->toDateString()]);
        }

        ActivityLog::record('updated', 'tag', $tag->id,
            "Tag \"{$tag->name}\" was updated",
            ['before' => $old, 'after' => $tag->only($fields)]
        );

        return response()->json(['ok' => true, 'tag' => $tag]);
    }

    public function destroy(Request $request, Tag $tag)
    {
        $name        = $tag->name;
        $id          = $tag->id;
        $replaceId   = $request->integer('replace_with'); // 0 if none chosen
        $citizenIds  = $tag->citizens()->pluck('eb_citizen.id')->all();

        if ($replaceId && $replaceId !== $id) {
            $replacement = Tag::find($replaceId);
            if ($replacement) {
                // Citizens who already have the replacement keep it as is; the others get it
                // (with its usual end date, if it ends).
                $until = $replacement->defaultExpiry()?->toDateString();
                foreach ($citizenIds as $cid) {
                    DB::table('eb_citizen_tag')->insertOrIgnore(
                        ['citizen_id' => $cid, 'tag_id' => $replaceId, 'expires_at' => $until]
                    );
                }
            }
        }

        $tag->delete(); // pivot rows cascade-deleted automatically

        ActivityLog::record('deleted', 'tag', $id,
            "Tag \"{$name}\" was deleted" . ($replaceId ? " and replaced with tag #{$replaceId}" : ''),
            ['replaced_with' => $replaceId ?: null, 'affected_citizens' => count($citizenIds)]
        );

        return response()->json(['ok' => true]);
    }

    // Assign tags to a citizen from the show page modal
    public function assignToCitizen(Request $request, \App\Models\Citizen $citizen)
    {
        $request->validate([
            'tag_ids'   => 'nullable|array',
            'tag_ids.*' => 'integer|exists:eb_tags,id',
            'expires'   => 'nullable|array',
            'expires.*' => 'nullable|date_format:Y-m-d',
        ]);

        $before = $this->tagLabels($citizen);
        $citizen->syncTagsWithExpiry($request->tag_ids ?? [], (array) $request->input('expires', []));
        $after = $this->tagLabels($citizen);

        if ($before !== $after) {
            ActivityLog::record('tags_updated', 'citizen', $citizen->id,
                "Tags updated for {$citizen->lname}, {$citizen->fname}",
                ['before' => $before, 'after' => $after]
            );
        }

        return response()->json([
            'ok'   => true,
            'tags' => self::forProfile($citizen),
        ]);
    }

    /**
     * A tag past its end date, from the pop-up on the citizen's page: remove it, or renew it
     * to a new end date (the tag's usual length from today unless another date is given).
     */
    public function ended(Request $request, \App\Models\Citizen $citizen, Tag $tag)
    {
        $data = $request->validate([
            'action'     => 'required|in:remove,renew',
            'expires_at' => 'nullable|date_format:Y-m-d|after_or_equal:today',
        ], ['expires_at.after_or_equal' => 'The new end date must be today or later.']);

        $link = $citizen->allTags()->where('eb_tags.id', $tag->id)->first();
        abort_unless($link, 404, 'This citizen does not have this tag.');
        $old = $link->pivot->expires_at ? \Carbon\Carbon::parse($link->pivot->expires_at)->format('M d, Y') : null;

        if ($data['action'] === 'remove') {
            $citizen->allTags()->detach($tag->id);
            ActivityLog::record('tags_updated', 'citizen', $citizen->id,
                "Tag \"{$tag->name}\" removed from {$citizen->lname}, {$citizen->fname}" . ($old ? " (ended {$old})" : ''),
                ['removed' => $tag->name, 'ended' => $old]);
            $msg = "\"{$tag->name}\" removed.";
        } else {
            $until = $data['expires_at'] ?? ($tag->defaultExpiry() ?? now()->addYear())->toDateString();
            $citizen->allTags()->updateExistingPivot($tag->id, ['expires_at' => $until]);
            $nice = \Carbon\Carbon::parse($until)->format('M d, Y');
            ActivityLog::record('tags_updated', 'citizen', $citizen->id,
                "Tag \"{$tag->name}\" renewed for {$citizen->lname}, {$citizen->fname} until {$nice}" . ($old ? " (had ended {$old})" : ''),
                ['renewed' => $tag->name, 'until' => $until, 'ended' => $old]);
            $msg = "\"{$tag->name}\" renewed until {$nice}.";
        }

        return response()->json(['ok' => true, 'message' => $msg, 'tags' => self::forProfile($citizen)]);
    }

    /** "Pregnant (until Sep 08, 2027)" for each tag, A–Z — the before / after in the activity log. */
    private function tagLabels(\App\Models\Citizen $citizen): array
    {
        return $citizen->allTags()->orderBy('name')->get()
            ->map(fn ($t) => $t->name . ($t->pivot->expires_at ? ' (until ' . \Carbon\Carbon::parse($t->pivot->expires_at)->format('M d, Y') . ')' : ''))
            ->all();
    }

    /** Every tag of the citizen with its end date and status, for the Tags card on the profile. */
    public static function forProfile(\App\Models\Citizen $citizen): array
    {
        $today = now()->startOfDay();
        return $citizen->allTags()->orderBy('name')->get()->map(function ($t) use ($today) {
            $end = $t->pivot->expires_at ? \Carbon\Carbon::parse($t->pivot->expires_at)->startOfDay() : null;
            return [
                'id'        => $t->id,
                'name'      => $t->name,
                'color'     => $t->color,
                'expires'   => $t->expires,
                'until'     => $end?->toDateString(),
                'until_fmt' => $end?->format('M d, Y'),
                'days_left' => $end ? (int) $today->diffInDays($end, false) : null,
                'ended'     => $end ? $end->lt($today) : false,
                'renew_to'  => ($t->defaultExpiry() ?? now()->addYear())->toDateString(),
            ];
        })->values()->all();
    }

    // All tags as JSON — used by citizen assign dropdown
    public function all()
    {
        return response()->json(Tag::orderBy('name')->get());
    }
}
