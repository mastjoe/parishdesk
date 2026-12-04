<?php

namespace App\Http\Controllers\Admin\Societies;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Societies\SaveSocietyPositionRequest;
use App\Models\Society;
use App\Models\SocietyPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SocietyPositionController extends Controller
{
    /**
     * Add an office to the society, after the others.
     */
    public function store(SaveSocietyPositionRequest $request, Society $society): RedirectResponse
    {
        $society->positions()->create([
            'title' => $request->validated('title'),
            'sort_order' => (int) $society->positions()->max('sort_order') + 1,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Office added.')]);

        return back();
    }

    /**
     * Rename an office.
     */
    public function update(SaveSocietyPositionRequest $request, Society $society, SocietyPosition $position): RedirectResponse
    {
        $position->update(['title' => $request->validated('title')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Office renamed.')]);

        return back();
    }

    /**
     * Remove an office nobody has held. Offices with a history are kept.
     *
     * @throws ValidationException When someone held the office
     */
    public function destroy(Society $society, SocietyPosition $position): RedirectResponse
    {
        Gate::authorize('update', $society);

        if ($position->terms()->exists()) {
            throw ValidationException::withMessages(['position' => __(':office has a leadership history, so it cannot be removed. Rename it instead.', ['office' => $position->title])]);
        }

        $position->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':office removed.', ['office' => $position->title])]);

        return back();
    }
}
