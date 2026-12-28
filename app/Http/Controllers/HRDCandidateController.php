<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\JadwalWawancara;
use App\Models\Penawaran;
use App\Services\ApplicationNotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HRDCandidateController extends Controller
{
    /**
     * Display a listing of candidates for a specific job posting.
     */
    public function index($id_lowongan)
    {
        $kandidat = Lamaran::with(['pelamar', 'dokumen', 'wawancara', 'penawaran'])
            ->where('id_lowongan', $id_lowongan)
            ->get();

        return Inertia::render('HRD/Kandidat/Index', [
            'kandidat' => $kandidat,
            'id_lowongan' => $id_lowongan
        ]);
    }

    /**
     * Update Candidate Application Status (e.g., Screening -> Interview).
     */
    public function updateStatus(Request $request, $id_lamaran)
    {
        $request->validate([
            'status_lamaran' => 'required|string|max:30'
        ]);

        $lamaran = Lamaran::with(['pelamar', 'lowongan', 'dokumen'])->findOrFail($id_lamaran);
        $previousStatus = strtolower(trim((string) $lamaran->status_lamaran));
        $requestedStatus = $request->status_lamaran;
        $newStatus = strtolower(trim((string) $requestedStatus));

        if ($lamaran->lowongan?->isInternship() && in_array($newStatus, ['penawaran', 'offer'], true)) {
            $requestedStatus = 'Pending';
            $newStatus = 'pending';
        }

        $lamaran->update(['status_lamaran' => $requestedStatus]);

        if ($previousStatus !== $newStatus) {
            $notifier = app(ApplicationNotificationService::class);
            if ($previousStatus === 'screening' && in_array($newStatus, ['wawancara', 'interview'], true)) {
                $notifier->sendScreeningResult($lamaran, true, false);
            } elseif ($previousStatus === 'screening' && in_array($newStatus, ['penawaran', 'offer', 'pending'], true)) {
                $notifier->sendScreeningResult($lamaran, true, true);
            } elseif ($previousStatus === 'screening' && $newStatus === 'ditolak') {
                $notifier->sendScreeningResult($lamaran, false);
            } elseif (in_array($previousStatus, ['wawancara', 'interview'], true) && in_array($newStatus, ['penawaran', 'offer', 'pending'], true)) {
                $notifier->sendInterviewResult($lamaran, true);
            } elseif ($newStatus === 'ditolak') {
                $notifier->sendInterviewResult($lamaran, false);
            } elseif ($newStatus === 'diterima') {
                $notifier->sendAcceptedWithSk($lamaran, false);
            }
        }

        return back()->with('success', 'Candidate status updated.');
    }

    /**
     * Schedule an Interview for the candidate.
     */
    public function scheduleInterview(Request $request, $id_lamaran)
    {
        $request->validate([
            'tanggal_wawancara' => ['required', 'date', 'regex:/\d{2}:\d{2}/'],
            'lokasi'            => 'nullable|string|max:150',
            'interviewer'       => 'required|string|max:100',
            'format_wawancara'  => 'required|in:Online',
            'link_meeting'      => 'required|string|max:225',
            'catatan'           => 'nullable|string',
        ], [
            'tanggal_wawancara.required' => 'Tanggal dan waktu wawancara wajib diisi.',
            'tanggal_wawancara.regex'    => 'Waktu wawancara wajib diisi lengkap (tanggal & jam).',
            'link_meeting.required'      => 'Link wawancara wajib diisi.',
            'interviewer.required'       => 'Nama pewawancara wajib diisi.',
        ]);

        $jadwal = JadwalWawancara::create([
            'id_lamaran'        => $id_lamaran,
            'tanggal_wawancara' => $request->tanggal_wawancara,
            'lokasi'            => $request->lokasi ?? '-',
            'interviewer'       => trim((string) $request->interviewer),
            'status_wawancara'  => 'Terjadwal',
            'format_wawancara'  => $request->format_wawancara,
            'link_meeting'      => trim((string) $request->link_meeting),
            'catatan'           => $request->catatan,
        ]);

        // Auto-update status lamaran → Wawancara
        $lamaran = Lamaran::with(['pelamar', 'lowongan'])->findOrFail($id_lamaran);
        $wasScreening = strtolower(trim((string) $lamaran->status_lamaran)) === 'screening';
        $lamaran->update(['status_lamaran' => 'Wawancara']);

        // Kirim notifikasi email (sinkron via SMTP)
        $notifier = app(ApplicationNotificationService::class);
        if ($wasScreening) {
            $notifier->sendScreeningResult($lamaran, true, false);
        }
        $notifier->sendInterviewScheduled($lamaran, $jadwal, 'baru', $request->catatan);

        return redirect()->route('hrd.kandidat.status_wawancara', $id_lamaran)
            ->with('success', 'Jadwal wawancara telah dibuat.');
    }

    /**
     * Send a Job Offer to the candidate.
     */
    public function sendOffer(Request $request, $id_lamaran)
    {
        $request->validate([
            'nominal_gaji' => 'required|numeric|min:0',
            'posisi_kerja' => 'required|string|max:100',
            'lokasi_kerja' => 'required|string|max:100'
        ]);

        $lamaran = Lamaran::with(['pelamar', 'lowongan', 'penawaran'])->findOrFail($id_lamaran);
        if ($lamaran->lowongan?->isInternship()) {
            $msg = 'Lowongan Internship/PKL tidak memiliki tahap penawaran gaji. Lanjutkan kandidat langsung ke Status Kandidat.';
            return back()
                ->withErrors(['offer' => $msg])
                ->with('error', $msg);
        }
        $latestOffer = $lamaran->penawaran->last();

        if ($latestOffer && strtolower(trim((string) $latestOffer->status_penawaran)) === 'menunggu') {
            $msg = 'Penawaran masih berstatus Menunggu respon kandidat dan belum dapat diperbarui.';
            return back()
                ->withErrors(['offer' => $msg])
                ->with('error', $msg);
        }

        $penawaran = Penawaran::create([
            'id_lamaran' => $id_lamaran,
            'nominal_gaji' => $request->nominal_gaji,
            'posisi_kerja' => $request->posisi_kerja,
            'lokasi_kerja' => $request->lokasi_kerja,
            'status_penawaran' => 'Menunggu',
            'tanggal_penawaran' => now()->toDateString()
        ]);

        // Auto-update candidate status
        $lamaran->update(['status_lamaran' => 'Offer']);

        // Send Email Notification
        try {
            if ($lamaran->pelamar) {
                $lamaran->pelamar->notify(new \App\Notifications\JobOfferNotification($penawaran));
            }
        } catch (\Throwable $e) {
            // Silently ignore if mail driver is not sending
        }

        return redirect()->route('hrd.manajemen-kandidat')->with('success', 'Penawaran berhasil diajukan!');
    }
}
