<?php

namespace App\Services;

use App\Models\Bag;

class BagRepository
{
    public static function all(): array
    {
        return Bag::orderBy('weight_kg', 'desc')
            ->get()
            ->map(function ($bag) {
                return [
                    'id'     => $bag->id,
                    'name'   => $bag->name,
                    'weight' => (int) $bag->weight_kg,
                    'price'  => (float) $bag->price,
                ];
            })
            ->toArray();
    }
}
