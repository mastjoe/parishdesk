<?php

namespace App\Actions\Societies;

use App\Models\Society;
use Illuminate\Support\Facades\DB;

/**
 * Adds societies with their usual offices, and changes them.
 */
class SaveSociety
{
    /**
     * Add a society, with the offices most societies have.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Society
    {
        return DB::transaction(function () use ($data): Society {
            $society = Society::query()->create($data);

            foreach (Society::DEFAULT_POSITIONS as $order => $title) {
                $society->positions()->create(['title' => $title, 'sort_order' => $order]);
            }

            return $society;
        });
    }

    /**
     * Change a society's details.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Society $society, array $data): Society
    {
        $society->update($data);

        return $society;
    }
}
