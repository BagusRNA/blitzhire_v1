<?php

namespace Tests\Feature;

use App\Mail\ApplicationAcceptedMail;
use App\Mail\InterviewResultMail;
use App\Mail\InterviewScheduledMail;
use App\Mail\ResetPasswordOtpMail;
use App\Mail\ScreeningResultMail;
use App\Models\HRD;
use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\PasswordResetOtp;
use App\Models\Pelamar;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmailNotificationsTest extends TestCase
{
    use DatabaseMigrations;

    private HRD $hrd;
    private Pelamar $pelamar;
    private Lowongan $lowongan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrd = HRD::create([
            'nama_pengguna' => 'hrd_tester',
            'email'         => 'hrd-test@blitzhire.test',
            'kata_sandi'    => Hash::make('password123'),
        ]);

        $this->pelamar = Pelamar::create([
            'nama_lengkap'        => 'Budi Santoso',
            'email'               => 'budi@example.test',
            'kata_sandi'          => Hash::make('password123'),
            'nomor_hp'            => '081234567890',
            'alamat'              => 'Jakarta',
            'pendidikan_terakhir' => 'S1 Informatika',
        ]);

        $this->lowongan = Lowongan::create([
            'id_hrd'          => $this->hrd->id_hrd,
            'posisi'          => 'Backend Engineer',
            'departemen'      => 'Engineering',
            'deskripsi'       => 'Membangun API Laravel.',
            'kualifikasi'     => 'PHP, Laravel',
            'lokasi'          => 'Jakarta',
            'tipe_pekerjaan'  => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'tanggal_buka'    => now()->toDateString(),
            'tanggal_tutup'   => now()->addDays(30)->toDateString(),
            'gaji_min'        => 8000000,
            'gaji_max'        => 12000000,
        ]);
    }

    private function createLamaran(string $status = 'Screening'): Lamaran
    {
        return Lamaran::create([
            'id_pelamar'      => $this->pelamar->id_pelamar,
            'id_lowongan'     => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => now()->toDateString(),
            'status_lamaran'  => $status,
            'skor_kecocokan'  => 85,
        ]);
    }

    public function test_otp_hardcoded_123456_cannot_bypass_verification(): void
    {
        Mail::fake();

        $this->post('/forgot-password', ['email' => $this->pelamar->email]);

        $record = PasswordResetOtp::where('email', $this->pelamar->email)->first();
        $this->assertNotNull($record);
        $this->assertNotEquals('123456', $record->otp_hash);

        $response = $this->post('/forgot-password/verify-otp', ['kode' => '123456']);
        $response->assertSessionHasErrors(['kode' => 'Kode OTP tidak valid!']);
    }

    public function test_otp_expired_and_reset_without_verification_are_blocked(): void
    {
        PasswordResetOtp::create([
            'email'        => $this->pelamar->email,
            'role'         => 'pelamar',
            'otp_hash'     => Hash::make('777888'),
            'expires_at'   => now()->subMinute(),
            'attempts'     => 0,
            'last_sent_at' => now()->subMinutes(11),
        ]);

        session(['reset_step' => 'otp', 'reset_email' => $this->pelamar->email]);
        $this->post('/forgot-password/verify-otp', ['kode' => '777888'])
            ->assertSessionHasErrors('kode');

        $bypass = $this->post('/forgot-password/reset', [
            'kata_sandi_baru'       => 'baru1234',
            'konfirmasi_kata_sandi' => 'baru1234',
        ]);
        $bypass->assertRedirect(route('password.request'));
    }

    public function test_otp_email_renders_properly(): void
    {
        $url = 'http://localhost:8000/forgot-password/verify-link?email=budi%40example.test&signature=abc';
        $mail = new ResetPasswordOtpMail('904215', 'Budi Santoso', 10, $url);
        $mail->assertSeeInHtml('904215');
        $mail->assertSeeInHtml('Budi Santoso');
        $mail->assertSeeInHtml('10 menit');
        $mail->assertSeeInHtml('Masukkan Kode OTP');
        $mail->assertSeeInHtml('verify-link');
    }

    public function test_otp_signed_link_opens_otp_step_and_rejects_invalid_signature(): void
    {
        Mail::fake();

        $this->post('/forgot-password', ['email' => $this->pelamar->email]);

        $capturedUrl = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$capturedUrl) {
            $capturedUrl = $mail->otpUrl;
            return $mail->hasTo($this->pelamar->email) && str_contains($mail->otpUrl, '/forgot-password/verify-link');
        });

        // Clear session to simulate opening link from a fresh tab/browser
        session()->flush();

        $this->get($capturedUrl)
            ->assertRedirect(route('password.request'));

        $this->assertEquals('otp', session('reset_step'));
        $this->assertEquals($this->pelamar->email, session('reset_email'));
        $this->assertFalse(session('otp_verified'));

        // Tampered link must be rejected
        session()->flush();
        $this->get(route('password.otpLink', ['email' => $this->pelamar->email, 'signature' => 'invalid']))
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_screening_passed_and_interview_scheduled_emails_sent_on_jadwalkan(): void
    {
        Mail::fake();
        $lamaran = $this->createLamaran('Screening');

        $response = $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.jadwalkan', $lamaran->id_lamaran), [
                'tanggal_wawancara' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'format_wawancara'  => 'Online',
                'link_meeting'      => 'https://meet.google.com/abc-defg-hij',
                'interviewer'       => 'Rina HRD',
            ]);

        $response->assertRedirect(route('hrd.manajemen-kandidat'));

        Mail::assertSent(ScreeningResultMail::class, function (ScreeningResultMail $mail) {
            return $mail->hasTo('budi@example.test') && $mail->passed === true && $mail->skipInterview === false;
        });

        Mail::assertSent(InterviewScheduledMail::class, function (InterviewScheduledMail $mail) {
            $mail->assertSeeInHtml('https://meet.google.com/abc-defg-hij');
            $mail->assertSeeInHtml('Rina HRD');
            return $mail->hasTo('budi@example.test') && $mail->mode === 'baru';
        });
    }

    public function test_screening_failed_email_sent_when_rejected_from_screening(): void
    {
        Mail::fake();
        $lamaran = $this->createLamaran('Screening');

        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.tolak', $lamaran->id_lamaran), []);

        Mail::assertSent(ScreeningResultMail::class, function (ScreeningResultMail $mail) {
            $mail->assertSeeInHtml('Tidak Lolos Tahap Screening');
            $mail->assertSeeInHtml('Surat Pemberitahuan (PDF)');
            return $mail->hasTo('budi@example.test')
                && $mail->passed === false
                && count($mail->attachments()) === 1;
        });
        Mail::assertNotSent(InterviewResultMail::class);
    }

    public function test_interview_reschedule_and_reject_reschedule_emails_sent(): void
    {
        Mail::fake();
        $lamaran = $this->createLamaran('Wawancara');
        JadwalWawancara::create([
            'id_lamaran'        => $lamaran->id_lamaran,
            'tanggal_wawancara' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'lokasi'            => '-',
            'interviewer'       => 'Rina HRD',
            'status_wawancara'  => 'Ditunda',
            'format_wawancara'  => 'Online',
            'link_meeting'      => 'https://meet.google.com/old-link',
        ]);

        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.reschedule_reject', $lamaran->id_lamaran), [
                'alasan_penolakan' => 'Interviewer hanya tersedia di slot awal.',
            ]);

        Mail::assertSent(InterviewScheduledMail::class, function (InterviewScheduledMail $mail) {
            if ($mail->mode !== 'tolak_jadwal_ulang') {
                return false;
            }
            $mail->assertSeeInHtml('Interviewer hanya tersedia di slot awal.');
            return $mail->hasTo('budi@example.test');
        });

        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.reschedule', $lamaran->id_lamaran), [
                'tanggal_wawancara' => now()->addDays(4)->format('Y-m-d H:i:s'),
                'format_wawancara'  => 'Online',
                'link_meeting'      => 'https://meet.google.com/new-link',
                'interviewer'       => 'Rina HRD',
                'alasan_hrd'        => 'Slot baru disetujui.',
            ]);

        Mail::assertSent(InterviewScheduledMail::class, function (InterviewScheduledMail $mail) {
            if ($mail->mode !== 'jadwal_ulang') {
                return false;
            }
            $mail->assertSeeInHtml('https://meet.google.com/new-link');
            return $mail->hasTo('budi@example.test');
        });
    }

    public function test_interview_passed_and_failed_emails_sent(): void
    {
        Mail::fake();

        $lamaranPass = $this->createLamaran('Wawancara');
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.lanjut_penawaran', $lamaranPass->id_lamaran), [
                'catatan' => 'Komunikasi dan skill teknis sangat baik.',
            ]);

        Mail::assertSent(InterviewResultMail::class, function (InterviewResultMail $mail) {
            if ($mail->passed !== true) {
                return false;
            }
            $mail->assertSeeInHtml('Komunikasi dan skill teknis sangat baik.');
            return $mail->hasTo('budi@example.test');
        });

        $lamaranFail = $this->createLamaran('Wawancara');
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.tolak', $lamaranFail->id_lamaran), []);

        Mail::assertSent(InterviewResultMail::class, function (InterviewResultMail $mail) {
            if ($mail->passed !== false) {
                return false;
            }
            $mail->assertSeeInHtml('Tidak Lolos Tahap Wawancara');
            $mail->assertSeeInHtml('Surat Pemberitahuan (PDF)');
            return $mail->hasTo('budi@example.test')
                && count($mail->attachments()) === 1;
        });
    }

    public function test_accepted_email_attaches_generated_sk_pdf_and_upload_sk_sends_updated_pdf(): void
    {
        Mail::fake();
        Storage::fake('local');

        $lamaran = $this->createLamaran('Pending');

        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.terima', $lamaran->id_lamaran));

        Mail::assertSent(ApplicationAcceptedMail::class, function (ApplicationAcceptedMail $mail) use ($lamaran) {
            if ($mail->isSkUpdate !== false) {
                return false;
            }
            $attachments = $mail->attachments();
            $mail->assertSeeInHtml('Buka Dashboard');
            $mail->assertDontSeeInHtml('Unduh Surat Keputusan (PDF)');
            $mail->assertDontSeeInHtml(route('pelamar.applications.download_sk', $lamaran->id_lamaran));
            return $mail->hasTo('budi@example.test')
                && count($attachments) === 1;
        });

        $fakePdf = UploadedFile::fake()->create('sk_resmi.pdf', 120, 'application/pdf');
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.upload_sk', $lamaran->id_lamaran), [
                'file_sk' => $fakePdf,
            ]);

        Mail::assertSent(ApplicationAcceptedMail::class, function (ApplicationAcceptedMail $mail) {
            return $mail->hasTo('budi@example.test')
                && $mail->isSkUpdate === true
                && count($mail->attachments()) === 1;
        });
    }

    public function test_inline_interview_note_can_be_saved_updated_and_preserves_system_tags(): void
    {
        $lamaran = $this->createLamaran('Wawancara');
        $jadwal = JadwalWawancara::create([
            'id_lamaran'        => $lamaran->id_lamaran,
            'tanggal_wawancara' => now()->addDays(1)->format('Y-m-d H:i:s'),
            'lokasi'            => '-',
            'interviewer'       => 'HRD Demo',
            'status_wawancara'  => 'Terjadwal',
            'format_wawancara'  => 'Online',
            'link_meeting'      => 'https://meet.google.com/demo',
            'catatan'           => '[Pelamar]: Telah mengonfirmasi kehadiran wawancara.',
        ]);

        // Empty note is rejected
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.save_catatan_wawancara', $lamaran->id_lamaran), [
                'catatan' => '   ',
            ])
            ->assertSessionHasErrors('catatan');

        // System confirmation tag alone does not count as saved HRD note
        $this->actingAs($this->hrd, 'hrd')
            ->get(route('hrd.kandidat.status_wawancara', $lamaran->id_lamaran))
            ->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('HRD/Kandidat/StatusWawancara')
                ->where('catatanWawancara', '')
            );

        // Save note
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.save_catatan_wawancara', $lamaran->id_lamaran), [
                'catatan' => 'Komunikasi baik, perlu cek pengalaman API.',
            ])
            ->assertRedirect(route('hrd.kandidat.status_wawancara', $lamaran->id_lamaran))
            ->assertSessionHas('success', 'Catatan wawancara berhasil disimpan.');

        $jadwal->refresh();
        $this->assertStringContainsString('[Pelamar]: Telah mengonfirmasi kehadiran wawancara.', $jadwal->catatan);
        $this->assertEquals('Komunikasi baik, perlu cek pengalaman API.', JadwalWawancara::extractHrdNote($jadwal->catatan));

        // Update note
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.save_catatan_wawancara', $lamaran->id_lamaran), [
                'catatan' => 'Sangat menguasai Laravel & REST API.',
            ])
            ->assertRedirect(route('hrd.kandidat.status_wawancara', $lamaran->id_lamaran))
            ->assertSessionHas('success', 'Catatan wawancara berhasil diperbarui.');

        $jadwal->refresh();
        $this->assertStringContainsString('[Pelamar]: Telah mengonfirmasi kehadiran wawancara.', $jadwal->catatan);
        $this->assertEquals('Sangat menguasai Laravel & REST API.', JadwalWawancara::extractHrdNote($jadwal->catatan));
        $this->assertStringNotContainsString('perlu cek pengalaman API', $jadwal->catatan);

        // Legacy hasil-wawancara route redirects to single-page status-wawancara
        $this->actingAs($this->hrd, 'hrd')
            ->get(route('hrd.kandidat.hasil_wawancara', $lamaran->id_lamaran))
            ->assertRedirect(route('hrd.kandidat.status_wawancara', [
                'id_lamaran' => $lamaran->id_lamaran,
                'open_note'  => 1,
            ]));
    }
}
