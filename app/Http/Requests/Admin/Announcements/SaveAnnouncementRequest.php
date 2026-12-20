<?php

namespace App\Http\Requests\Admin\Announcements;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\ParishSetting;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the announcement form. Dates and times are entered in the
 * parish time zone and handed to the action in UTC.
 */
class SaveAnnouncementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $announcement = $this->announcement();

        return $announcement !== null
            ? $this->user()->can('update', $announcement)
            : $this->user()->can('create', Announcement::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', Rule::enum(AnnouncementAudience::class)],
            'society_id' => ['exclude_unless:audience,society', 'required', 'integer', Rule::exists('societies', 'id')->withoutTrashed()],
            'community_id' => ['exclude_unless:audience,community', 'required', 'integer', Rule::exists('communities', 'id')],
            'priority' => ['required', Rule::enum(AnnouncementPriority::class)],
            'is_pinned' => ['boolean'],
            'email_members' => ['boolean'],
            'timing' => ['required', Rule::in(['draft', 'now', 'schedule'])],
            'publish_on' => ['exclude_unless:timing,schedule', 'required', 'date_format:Y-m-d'],
            'publish_time' => ['exclude_unless:timing,schedule', 'required', 'date_format:H:i'],
            'show_until' => ['nullable', 'date_format:Y-m-d'],
            'attachments' => ['array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'removed_attachments' => ['array'],
            'removed_attachments.*' => ['uuid'],
        ];
    }

    /**
     * Check the times against each other and the number of attachments.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $data = $this->details();

                if ($this->input('timing') === 'schedule' && ! $data['publish_at']?->isFuture()) {
                    $validator->errors()->add('publish_time', __('Choose a time in the future, or publish it now.'));
                }

                if ($data['publish_at'] !== null && $data['expires_at'] !== null && $data['expires_at']->lte($data['publish_at'])) {
                    $validator->errors()->add('show_until', __('The last day cannot be before it is published.'));
                }

                $kept = $this->announcement()?->getMedia('attachments')->whereNotIn('uuid', $this->removedAttachments())->count() ?? 0;

                if ($kept + count($this->attachments()) > Announcement::MAX_ATTACHMENTS) {
                    $validator->errors()->add('attachments', __('An announcement can have at most :count files.', ['count' => Announcement::MAX_ATTACHMENTS]));
                }
            },
        ];
    }

    /**
     * Get the announcement as the SaveAnnouncement action takes it.
     *
     * An announcement that is already out keeps the time it was published.
     * It is shown until the end of its last day.
     *
     * @return array{title: string, body: string, audience: AnnouncementAudience, society_id: int|null, community_id: int|null, priority: AnnouncementPriority, is_pinned: bool, publish_at: CarbonImmutable|null, expires_at: CarbonImmutable|null, email_members: bool}
     */
    public function details(): array
    {
        $timezone = ParishSetting::current()->timezone;
        $audience = AnnouncementAudience::from((string) $this->input('audience'));
        $publishedAt = $this->announcement()?->publish_at;

        return [
            'title' => (string) $this->input('title'),
            'body' => (string) $this->input('body'),
            'audience' => $audience,
            'society_id' => $audience === AnnouncementAudience::Society ? $this->integer('society_id') : null,
            'community_id' => $audience === AnnouncementAudience::Community ? $this->integer('community_id') : null,
            'priority' => AnnouncementPriority::from((string) $this->input('priority')),
            'is_pinned' => $this->boolean('is_pinned'),
            'publish_at' => match ($this->input('timing')) {
                'now' => $publishedAt?->isPast() ? $publishedAt : CarbonImmutable::now(),
                'schedule' => CarbonImmutable::parse("{$this->input('publish_on')} {$this->input('publish_time')}", $timezone)->utc(),
                default => null,
            },
            'expires_at' => $this->filled('show_until')
                ? CarbonImmutable::parse((string) $this->input('show_until'), $timezone)->addDay()->startOfDay()->utc()
                : null,
            'email_members' => $this->boolean('email_members'),
        ];
    }

    /**
     * Get the files to add.
     *
     * @return array<int, UploadedFile>
     */
    public function attachments(): array
    {
        return array_values($this->file('attachments') ?? []);
    }

    /**
     * Get the uuids of the attachments to remove.
     *
     * @return array<int, string>
     */
    public function removedAttachments(): array
    {
        return array_values((array) $this->input('removed_attachments', []));
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => 'text',
            'society_id' => 'society',
            'community_id' => 'community',
            'publish_on' => 'publish date',
            'publish_time' => 'publish time',
            'show_until' => 'last day',
            'attachments.*' => 'attachment',
        ];
    }

    /**
     * Get the announcement being changed, if it is not a new one.
     */
    private function announcement(): ?Announcement
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement ? $announcement : null;
    }
}
