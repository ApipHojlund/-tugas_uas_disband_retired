<?php

namespace App\Http\Controllers;

use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function create(Request $request): View
    {
        $team = $request->user()->team;
        abort_unless($team, 404);
        Gate::authorize('managePlayers', $team);

        return view('coach.players.form', ['team' => $team, 'player' => new Player]);
    }

    public function edit(Player $player): View
    {
        Gate::authorize('managePlayers', $player->team);

        return view('coach.players.form', ['team' => $player->team, 'player' => $player]);
    }

    public function store(Request $request): RedirectResponse
    {
        $team = $request->user()->team;
        abort_unless($team, 404);
        Gate::authorize('managePlayers', $team);
        $data = $this->validated($request);

        if ($request->hasFile('identity_document')) {
            $data['identity_document_path'] = $request->file('identity_document')->store('players/documents');
        }
        unset($data['identity_document']);

        $team->players()->create($data);

        return redirect()->route('coach.dashboard')->with('status', 'Pemain berhasil ditambahkan.');
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        Gate::authorize('managePlayers', $player->team);
        $data = $this->validated($request);

        if ($request->hasFile('identity_document')) {
            $newPath = $request->file('identity_document')->store('players/documents');
            if ($player->identity_document_path) {
                Storage::delete($player->identity_document_path);
            }
            $data['identity_document_path'] = $newPath;
        }
        unset($data['identity_document']);

        $player->update($data);

        return redirect()->route('coach.dashboard')->with('status', 'Data pemain berhasil diperbarui.');
    }

    public function destroy(Player $player): RedirectResponse
    {
        Gate::authorize('managePlayers', $player->team);
        if ($player->identity_document_path) {
            Storage::delete($player->identity_document_path);
        }
        $player->delete();

        return redirect()->route('coach.dashboard')->with('status', 'Pemain berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'jersey_number' => ['required', 'integer', 'between:0,999'],
            'position' => ['required', 'string', 'max:80'],
            'birth_date' => ['required', 'date', 'before:today'],
            'identity_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
    }
}
