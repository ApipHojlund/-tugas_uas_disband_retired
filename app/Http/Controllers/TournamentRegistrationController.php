<?php

namespace App\Http\Controllers;

use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TournamentRegistrationController extends Controller
{
    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        $team = $request->user()->team;
        abort_unless($team, 422, 'Buat profil tim sebelum mendaftar turnamen.');
        abort_unless($tournament->approval_status === 'approved', 422, 'Turnamen belum disetujui admin.');
        abort_unless($tournament->status !== 'completed', 422, 'Turnamen yang sudah selesai tidak menerima pendaftaran.');
        abort_unless($team->sport_type === $tournament->sport_type, 422, 'Cabang olahraga tim tidak sesuai dengan turnamen.');

        if ($tournament->require_licensed_team && $team->license_status !== 'licensed') {
            return back()->withErrors(['registration' => 'Turnamen ini hanya menerima tim berlisensi.'])->withInput();
        }

        DB::transaction(function () use ($team, $tournament): void {
            $registration = $tournament->registrations()
                ->where('team_id', $team->id)
                ->lockForUpdate()
                ->first();

            if ($registration && in_array($registration->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages(['registration' => 'Tim sudah memiliki pendaftaran yang sedang diproses atau disetujui.']);
            }

            $attributes = [
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_note' => null,
            ];
            if ($registration) {
                $registration->update($attributes);
            } else {
                $tournament->registrations()->create($attributes + ['team_id' => $team->id]);
            }
        });

        $reviewer = $tournament->organizer_id ? 'broadcaster' : 'admin';

        return back()->with('status', "Pendaftaran tim dikirim untuk persetujuan {$reviewer}.");
    }
}
