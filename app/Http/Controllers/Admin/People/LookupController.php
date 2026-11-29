<?php

namespace App\Http\Controllers\Admin\People;

use App\Enums\SacramentType;
use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Support\People\MemberPresenter;
use App\Support\Sacraments\CertificateRequestPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Small JSON searches behind the member and family pickers.
 */
class LookupController extends Controller
{
    /**
     * Find members by name, number or phone.
     */
    public function members(Request $request): JsonResponse
    {
        Gate::authorize('lookup', Member::class);

        $members = Member::query()->with(['family:id,name', 'media'])
            ->tap(fn (Builder $query) => $this->search($query, $request, ['first_name', 'middle_name', 'last_name', 'member_no', 'phone']))
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(10)
            ->get()
            ->map(fn (Member $member): array => [
                ...MemberPresenter::summary($member),
                'family' => $member->family?->name,
            ]);

        return response()->json(['data' => $members]);
    }

    /**
     * Get a member's father and mother from their family, so a form can
     * fill them in when the member is picked.
     */
    public function parents(Member $member): JsonResponse
    {
        Gate::authorize('lookup', Member::class);

        $parents = $member->familyParents();
        (new EloquentCollection(array_filter($parents)))->load('media');

        return response()->json(['data' => [
            'father' => $parents['father'] !== null ? MemberPresenter::summary($parents['father']) : null,
            'mother' => $parents['mother'] !== null ? MemberPresenter::summary($parents['mother']) : null,
        ]]);
    }

    /**
     * Find families by name or address.
     */
    public function families(Request $request): JsonResponse
    {
        Gate::authorize('lookup', Family::class);

        $families = Family::query()->with('head')->withCount('members')
            ->tap(fn (Builder $query) => $this->search($query, $request, ['name', 'address']))
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Family $family): array => [
                'id' => $family->id,
                'name' => $family->name,
                'head' => $family->head?->full_name,
                'membersCount' => $family->members_count,
                'communityId' => $family->community_id,
            ]);

        return response()->json(['data' => $families]);
    }

    /**
     * Find register entries by name, parents or entry number, optionally of
     * one sacrament, so a certificate request can be linked to its entry.
     */
    public function sacraments(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SacramentRecord::class);

        $type = SacramentType::tryFrom((string) $request->string('type'));

        $records = SacramentRecord::query()
            ->when($type !== null, fn (Builder $query) => $query->where('type', $type))
            ->tap(fn (Builder $query) => $this->search($query, $request, ['person_name', 'spouse_name', 'father_name', 'mother_name', 'entry_no']))
            ->orderByDesc('received_on')
            ->limit(10)
            ->get()
            ->map(fn (SacramentRecord $record): array => CertificateRequestPresenter::entry($record));

        return response()->json(['data' => $records]);
    }

    /**
     * Require every word of the search to match one of the columns.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     */
    private function search(Builder $query, Request $request, array $columns): void
    {
        foreach (preg_split('/\s+/', trim((string) $request->string('q'))) ?: [] as $term) {
            if ($term !== '') {
                $query->whereAny($columns, 'like', '%'.addcslashes($term, '%_\\').'%');
            }
        }
    }
}
