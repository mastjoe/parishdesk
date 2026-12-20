<?php

namespace App\Support\Sacraments;

use App\Enums\SacramentType;
use App\Models\CertificateRequest;
use App\Models\SacramentRecord;
use App\Support\People\MemberPresenter;

/**
 * Shapes certificate requests for the portal and the office queue.
 */
class CertificateRequestPresenter
{
    /**
     * Describe a request. Load `member.media`, `requester` and `record`
     * first; the office queue also loads `handler`.
     *
     * @return array<string, mixed>
     */
    public static function row(CertificateRequest $request): array
    {
        return [
            'id' => $request->id,
            'requestNo' => $request->request_no,
            'status' => $request->status->value,
            'statusLabel' => $request->status->label(),
            'type' => $request->sacrament_type->value,
            'certificate' => $request->sacrament_type->certificateTitle(),
            'member' => MemberPresenter::summary($request->member),
            'requester' => $request->requester?->name,
            'record' => $request->record !== null ? self::entry($request->record) : null,
            'particulars' => $request->particulars,
            'purpose' => $request->purpose,
            'note' => $request->note,
            'declineReason' => $request->decline_reason,
            'handler' => $request->relationLoaded('handler') ? $request->handler?->name : null,
            'createdAt' => $request->created_at?->toIso8601String(),
            'readyAt' => $request->ready_at?->toIso8601String(),
            'collectedAt' => $request->collected_at?->toIso8601String(),
            'declinedAt' => $request->declined_at?->toIso8601String(),
            'cancelledAt' => $request->cancelled_at?->toIso8601String(),
        ];
    }

    /**
     * Describe a register entry a certificate can be issued from, for
     * pickers and for the request it is linked to.
     *
     * @return array{id: int, name: string, type: string, description: string}
     */
    public static function entry(SacramentRecord $record): array
    {
        return [
            'id' => $record->id,
            'name' => $record->person_name,
            'type' => $record->type->value,
            'description' => collect([
                $record->type->label(),
                $record->received_on->format('j M Y'),
                $record->elsewhere ? $record->place : null,
                $record->registerReference(),
            ])->filter()->implode(' · '),
        ];
    }

    /**
     * Get the sacraments the parish issues a certificate for, as select
     * options.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function sacramentOptions(): array
    {
        return array_map(
            fn (SacramentType $type): array => ['value' => $type->value, 'label' => $type->label()],
            SacramentType::withCertificates(),
        );
    }
}
