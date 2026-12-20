<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $query = trim($validated['q'] ?? '');

        $teams = collect();
        $players = collect();
        $users = collect();

        if ($query !== '') {
            $pattern = '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $teams = Team::query()
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orderBy('name')
                ->limit(12)
                ->get();
            $players = Player::query()
                ->with('team:id,name')
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orderBy('name')
                ->limit(12)
                ->get();
            $users = User::query()
                ->with('team:id,user_id,name')
                ->where('role', 'coach')
                ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                ->orderBy('name')
                ->limit(12)
                ->get();
        }

        return view('public.search', compact('query', 'teams', 'players', 'users'));
    }
}
