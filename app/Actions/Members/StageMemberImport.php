<?php

namespace App\Actions\Members;

use App\Models\User;
use App\Support\Import\CsvFile;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keeps an uploaded member CSV on the private disk, with its location in the
 * session, while its columns are mapped, then imports or discards it.
 */
class StageMemberImport
{
    /**
     * The session key that holds the waiting upload.
     */
    private const string SESSION_KEY = 'member_import';

    /**
     * Header spellings that commonly mean a member field.
     */
    private const array ALIASES = [
        'member_no' => ['memberno', 'membernumber', 'regno', 'registrationnumber', 'id'],
        'first_name' => ['firstname', 'givenname', 'forename'],
        'middle_name' => ['middlename', 'othername', 'othernames'],
        'last_name' => ['lastname', 'surname', 'familyname'],
        'baptismal_name' => ['baptismalname', 'christianname'],
        'gender' => ['gender', 'sex'],
        'date_of_birth' => ['dateofbirth', 'dob', 'birthday', 'birthdate'],
        'marital_status' => ['maritalstatus'],
        'wedding_date' => ['weddingdate', 'dateofmarriage', 'anniversary'],
        'phone' => ['phone', 'phonenumber', 'mobile', 'telephone', 'gsm'],
        'alt_phone' => ['altphone', 'otherphone', 'phone2', 'alternativephone'],
        'occupation' => ['occupation', 'profession', 'job', 'jobtitle', 'work'],
        'whatsapp_phone' => ['whatsapp', 'whatsappphone', 'whatsappno'],
        'email' => ['email', 'emailaddress'],
        'address' => ['address', 'homeaddress', 'residentialaddress'],
        'city' => ['city', 'town'],
        'state' => ['state', 'stateofresidence'],
        'state_of_origin' => ['stateoforigin'],
        'emergency_contact_name' => ['emergencycontact', 'nextofkin', 'nextofkinname'],
        'emergency_contact_phone' => ['emergencyphone', 'emergencycontactnumber', 'nextofkinphone'],
        'emergency_contact_relationship' => ['emergencyrelationship', 'nextofkinrelationship'],
        'lga_of_origin' => ['lgaoforigin', 'lga'],
        'community' => ['community', 'scc', 'zone', 'station'],
        'joined_at' => ['datejoined', 'joined', 'joinedon', 'registeredon'],
    ];

    public function __construct(
        private ImportMembers $importMembers,
    ) {}

    /**
     * Keep the uploaded file, replacing any earlier one, and read its columns.
     *
     * @throws ValidationException
     */
    public function upload(Session $session, UploadedFile $file): void
    {
        $this->discard($session);

        $path = $file->store('imports', 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['file' => __('The file could not be saved. Please try again.')]);
        }

        $headers = array_values(array_filter((new CsvFile(Storage::disk('local')->path($path)))->headers(), fn (string $header): bool => $header !== ''));

        if ($headers === []) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages(['file' => __('The first line of the file should hold the column names.')]);
        }

        $session->put(self::SESSION_KEY, [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'headers' => $headers,
        ]);
    }

    /**
     * Get the upload waiting in the session, if its file still exists.
     *
     * @return array{path: string, name: string, headers: list<string>}|null
     */
    public function pending(Session $session): ?array
    {
        $upload = $session->get(self::SESSION_KEY);

        if (! is_array($upload) || ! is_string($upload['path'] ?? null) || ! Storage::disk('local')->exists($upload['path'])) {
            return null;
        }

        return [
            'path' => $upload['path'],
            'name' => is_string($upload['name'] ?? null) ? $upload['name'] : 'members.csv',
            'headers' => array_values(array_filter((array) ($upload['headers'] ?? []), is_string(...))),
        ];
    }

    /**
     * Describe the uploaded file for the mapping step.
     *
     * @param  array{path: string, name: string, headers: list<string>}  $upload
     * @return array{fileName: string, headers: list<string>, preview: list<array<string, string>>, rowCount: int, suggested: array<string, string>}
     */
    public function describe(array $upload): array
    {
        $csv = new CsvFile(Storage::disk('local')->path($upload['path']));
        $allHeaders = $csv->headers();
        $preview = [];
        $count = 0;

        foreach ($csv->rows() as $row) {
            if ($count < 5) {
                $preview[] = collect($allHeaders)->mapWithKeys(fn (string $header, int $index) => [$header => $row[$index] ?? ''])->only($upload['headers'])->all();
            }

            $count++;
        }

        return [
            'fileName' => $upload['name'],
            'headers' => $upload['headers'],
            'preview' => $preview,
            'rowCount' => $count,
            'suggested' => $this->suggest($upload['headers']),
        ];
    }

    /**
     * Import the waiting file with the chosen column mapping, then discard it.
     *
     * @param  array<string, string>  $mapping  member field => CSV header
     * @return array{created: int, skipped: list<array{line: int, name: string, reason: string}>, fileName: string}
     *
     * @throws ValidationException
     */
    public function import(Session $session, array $mapping, User $actor): array
    {
        $upload = $this->pending($session);

        if ($upload === null) {
            throw ValidationException::withMessages(['file' => __('Upload the file again to continue.')]);
        }

        $result = $this->importMembers->handle(Storage::disk('local')->path($upload['path']), $mapping);

        $this->discard($session);

        activity('people')->causedBy($actor)->event('imported')
            ->withProperties(['file' => $upload['name'], 'created' => $result['created'], 'skipped' => count($result['skipped'])])
            ->log("Imported {$result['created']} members from {$upload['name']}");

        return [...$result, 'fileName' => $upload['name']];
    }

    /**
     * Delete the waiting file and forget it.
     */
    public function discard(Session $session): void
    {
        $upload = $session->pull(self::SESSION_KEY);

        if (is_array($upload) && isset($upload['path'])) {
            Storage::disk('local')->delete($upload['path']);
        }
    }

    /**
     * Guess which column holds each member field from the header names.
     *
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    private function suggest(array $headers): array
    {
        $normalised = collect($headers)->mapWithKeys(fn (string $header) => [Str::of($header)->lower()->replaceMatches('/[^a-z0-9]/', '')->value() => $header]);
        $suggested = [];

        foreach (ImportMembers::FIELDS as $field => $label) {
            $candidates = [str_replace('_', '', $field), Str::of($label)->lower()->replaceMatches('/[^a-z0-9]/', '')->value(), ...(self::ALIASES[$field] ?? [])];

            foreach ($candidates as $candidate) {
                if ($normalised->has($candidate) && ! in_array($normalised[$candidate], $suggested, true)) {
                    $suggested[$field] = $normalised[$candidate];
                    break;
                }
            }
        }

        return $suggested;
    }
}
