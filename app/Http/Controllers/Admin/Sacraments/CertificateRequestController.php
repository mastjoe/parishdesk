<?php

namespace App\Http\Controllers\Admin\Sacraments;

use App\Actions\Sacraments\HandleCertificateRequest;
use App\Enums\CertificateRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sacraments\DeclineCertificateRequestRequest;
use App\Http\Requests\Admin\Sacraments\LinkCertificateRecordRequest;
use App\Models\CertificateRequest;
use App\Models\SacramentRecord;
use App\Support\Sacraments\CertificateRequestPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CertificateRequestController extends Controller
{
    /**
     * The tabs of the queue and the statuses each shows.
     *
     * @var array<string, list<CertificateRequestStatus>>
     */
    private const array TABS = [
        'pending' => [CertificateRequestStatus::Pending],
        'ready' => [CertificateRequestStatus::Ready],
        'closed' => [CertificateRequestStatus::Collected, CertificateRequestStatus::Declined, CertificateRequestStatus::Cancelled],
    ];

    /**
     * List certificate requests, the oldest waiting ones first.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CertificateRequest::class);

        $tab = array_key_exists((string) $request->query('status'), self::TABS) ? (string) $request->query('status') : 'pending';
        $user = $request->user();

        return Inertia::render('admin/sacraments/certificate-requests/Index', [
            'requests' => CertificateRequest::query()
                ->with(['member.media', 'requester', 'record', 'handler'])
                ->whereIn('status', self::TABS[$tab])
                ->orderBy($tab === 'closed' ? 'updated_at' : 'created_at', $tab === 'closed' ? 'desc' : 'asc')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (CertificateRequest $certificateRequest): array => [
                    ...CertificateRequestPresenter::row($certificateRequest),
                    'canHandle' => $user->can('handle', $certificateRequest),
                ]),
            'status' => $tab,
            'counts' => [
                'pending' => CertificateRequest::query()->where('status', CertificateRequestStatus::Pending)->count(),
                'ready' => CertificateRequest::query()->where('status', CertificateRequestStatus::Ready)->count(),
            ],
            'can' => [
                'recordSacraments' => $user->can('create', SacramentRecord::class),
            ],
        ]);
    }

    /**
     * Choose the register entry the certificate is issued from.
     */
    public function link(LinkCertificateRecordRequest $request, CertificateRequest $certificateRequest, HandleCertificateRequest $handle): RedirectResponse
    {
        $handle->link($certificateRequest, $request->record(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Register entry linked to request :number.', ['number' => $certificateRequest->request_no])]);

        return back();
    }

    /**
     * Mark the certificate as issued and ready to collect.
     */
    public function ready(Request $request, CertificateRequest $certificateRequest, HandleCertificateRequest $handle): RedirectResponse
    {
        Gate::authorize('handle', $certificateRequest);

        $handle->markReady($certificateRequest, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request :number is ready to collect. The member has been emailed.', ['number' => $certificateRequest->request_no])]);

        return back();
    }

    /**
     * Record that the certificate was collected.
     */
    public function collected(Request $request, CertificateRequest $certificateRequest, HandleCertificateRequest $handle): RedirectResponse
    {
        Gate::authorize('handle', $certificateRequest);

        $handle->markCollected($certificateRequest, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request :number marked as collected.', ['number' => $certificateRequest->request_no])]);

        return back();
    }

    /**
     * Close the request without a certificate.
     */
    public function decline(DeclineCertificateRequestRequest $request, CertificateRequest $certificateRequest, HandleCertificateRequest $handle): RedirectResponse
    {
        $handle->decline($certificateRequest, $request->validated('reason'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Request :number declined. The member has been emailed.', ['number' => $certificateRequest->request_no])]);

        return back();
    }
}
