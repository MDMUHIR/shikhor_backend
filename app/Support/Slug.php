<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    /**
     * A slug for $text that no other row of $model uses yet: "name", "name-2", "name-3"…
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    public static function unique(string $model, string $text, string $fallback, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($text) ?: $fallback;
        $slug = $base;
        $i = 2;

        while ($model::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
