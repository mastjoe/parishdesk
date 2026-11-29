<?php

namespace App\Http\Controllers\Admin\Sacraments;

use App\Actions\Sacraments\HandleCertificateRequest;
use App\Actions\Sacraments\ListCertificateRequests;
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
     * List certificate requests, the oldest waiting ones first.
     */
    public function index(Request $request, ListCertificateRequests $requests): Response
    {
        Gate::authorize('viewAny', CertificateRequest::class);

        $tab = ListCertificateRequests::tab($request->string('status')->value());
        $user = $request->user();

        return Inertia::render('admin/sacraments/certificate-requests/Index', [
            'requests' => $requests->page($tab, 15)->through(fn (CertificateRequest $certificateRequest): array => [
                ...CertificateRequestPresenter::row($certificateRequest),
                'canHandle' => $user->can('handle', $certificateRequest),
            ]),
            'status' => $tab,
            'counts' => $requests->counts(),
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
