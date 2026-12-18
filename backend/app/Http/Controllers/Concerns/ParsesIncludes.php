<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Lets clients ask for related models with `?include=a,b.c`.
 */
trait ParsesIncludes
{
    /**
     * @return array<int, string>
     */
    protected function includes(Request $request): array
    {
        return array_filter(explode(',', (string) $request->query('include')));
    }
}
