<?php

namespace Tests\Feature;

use App\Mail\InterviewResultMail;
use App\Models\DokumenPelamar;
use App\Models\HRD;
use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Pelamar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Revisi28AgustusTest extends TestCase
{
    use RefreshDatabase;

    protected HRD $hrd;
    protected Pelamar $pelamar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrd = HRD::create([
            'nama_pengguna' => 'Admin HRD',
            'email' => 'adminhrd@gmail.com',
            'kata_sandi' => Hash::make('hrd12345'),
        ]);

        $this->pelamar = Pelamar::create([
            'nama_lengkap' => 'Budi PKL',
            'email' => 'budi.pkl@gmail.com',
            'kata_sandi' => Hash::make('password'),
            'nomor_hp' => '081234567890',
            'alamat' => 'Jakarta',
            'pendidikan_terakhir' => 'SMK RPL',
        ]);
    }

    public function test_internship_job_forces_zero_salary_on_store_and_update(): void
    {
        $this->actingAs($this->hrd, 'hrd')
            ->post('/hrd/lowongan', [
                'posisi' => 'PKL Backend Developer',
                'departemen' => 'Engineering',
                'lokasi' => 'Jakarta',
                'tipe_pekerjaan' => 'Internship/PKL',
                'status_lowongan' => 'Aktif',
                'gaji_min' => 2500000,
                'gaji_max' => 4000000,
                'deskripsi' => 'Membantu pengembangan API.',
            ])
            ->assertRedirect(route('hrd.kelola-job'));

        $job = Lowongan::where('posisi', 'PKL Backend Developer')->firstOrFail();
        $this->assertEquals(0, (float) $job->gaji_min);
        $this->assertEquals(0, (float) $job->gaji_max);

        $this->actingAs($this->hrd, 'hrd')
            ->put("/hrd/lowongan/{$job->id_lowongan}", [
                'posisi' => 'PKL Backend Developer',
                'departemen' => 'Engineering',
                'lokasi' => 'Jakarta',
                'tipe_pekerjaan' => 'Internship/PKL',
                'status_lowongan' => 'Aktif',
                'gaji_min' => 3000000,
                'gaji_max' => 5000000,
                'deskripsi' => 'Updated deskripsi.',
            ])
            ->assertRedirect(route('hrd.kelola-job'));

        $job->refresh();
        $this->assertEquals(0, (float) $job->gaji_min);
        $this->assertEquals(0, (float) $job->gaji_max);
    }

    public function test_internship_skips_offer_stage_after_interview_and_blocks_offer_creation(): void
    {
        Mail::fake();

        $jobPkl = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'UI/UX Intern',
            'departemen' => 'Design',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Internship/PKL',
            'status_lowongan' => 'Aktif',
            'deskripsi' => 'Magang desain UI/UX.',
            'kualifikasi' => 'Figma',
            'tanggal_buka' => now()->toDateString(),
            'tanggal_tutup' => now()->addDays(30)->toDateString(),
            'gaji_min' => 0,
            'gaji_max' => 0,
        ]);

        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $jobPkl->id_lowongan,
            'tanggal_lamaran' => now()->toDateString(),
            'status_lamaran' => 'Wawancara',
            'skor_kecocokan' => 88,
        ]);

        JadwalWawancara::create([
            'id_lamaran' => $lamaran->id_lamaran,
            'tanggal_wawancara' => now()->addDay(),
            'lokasi' => 'Google Meet',
            'interviewer' => 'Lead Designer',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
            'link_meeting' => 'https://meet.google.com/abc-defg-hij',
        ]);

        // After interview, PKL goes straight to Pending (Status Kandidat), not Penawaran
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.lanjut_penawaran', $lamaran->id_lamaran), [
                'catatan' => 'Sangat baik dalam diskusi desain.',
            ])
            ->assertRedirect(route('hrd.manajemen-kandidat'));

        $this->assertEquals('Pending', $lamaran->fresh()->status_lamaran);
        Mail::assertSent(InterviewResultMail::class, function (InterviewResultMail $mail) {
            return $mail->isInternship === true && $mail->passed === true;
        });

        // Creating an offer for PKL/Internship is blocked
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.offer', $lamaran->id_lamaran), [
                'nominal_gaji' => 2000000,
                'posisi_kerja' => 'UI/UX Intern',
                'lokasi_kerja' => 'Bandung',
            ])
            ->assertSessionHasErrors('offer');

        $this->assertDatabaseCount('penawaran', 0);

        // Skipping interview for PKL also goes straight to Pending
        $lamaranSkip = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $jobPkl->id_lowongan,
            'tanggal_lamaran' => now()->toDateString(),
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 92,
        ]);

        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.lanjut_tanpa_wawancara', $lamaranSkip->id_lamaran))
            ->assertRedirect(route('hrd.manajemen-kandidat'));

        $this->assertEquals('Pending', $lamaranSkip->fresh()->status_lamaran);
    }

    public function test_hrd_can_upload_surat_sebelum_sk_before_accepted_and_pelamar_can_download(): void
    {
        Storage::fake('local');

        $job = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'PKL QA',
            'departemen' => 'Engineering',
            'lokasi' => 'Yogyakarta',
            'tipe_pekerjaan' => 'Internship/PKL',
            'status_lowongan' => 'Aktif',
            'deskripsi' => 'Magang QA.',
            'kualifikasi' => 'Testing',
            'tanggal_buka' => now()->toDateString(),
            'tanggal_tutup' => now()->addDays(30)->toDateString(),
            'gaji_min' => 0,
            'gaji_max' => 0,
        ]);

        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $job->id_lowongan,
            'tanggal_lamaran' => now()->toDateString(),
            'status_lamaran' => 'Pending',
            'skor_kecocokan' => 85,
        ]);

        $pdf = UploadedFile::fake()->create('surat_balasan.pdf', 120, 'application/pdf');

        // Can upload BEFORE status is Diterima
        $this->actingAs($this->hrd, 'hrd')
            ->post(route('hrd.kandidat.upload_surat_sebelum_sk', $lamaran->id_lamaran), [
                'file_surat' => $pdf,
            ])
            ->assertSessionHas('success');

        $doc = DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where('jenis_dokumen', 'Surat Sebelum SK')
            ->firstOrFail();

        Storage::disk('local')->assertExists($doc->path_file);

        // Pelamar cannot delete Surat Sebelum SK
        $this->actingAs($this->pelamar, 'pelamar')
            ->delete(route('pelamar.documents.destroy', [$lamaran->id_lamaran, $doc->id_dokumen]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('dokumen_pelamar', ['id_dokumen' => $doc->id_dokumen]);

        // Pelamar can download Surat Sebelum SK
        $this->actingAs($this->pelamar, 'pelamar')
            ->get(route('pelamar.applications.download_surat_sebelum_sk', $lamaran->id_lamaran))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
