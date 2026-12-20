<?php

namespace App\Actions\Sacraments;

use App\Enums\Gender;
use App\Enums\SacramentType;
use App\Models\SacramentRecord;
use App\Support\Pdf\Letterhead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders the certificate the parish issues from a register entry as a PDF.
 */
class RenderSacramentCertificate
{
    /**
     * Render the certificate and stream it to the browser.
     *
     * @throws InvalidArgumentException When no certificate is issued for the sacrament
     */
    public function handle(SacramentRecord $record): Response
    {
        $title = $record->type->certificateTitle();

        if ($title === null) {
            throw new InvalidArgumentException("No certificate is issued for {$record->type->label()}.");
        }

        $record->load('sponsors');

        $pdf = $record->type === SacramentType::Matrimony
            ? Pdf::loadView('pdf.sacraments.marriage-certificate', [
                ...Letterhead::data(),
                ...$this->couple($record->load('marriageApplication')),
                'title' => $title,
                'record' => $record,
            ])
            : Pdf::loadView('pdf.sacraments.certificate', [
                ...Letterhead::data(),
                'title' => $title,
                'record' => $record,
                'notations' => $this->notations($record),
            ]);

        return $pdf->setPaper('a4')->stream(Str::slug($title)."-{$record->id}.pdf");
    }

    /**
     * Get the husband and the wife from a Matrimony entry. The entry is
     * written for one spouse and names the other, so its gender says which
     * is which. When the wedding went through the banns here, the
     * application adds each spouse's parents and parish.
     *
     * @return array{husband: array{name: string, father: string|null, mother: string|null, parish: string|null}, wife: array{name: string, father: string|null, mother: string|null, parish: string|null}}
     */
    private function couple(SacramentRecord $record): array
    {
        $application = $record->marriageApplication;
        $personIsWife = $record->gender === Gender::Female;
        $person = $record->person_name;
        $spouse = (string) $record->spouse_name;

        return [
            'husband' => [
                'name' => $personIsWife ? $spouse : $person,
                'father' => $application?->groom_father_name,
                'mother' => $application?->groom_mother_name,
                'parish' => $application?->groom_parish,
            ],
            'wife' => [
                'name' => $personIsWife ? $person : $spouse,
                'father' => $application?->bride_father_name,
                'mother' => $application?->bride_mother_name,
                'parish' => $application?->bride_parish,
            ],
        ];
    }

    /**
     * Get the later sacraments a baptismal certificate notes in its margin,
     * from the register entries of the same member. Only a baptism linked to
     * a member has any.
     *
     * @return Collection<int, SacramentRecord>
     */
    private function notations(SacramentRecord $record): Collection
    {
        if ($record->type !== SacramentType::Baptism || $record->member_id === null) {
            return collect();
        }

        return SacramentRecord::query()
            ->where('member_id', $record->member_id)
            ->whereIn('type', SacramentType::baptismalNotations())
            ->orderBy('received_on')
            ->get();
    }
}
