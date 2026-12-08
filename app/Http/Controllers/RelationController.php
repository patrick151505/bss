<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Relation;
use Illuminate\Http\Request;

/**
 * Relations to the family head (Son, Daughter, Live-in partner …). Staff pick one, or type a
 * new one where a relation is chosen (Add / Edit Citizen, Register Minor, Households): like the
 * document Purpose list, a new relation is saved for next time and an existing one is reused.
 */
class RelationController extends Controller
{
    /** Find (any capitals) or add a relation. Returns {id, description, created}. */
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user && collect(['citizens.create', 'citizens.edit', 'households.create', 'households.edit'])
            ->contains(fn ($p) => $user->can($p)), 403);

        $data = $request->validate(
            ['description' => 'required|string|max:100'],
            ['description.required' => 'Type the relation.', 'description.max' => 'The relation must be 100 characters or fewer.']
        );

        // "live-in  PARTNER" → "Live-in Partner", the same style as the built-in list ("Son-in-law").
        $name = preg_replace_callback('/(^|\s)(\p{L})/u', fn ($m) => $m[1] . mb_strtoupper($m[2]),
            mb_strtolower(trim(preg_replace('/\s+/u', ' ', $data['description']))));
        if ($name === '') {
            return response()->json(['message' => 'Type the relation.'], 422);
        }

        $existing = Relation::whereRaw('LOWER(description) = ?', [mb_strtolower($name)])->first();
        if ($existing) {
            return response()->json(['id' => $existing->id, 'description' => $existing->description, 'created' => false]);
        }

        $relation = Relation::create(['description' => $name]);
        ActivityLog::record('created', 'relation', $relation->id, "Relation \"{$relation->description}\" added to the list");

        return response()->json(['id' => $relation->id, 'description' => $relation->description, 'created' => true]);
    }
}
