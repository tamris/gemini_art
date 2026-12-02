<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SidebarPreferenceController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'hidden' => ['nullable', 'array'],
            'hidden.*' => ['string', Rule::in(User::HIDEABLE_SIDEBAR_MENUS)],
        ]);

        /** @var User $user */
        $user = $request->user();

        $hidden = array_values(array_unique(array_intersect(
            User::HIDEABLE_SIDEBAR_MENUS,
            $validated['hidden'] ?? []
        )));

        $user->sidebar_preferences = ['hidden' => $hidden];
        $user->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'hidden' => $hidden,
                'message' => 'Tampilan menu sidebar berhasil disimpan.',
            ]);
        }

        return back()->with('success', 'Tampilan menu sidebar berhasil disimpan.');
    }
}
