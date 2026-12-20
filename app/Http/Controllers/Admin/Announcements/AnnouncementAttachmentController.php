<?php

namespace App\Http\Controllers\Admin\Announcements;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementAttachmentController extends Controller
{
    /**
     * Open a file attached to an announcement.
     */
    public function __invoke(Request $request, Announcement $announcement, string $attachment): StreamedResponse
    {
        Gate::authorize('view', $announcement);

        return ($announcement->attachment($attachment) ?? abort(404))->toInlineResponse($request);
    }
}
