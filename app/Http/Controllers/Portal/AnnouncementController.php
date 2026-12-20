<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Announcements\ListAnnouncements;
use App\Actions\Announcements\TrackAnnouncementReads;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Support\Announcements\AnnouncementPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    /**
     * List the announcements meant for the member.
     */
    public function index(Request $request, ListAnnouncements $announcements): Response
    {
        $member = $request->user()->member ?? abort(403);

        return Inertia::render('portal/announcements/Index', [
            'announcements' => $announcements->pageFor($member, $request->user(), 15)
                ->through(fn (Announcement $announcement): array => AnnouncementPresenter::forMember($announcement)),
        ]);
    }

    /**
     * Show an announcement and note that the member has opened it.
     */
    public function show(Request $request, Announcement $announcement, TrackAnnouncementReads $reads): Response
    {
        $this->ensureReadable($request, $announcement);

        $reads->record($announcement, $request->user());
        $announcement->load(['society', 'community', 'media']);

        return Inertia::render('portal/announcements/Show', [
            'announcement' => AnnouncementPresenter::forMember($announcement),
            'attachments' => AnnouncementPresenter::attachments($announcement),
        ]);
    }

    /**
     * Open a file attached to an announcement meant for the member.
     */
    public function attachment(Request $request, Announcement $announcement, string $attachment): StreamedResponse
    {
        $this->ensureReadable($request, $announcement);

        return ($announcement->attachment($attachment) ?? abort(404))->toInlineResponse($request);
    }

    /**
     * Hide that an announcement exists from members it is not meant for.
     */
    private function ensureReadable(Request $request, Announcement $announcement): void
    {
        $member = $request->user()->member ?? abort(403);

        abort_unless($announcement->isVisibleTo($member), 404);
    }
}
