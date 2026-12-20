<?php

namespace App\Http\Controllers\Broadcaster;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function create(): View
    {
        return view('broadcaster.tournaments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sport_type' => ['required', 'in:futsal,football'],
            'format' => ['required', 'in:league,knockout'],
            'require_licensed_team' => ['sometimes', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['require_licensed_team'] = $request->boolean('require_licensed_team');
        $data['status'] = 'upcoming';
        $data['approval_status'] = 'pending';

        $request->user()->organizedTournaments()->create($data);

        return redirect()->route('broadcaster.dashboard')
            ->with('status', 'Pengajuan kompetisi terkirim dan menunggu persetujuan admin.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'turnamen';
        $slug = $base;
        $suffix = 1;

        while (Tournament::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
