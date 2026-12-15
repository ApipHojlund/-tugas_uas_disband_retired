<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $role = $request->user()->role;

        return redirect()->route(match ($role) {
            'admin' => 'admin.dashboard',
            'organizer', 'broadcaster' => 'tournaments.index',
            default => 'coach.dashboard',
        });
    }
}
