<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->role) {
            'admin' => 'admin.dashboard',
            'broadcaster' => 'broadcaster.dashboard',
            'coach' => 'coach.dashboard',
            default => 'home',
        });
    }
}
