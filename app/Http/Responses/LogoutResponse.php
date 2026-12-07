<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/**
 * After sign-out: drop the browser history's key, so Back can't show an
 * earlier page's data, and go straight to the login page.
 */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): RedirectResponse
    {
        Inertia::clearHistory();

        return to_route('login');
    }
}
