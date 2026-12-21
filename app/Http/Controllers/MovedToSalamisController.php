<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends an old address (before the game menu) to the same page under
 * /salamis, keeping the query string so teacher recovery links (?key=...)
 * still work.
 */
class MovedToSalamisController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect('/salamis'.$request->getRequestUri(), 301);
    }
}
