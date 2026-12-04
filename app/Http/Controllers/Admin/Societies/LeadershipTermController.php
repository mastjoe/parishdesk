<?php

namespace App\Http\Controllers\Admin\Societies;

use App\Actions\Societies\SaveLeadershipTerm;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Societies\SaveLeadershipTermRequest;
use App\Models\Society;
use App\Models\SocietyLeadershipTerm;
use App\Models\SocietyPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class LeadershipTermController extends Controller
{
    /**
     * Record who holds or held an office.
     */
    public function store(SaveLeadershipTermRequest $request, Society $society, SaveLeadershipTerm $save): RedirectResponse
    {
        $position = SocietyPosition::query()->findOrFail($request->integer('society_position_id'));
        $term = $save->appoint($position, $request->term());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name recorded as :office.', ['name' => $term->member->full_name, 'office' => $position->title])]);

        return back();
    }

    /**
     * Correct a term in an office.
     */
    public function update(SaveLeadershipTermRequest $request, Society $society, SocietyLeadershipTerm $term, SaveLeadershipTerm $save): RedirectResponse
    {
        $save->update($term, $request->term());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Term saved.')]);

        return back();
    }

    /**
     * Remove a term recorded by mistake.
     */
    public function destroy(Society $society, SocietyLeadershipTerm $term, SaveLeadershipTerm $save): RedirectResponse
    {
        Gate::authorize('update', $society);

        $save->delete($term);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Term removed.')]);

        return back();
    }
}
