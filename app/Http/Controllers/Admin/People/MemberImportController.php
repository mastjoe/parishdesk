<?php

namespace App\Http\Controllers\Admin\People;

use App\Actions\Members\ImportMembers;
use App\Actions\Members\StageMemberImport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\People\ImportMembersRequest;
use App\Http\Requests\Admin\People\UploadMemberImportRequest;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Imports members from a CSV file in three steps: upload the file, map its
 * columns to member fields while previewing the first rows, then import.
 */
class MemberImportController extends Controller
{
    /**
     * Show the step the import is at.
     */
    public function create(Request $request, StageMemberImport $stage): Response
    {
        Gate::authorize('import', Member::class);

        $upload = $stage->pending($request->session());

        return Inertia::render('admin/people/members/Import', [
            'fields' => collect(ImportMembers::FIELDS)
                ->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label, 'required' => in_array($key, ImportMembers::REQUIRED, true)])
                ->values(),
            'upload' => $upload !== null ? $stage->describe($upload) : null,
            'result' => $request->session()->get('member_import_result'),
            'maxRows' => ImportMembers::MAX_ROWS,
        ]);
    }

    /**
     * Keep the uploaded file and read its columns.
     */
    public function upload(UploadMemberImportRequest $request, StageMemberImport $stage): RedirectResponse
    {
        $stage->upload($request->session(), $request->file('file'));

        return to_route('admin.members.import.create');
    }

    /**
     * Import the uploaded file with the chosen column mapping.
     */
    public function store(ImportMembersRequest $request, StageMemberImport $stage): RedirectResponse
    {
        $result = $stage->import($request->session(), $request->mapping(), $request->user());

        return to_route('admin.members.import.create')->with('member_import_result', $result);
    }

    /**
     * Throw away the uploaded file and start again.
     */
    public function destroy(Request $request, StageMemberImport $stage): RedirectResponse
    {
        Gate::authorize('import', Member::class);

        $stage->discard($request->session());

        return to_route('admin.members.import.create');
    }
}
