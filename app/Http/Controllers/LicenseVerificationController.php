<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LicenseVerificationController extends Controller
{
    public function submit(Request $request): RedirectResponse
    {
        $team = $request->user()->team;
        abort_unless($team, 404);
        Gate::authorize('update', $team);
        abort_unless($team->license_status !== 'licensed', 422, 'Tim dengan lisensi aktif tidak perlu mengajukan ulang.');

        $data = $request->validate([
            'license_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $path = $data['license_document']->store('licenses', 'public');
        $oldPath = $team->license_document_path;

        DB::transaction(function () use ($team, $path): void {
            $team->update([
                'license_document_path' => $path,
                'license_status' => 'pending',
                'rejection_note' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);
        });

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('coach.dashboard')->with('status', 'Dokumen lisensi dikirim untuk ditinjau.');
    }

    public function index(): View
    {
        return view('admin.licenses.index', [
            'teams' => Team::with('coach')->where('license_status', 'pending')->orderBy('updated_at')->paginate(15),
        ]);
    }

    public function approve(Team $team, Request $request): RedirectResponse
    {
        abort_unless($team->license_status === 'pending', 422, 'Hanya pengajuan berstatus pending yang dapat disetujui.');

        $team->update([
            'license_status' => 'licensed',
            'rejection_note' => null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return back()->with('status', 'Lisensi tim disetujui.');
    }

    public function reject(Team $team, Request $request): RedirectResponse
    {
        abort_unless($team->license_status === 'pending', 422, 'Hanya pengajuan berstatus pending yang dapat ditolak.');
        $data = $request->validate(['rejection_note' => ['required', 'string', 'max:2000']]);

        $team->update([
            'license_status' => 'rejected',
            'rejection_note' => $data['rejection_note'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return back()->with('status', 'Lisensi tim ditolak.');
    }

    public function document(Team $team): StreamedResponse
    {
        abort_unless($team->license_document_path, 404);

        return Storage::disk('public')->download($team->license_document_path);
    }
}
