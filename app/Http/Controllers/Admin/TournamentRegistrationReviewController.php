<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TournamentRegistration;
use App\Services\StandingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TournamentRegistrationReviewController extends Controller
{
    public function approve(
        TournamentRegistration $registration,
        Request $request,
        StandingCalculatorService $calculator,
    ): RedirectResponse {
        abort_unless(
            ! $registration->tournament->require_licensed_team || $registration->team->license_status === 'licensed',
            422,
            'Tim harus berlisensi untuk mengikuti turnamen ini.',
        );

        DB::transaction(function () use ($registration, $request, $calculator): void {
            $registration->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
            $calculator->recalculate($registration->tournament);
        });

        return back()->with('status', 'Pendaftaran tim disetujui.');
    }

    public function reject(
        TournamentRegistration $registration,
        Request $request,
        StandingCalculatorService $calculator,
    ): RedirectResponse {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($registration, $request, $data, $calculator): void {
            $registration->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
            ]);
            $calculator->recalculate($registration->tournament);
        });

        return back()->with('status', 'Pendaftaran tim ditolak.');
    }
}
