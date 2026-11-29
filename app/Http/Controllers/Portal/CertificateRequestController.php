<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Sacraments\RequestCertificate;
use App\Enums\SacramentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\RequestCertificateRequest;
use App\Models\CertificateRequest;
use App\Models\Member;
use App\Models\SacramentRecord;
use App\Support\People\MemberPresenter;
use App\Support\Sacraments\CertificateRequestPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CertificateRequestController extends Controller
{
    /**
     * Show the certificates the member asked for, and the form to ask for
     * another for themselves or one of their children.
     */
    public function index(Request $request, RequestCertificate $requestCertificate): Response
    {
        $member = $request->user()->member ?? abort(403);
        $people = $requestCertificate->eligibleMembers($member)->load('media');

        return Inertia::render('portal/Certificates', [
            'requests' => CertificateRequest::query()
                ->with(['member.media', 'requester', 'record'])
                ->where('requested_by', $request->user()->id)
                ->latest()
                ->get()
                ->map(fn (CertificateRequest $certificateRequest): array => CertificateRequestPresenter::row($certificateRequest)),
            'people' => $people->map(fn (Member $person): array => [
                ...MemberPresenter::summary($person),
                'isMe' => $person->is($member),
                'entries' => SacramentRecord::query()->forMember($person)
                    ->whereIn('type', SacramentType::withCertificates())
                    ->orderBy('received_on')
                    ->get()
                    ->map(fn (SacramentRecord $record): array => CertificateRequestPresenter::entry($record)),
            ])->values(),
            'sacraments' => array_map(
                fn (SacramentType $type): array => ['value' => $type->value, 'label' => $type->label()],
                SacramentType::withCertificates(),
            ),
        ]);
    }

    /**
     * Send a certificate request to the parish office.
     */
    public function store(RequestCertificateRequest $request, RequestCertificate $requestCertificate): RedirectResponse
    {
        $certificateRequest = $requestCertificate->handle($request->user(), $request->member(), $request->certificate());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request :number sent. We will email you when the certificate is ready.', ['number' => $certificateRequest->request_no])]);

        return to_route('portal.certificates.index');
    }

    /**
     * Cancel a request the office has not acted on yet.
     */
    public function destroy(CertificateRequest $certificateRequest, RequestCertificate $requestCertificate): RedirectResponse
    {
        Gate::authorize('cancel', $certificateRequest);

        $requestCertificate->cancel($certificateRequest);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request :number cancelled.', ['number' => $certificateRequest->request_no])]);

        return back();
    }
}
