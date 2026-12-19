<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A referee booking rule was broken (already booked, request no longer pending...).
 * Rendered as a redirect back with a flash error instead of a 500 page.
 */
class RefereeActionException extends RuntimeException implements ShouldntReport
{
    public function render(Request $request): RedirectResponse
    {
        return back()->withInput()->with('error', $this->getMessage());
    }
}
