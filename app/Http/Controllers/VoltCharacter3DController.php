<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use App\Support\VoltCharacter3D;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VoltCharacter3DController extends Controller
{
    public function saveMeasurements(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entity_type' => ['required', 'in:member,user'],
            'entity_id' => ['required', 'integer', 'min:1'],
            'height_cm' => ['required', 'numeric', 'min:120', 'max:230'],
            'weight_kg' => ['required', 'numeric', 'min:30', 'max:220'],
            'body_fat_pct' => ['nullable', 'numeric', 'min:3', 'max:60'],
            'muscle_mass_kg' => ['nullable', 'numeric', 'min:15', 'max:120'],
            'chest_cm' => ['nullable', 'numeric', 'min:60', 'max:170'],
            'waist_cm' => ['nullable', 'numeric', 'min:45', 'max:170'],
            'hips_cm' => ['nullable', 'numeric', 'min:60', 'max:180'],
            'neck_cm' => ['nullable', 'numeric', 'min:26', 'max:55'],
            'shoulder_cm' => ['nullable', 'numeric', 'min:30', 'max:60'],
            'thigh_cm' => ['nullable', 'numeric', 'min:38', 'max:92'],
            'calf_cm' => ['nullable', 'numeric', 'min:24', 'max:58'],
        ]);

        $actor = $request->user();
        abort_unless($actor !== null, 401);

        $attributes = [
            'height_cm' => round((float) $validated['height_cm'], 1),
            'weight_kg' => round((float) $validated['weight_kg'], 1),
            'body_fat_pct' => isset($validated['body_fat_pct']) ? round((float) $validated['body_fat_pct'], 1) : null,
            'muscle_mass_kg' => isset($validated['muscle_mass_kg']) ? round((float) $validated['muscle_mass_kg'], 1) : null,
            'chest_cm' => isset($validated['chest_cm']) ? round((float) $validated['chest_cm'], 1) : null,
            'waist_cm' => isset($validated['waist_cm']) ? round((float) $validated['waist_cm'], 1) : null,
            'hips_cm' => isset($validated['hips_cm']) ? round((float) $validated['hips_cm'], 1) : null,
            'neck_cm' => isset($validated['neck_cm']) ? round((float) $validated['neck_cm'], 1) : null,
            'shoulder_cm' => isset($validated['shoulder_cm']) ? round((float) $validated['shoulder_cm'], 1) : null,
            'thigh_cm' => isset($validated['thigh_cm']) ? round((float) $validated['thigh_cm'], 1) : null,
            'calf_cm' => isset($validated['calf_cm']) ? round((float) $validated['calf_cm'], 1) : null,
        ];

        if ($validated['entity_type'] === 'member') {
            $member = Member::query()->findOrFail((int) $validated['entity_id']);
            Gate::forUser($actor)->authorize('update', $member);
            $member->update($attributes);

            return response()->json([
                'ok' => true,
                'message' => __('character3d.measurements.saved'),
                'payload' => VoltCharacter3D::forMember($member->fresh()),
            ]);
        }

        $target = User::query()->findOrFail((int) $validated['entity_id']);
        Gate::forUser($actor)->authorize('update', $target);
        $target->update($attributes);

        return response()->json([
            'ok' => true,
            'message' => __('character3d.measurements.saved'),
            'payload' => VoltCharacter3D::forUser($target->fresh()),
        ]);
    }
}
