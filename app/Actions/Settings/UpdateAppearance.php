<?php

namespace App\Actions\Settings;

use App\Models\ParishSetting;
use Illuminate\Http\UploadedFile;

/**
 * Saves the parish theme and logo.
 */
class UpdateAppearance
{
    /**
     * Save the theme, and replace or remove the logo. A missing custom
     * colour keeps the one already saved.
     */
    public function handle(string $theme, ?string $customColor = null, ?UploadedFile $logo = null, bool $removeLogo = false): void
    {
        $settings = ParishSetting::current();

        $settings->update([
            'theme' => $theme,
            'custom_color' => $customColor !== null ? strtolower($customColor) : $settings->custom_color,
        ]);

        if ($logo !== null) {
            $settings->addMedia($logo)->toMediaCollection('logo');
        } elseif ($removeLogo) {
            $settings->clearMediaCollection('logo');
        }

        ParishSetting::flushCache();
    }
}
