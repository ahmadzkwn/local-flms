<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A league rule was broken (league full, invalid code, locked after fixtures...).
 * Laravel renders it as a redirect back with a flash error instead of a 500 page.
 */
class LeagueActionException extends RuntimeException implements ShouldntReport
{
    public function render(Request $request): RedirectResponse
    {
        return back()->withInput()->with('error', $this->getMessage());
    }
}
