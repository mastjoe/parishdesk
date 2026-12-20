<?php

namespace App\Http\Controllers\Admin\Societies;

use App\Actions\Societies\SaveSociety;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Societies\SaveSocietyRequest;
use App\Models\Member;
use App\Models\Society;
use App\Models\SocietyMembership;
use App\Support\Societies\SocietyPresenter;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SocietyController extends Controller
{
    /**
     * List the societies with their leaders and size.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Society::class);

        return Inertia::render('admin/societies/Index', [
            'societies' => Society::query()
                ->with(SocietyPresenter::rowRelations())
                ->withCount(SocietyPresenter::memberCount())
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get()
                ->map(fn (Society $society): array => SocietyPresenter::row($society)),
            ...SocietyPresenter::options(),
            'can' => ['create' => $request->user()->can('create', Society::class)],
        ]);
    }

    /**
     * Show the form for a new society.
     */
    public function create(): Response
    {
        Gate::authorize('create', Society::class);

        return Inertia::render('admin/societies/Create', SocietyPresenter::options());
    }

    /**
     * Add a society with the usual offices.
     */
    public function store(SaveSocietyRequest $request, SaveSociety $save): RedirectResponse
    {
        $society = $save->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $society->name])]);

        return to_route('admin.societies.show', $society);
    }

    /**
     * Show a society's members, its offices and who held them.
     */
    public function show(Request $request, Society $society): Response
    {
        Gate::authorize('view', $society);

        $society->load(SocietyPresenter::rowRelations())->loadCount(SocietyPresenter::memberCount());
        $positions = $society->positions()->with(['terms' => fn (HasMany $query) => $query->with('member.media')])->get();
        $memberships = $society->memberships()
            ->whereHas('member')
            ->with('member.media')
            ->get()
            ->sortBy(fn (SocietyMembership $membership): string => $membership->member->last_name.' '.$membership->member->first_name)
            ->map(fn (SocietyMembership $membership): array => SocietyPresenter::membership($membership, $society->currentTerms))
            ->values();
        $user = $request->user();

        return Inertia::render('admin/societies/Show', [
            'society' => [
                ...SocietyPresenter::row($society),
                'createdAt' => $society->created_at?->toIso8601String(),
            ],
            'offices' => SocietyPresenter::offices($positions),
            'members' => $memberships->where('isCurrent', true)->values(),
            'formerMembers' => $memberships->where('isCurrent', false)->sortByDesc('leftOn')->values(),
            'can' => [
                'update' => $user->can('update', $society),
                'delete' => $user->can('delete', $society),
                'viewMembers' => $user->can('viewAny', Member::class),
            ],
        ]);
    }

    /**
     * Show the form for changing a society.
     */
    public function edit(Society $society): Response
    {
        Gate::authorize('update', $society);

        return Inertia::render('admin/societies/Edit', [
            'society' => SocietyPresenter::form($society),
            ...SocietyPresenter::options(),
        ]);
    }

    /**
     * Change a society's details.
     */
    public function update(SaveSocietyRequest $request, Society $society, SaveSociety $save): RedirectResponse
    {
        $save->update($society, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name saved.', ['name' => $society->name])]);

        return to_route('admin.societies.show', $society);
    }

    /**
     * Delete a society. It stays in the audit trail.
     */
    public function destroy(Society $society): RedirectResponse
    {
        Gate::authorize('delete', $society);

        $society->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was deleted.', ['name' => $society->name])]);

        return to_route('admin.societies.index');
    }
}
