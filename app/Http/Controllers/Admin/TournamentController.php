<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TournamentController extends Controller
{
    public function index(): View
    {
        return view('admin.tournaments.index', [
            'tournaments' => Tournament::with(['organizer', 'registrations.team'])
                ->withCount('registrations')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.tournaments.form', [
            'tournament' => new Tournament,
            'organizers' => $this->organizers(),
            'broadcasters' => $this->broadcasters(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $broadcasterIds = $data['broadcaster_ids'] ?? [];
        unset($data['broadcaster_ids']);
        $data['organizer_id'] ??= $request->user()->id;

        $tournament = Tournament::create($data);
        $this->syncBroadcasters($tournament, $broadcasterIds, $request->user()->id);

        return redirect()->route('admin.tournaments.index')->with('status', 'Turnamen berhasil dibuat.');
    }

    public function edit(Tournament $tournament): View
    {
        $tournament->load('broadcasters');

        return view('admin.tournaments.form', [
            'tournament' => $tournament,
            'organizers' => $this->organizers(),
            'broadcasters' => $this->broadcasters(),
        ]);
    }

    public function update(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data['require_licensed_team'] && $tournament->registrations()
            ->where('status', 'approved')
            ->whereHas('team', fn ($query) => $query->where('license_status', '!=', 'licensed'))
            ->exists()) {
            return back()->withErrors([
                'require_licensed_team' => 'Ada peserta yang disetujui tetapi belum berlisensi; tinjau pendaftaran tersebut lebih dahulu.',
            ])->withInput();
        }
        $data['slug'] = $this->uniqueSlug($data['name'], $tournament->id);
        $broadcasterIds = $data['broadcaster_ids'] ?? [];
        unset($data['broadcaster_ids']);
        $data['organizer_id'] ??= $tournament->organizer_id ?? $request->user()->id;
        $tournament->update($data);
        $this->syncBroadcasters($tournament, $broadcasterIds, $request->user()->id);

        return redirect()->route('admin.tournaments.index')->with('status', 'Turnamen berhasil diperbarui.');
    }

    public function destroy(Tournament $tournament): RedirectResponse
    {
        $tournament->delete();

        return back()->with('status', 'Turnamen berhasil dihapus.');
    }

    public function approve(Tournament $tournament): RedirectResponse
    {
        abort_unless($tournament->approval_status === 'pending', 422, 'Pengajuan kompetisi ini tidak menunggu persetujuan.');
        $tournament->update(['approval_status' => 'approved']);

        return back()->with('status', 'Pengajuan kompetisi disetujui. Coach sekarang dapat mendaftarkan tim.');
    }

    public function reject(Tournament $tournament): RedirectResponse
    {
        abort_unless($tournament->approval_status === 'pending', 422, 'Pengajuan kompetisi ini tidak menunggu persetujuan.');
        $tournament->update(['approval_status' => 'rejected']);

        return back()->with('status', 'Pengajuan kompetisi ditolak.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sport_type' => ['required', 'in:futsal,football'],
            'format' => ['required', 'in:league,knockout'],
            'organizer_id' => ['nullable', 'integer', 'exists:users,id'],
            'broadcaster_ids' => ['sometimes', 'array'],
            'broadcaster_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', 'broadcaster'),
            ],
            'require_licensed_team' => ['sometimes', 'boolean'],
            'status' => ['required', 'in:upcoming,ongoing,completed'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]) + ['require_licensed_team' => $request->boolean('require_licensed_team')];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'turnamen';
        $slug = $base;
        $suffix = 1;
        while (Tournament::where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function organizers(): Collection
    {
        return User::query()->orderBy('name')->get();
    }

    private function broadcasters(): Collection
    {
        return User::query()
            ->where('role', 'broadcaster')
            ->whereKeyNot(auth()->id())
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<int, int|string>  $broadcasterIds
     */
    private function syncBroadcasters(Tournament $tournament, array $broadcasterIds, int $assignedBy): void
    {
        $tournament->broadcasters()->syncWithPivotValues(
            $broadcasterIds,
            ['assigned_by' => $assignedBy],
        );
    }
}
