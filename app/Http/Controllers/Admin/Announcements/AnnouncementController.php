<?php

namespace App\Http\Controllers\Admin\Announcements;

use App\Actions\Announcements\ListAnnouncements;
use App\Actions\Announcements\SaveAnnouncement;
use App\Actions\Announcements\TrackAnnouncementReads;
use App\Enums\AnnouncementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Announcements\SaveAnnouncementRequest;
use App\Models\Announcement;
use App\Support\Announcements\AnnouncementPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * List the announcements with one status.
     */
    public function index(Request $request, ListAnnouncements $announcements): Response
    {
        Gate::authorize('viewAny', Announcement::class);

        $status = AnnouncementStatus::tryFrom($request->string('status')->value()) ?? AnnouncementStatus::Published;

        return Inertia::render('admin/announcements/Index', [
            'status' => $status->value,
            'counts' => $announcements->counts(),
            'announcements' => $announcements->withStatus($status, 20)->through(fn (Announcement $announcement): array => AnnouncementPresenter::row($announcement)),
            'can' => ['manage' => $request->user()->can('create', Announcement::class)],
        ]);
    }

    /**
     * Show the form for a new announcement.
     */
    public function create(): Response
    {
        Gate::authorize('create', Announcement::class);

        return Inertia::render('admin/announcements/Create', AnnouncementPresenter::formOptions());
    }

    /**
     * Write an announcement as a draft, for now or for later.
     */
    public function store(SaveAnnouncementRequest $request, SaveAnnouncement $save): RedirectResponse
    {
        $announcement = $save->create($request->details(), $request->user(), $request->attachments());

        return $this->saved($announcement);
    }

    /**
     * Show an announcement and how many members have opened it.
     */
    public function show(Request $request, Announcement $announcement, TrackAnnouncementReads $reads): Response
    {
        Gate::authorize('view', $announcement);

        $announcement->load(['society', 'community', 'creator', 'media']);

        return Inertia::render('admin/announcements/Show', [
            'announcement' => AnnouncementPresenter::row($announcement),
            'attachments' => AnnouncementPresenter::attachments($announcement),
            'reads' => $reads->summary($announcement),
            'can' => [
                'update' => $request->user()->can('update', $announcement),
                'delete' => $request->user()->can('delete', $announcement),
            ],
        ]);
    }

    /**
     * Show the form for changing an announcement.
     */
    public function edit(Announcement $announcement): Response
    {
        Gate::authorize('update', $announcement);

        $announcement->load(['society', 'community', 'creator', 'media']);

        return Inertia::render('admin/announcements/Edit', [
            'announcement' => [
                ...AnnouncementPresenter::row($announcement),
                'fields' => AnnouncementPresenter::form($announcement),
                'attachments' => AnnouncementPresenter::attachments($announcement),
            ],
            ...AnnouncementPresenter::formOptions($announcement),
        ]);
    }

    /**
     * Change an announcement.
     */
    public function update(SaveAnnouncementRequest $request, Announcement $announcement, SaveAnnouncement $save): RedirectResponse
    {
        $save->update($announcement, $request->details(), $request->attachments(), $request->removedAttachments());

        return $this->saved($announcement);
    }

    /**
     * Remove an announcement. It stays in the audit trail.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);

        $announcement->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':title was removed.', ['title' => $announcement->title])]);

        return to_route('admin.announcements.index');
    }

    /**
     * Open the saved announcement and say where it stands.
     */
    private function saved(Announcement $announcement): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => match ($announcement->status()) {
            AnnouncementStatus::Draft => __('Draft saved.'),
            AnnouncementStatus::Scheduled => __('Announcement scheduled.'),
            AnnouncementStatus::Published => __('Announcement published.'),
            AnnouncementStatus::Expired => __('Announcement saved. It has expired, so members do not see it.'),
        }]);

        return to_route('admin.announcements.show', $announcement);
    }
}
