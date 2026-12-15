<?php

namespace Tests\Feature;

use App\Models\DokumenPelamar;
use App\Models\HRD;
use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Pelamar;
use App\Models\Penawaran;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TambahanPerbaikanTest extends TestCase
{
    use DatabaseMigrations;

    protected HRD $hrd;
    protected Pelamar $pelamar;
    protected Lowongan $lowongan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrd = HRD::create([
            'email' => 'adminhrd@gmail.com',
            'nama_pengguna' => 'Admin HRD',
            'kata_sandi' => Hash::make('hrd12345'),
        ]);

        $this->pelamar = Pelamar::create([
            'nama_lengkap' => 'Katsuki',
            'email' => 'kats@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567890',
            'alamat' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->lowongan = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Full-Stack Developer',
            'departemen' => 'Engineering',
            'lokasi' => 'Jakarta',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 8000000,
            'gaji_max' => 14000000,
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
            'deskripsi' => 'Laravel & React developer.',
            'kualifikasi' => 'Laravel, React, SQL.',
        ]);
    }

    public function test_landing_page_stats_match_real_database_data(): void
    {
        Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'UI/UX Intern',
            'departemen' => 'Design',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Internship/PKL',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 2500000,
            'gaji_max' => 3000000,
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
            'deskripsi' => 'Magang UI/UX.',
            'kualifikasi' => 'Figma.',
        ]);

        $pelamar2 = Pelamar::create([
            'nama_lengkap' => 'Pelamar Dua',
            'email' => 'dua@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567891',
            'alamat' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
        ]);

        $l1 = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-01',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 85,
        ]);

        $l2 = Lamaran::create([
            'id_pelamar' => $pelamar2->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-02',
            'status_lamaran' => 'Offer',
            'skor_kecocokan' => 80,
        ]);

        Penawaran::create([
            'id_lamaran' => $l1->id_lamaran,
            'nominal_gaji' => 10000000,
            'posisi_kerja' => 'Full-Stack Developer',
            'lokasi_kerja' => 'Jakarta',
            'status_penawaran' => 'Diterima',
            'tanggal_penawaran' => '2026-12-03',
        ]);

        Penawaran::create([
            'id_lamaran' => $l2->id_lamaran,
            'nominal_gaji' => 9500000,
            'posisi_kerja' => 'Full-Stack Developer',
            'lokasi_kerja' => 'Jakarta',
            'status_penawaran' => 'Ditolak',
            'tanggal_penawaran' => '2026-12-04',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/LandingPage')
            ->where('stats.jobs', 2)
            ->where('stats.hired', 1)
            ->where('stats.offer_acceptance_rate', 50)
            ->where('stats.fulltime', 1)
            ->where('stats.internship', 1)
        );

        // Live stats endpoint reflects subsequent DB changes immediately
        $l2->update(['status_lamaran' => 'Diterima']);
        Penawaran::where('id_lamaran', $l2->id_lamaran)->update(['status_penawaran' => 'Diterima']);

        $liveResp = $this->getJson('/landing-stats');
        $liveResp->assertOk()
            ->assertJson([
                'jobs' => 2,
                'hired' => 2,
                'offer_acceptance_rate' => 100,
                'fulltime' => 1,
                'internship' => 1,
            ]);
        $this->assertStringContainsString('no-store', (string) $liveResp->headers->get('Cache-Control'));
    }

    public function test_pelamar_and_hrd_can_upload_and_delete_profile_photo(): void
    {
        Storage::fake('public');

        $pelamarPhoto = UploadedFile::fake()->image('pelamar.png', 200, 200);
        $respPelamar = $this->actingAs($this->pelamar, 'pelamar')
            ->post('/pelamar/profile', [
                '_method' => 'patch',
                'nama_lengkap' => $this->pelamar->nama_lengkap,
                'email' => $this->pelamar->email,
                'nomor_hp' => $this->pelamar->nomor_hp,
                'pendidikan_terakhir' => $this->pelamar->pendidikan_terakhir,
                'alamat' => $this->pelamar->alamat,
                'foto_profil' => $pelamarPhoto,
            ]);

        $respPelamar->assertRedirect();
        $this->pelamar->refresh();
        $this->assertNotNull($this->pelamar->foto_profil);
        Storage::disk('public')->assertExists($this->pelamar->foto_profil);

        $oldPath = $this->pelamar->foto_profil;
        $this->actingAs($this->pelamar, 'pelamar')
            ->post('/pelamar/profile', [
                '_method' => 'patch',
                'nama_lengkap' => $this->pelamar->nama_lengkap,
                'email' => $this->pelamar->email,
                'nomor_hp' => $this->pelamar->nomor_hp,
                'pendidikan_terakhir' => $this->pelamar->pendidikan_terakhir,
                'alamat' => $this->pelamar->alamat,
                'hapus_foto' => true,
            ])->assertRedirect();

        $this->pelamar->refresh();
        $this->assertNull($this->pelamar->foto_profil);
        Storage::disk('public')->assertMissing($oldPath);

        $hrdPhoto = UploadedFile::fake()->image('hrd.jpg', 200, 200);
        $this->actingAs($this->hrd, 'hrd')
            ->post('/hrd/profile', [
                '_method' => 'patch',
                'nama_pengguna' => $this->hrd->nama_pengguna,
                'email' => $this->hrd->email,
                'foto_profil' => $hrdPhoto,
            ])->assertRedirect();

        $this->hrd->refresh();
        $this->assertNotNull($this->hrd->foto_profil);
        Storage::disk('public')->assertExists($this->hrd->foto_profil);
    }

    public function test_social_media_is_required_when_applying(): void
    {
        Storage::fake('local');
        $pdf = UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $pdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => ''],
                ],
            ]);

        $response->assertSessionHasErrors(['sosial_media']);
        $this->assertDatabaseCount('lamaran', 0);
    }

    public function test_interview_schedule_and_reschedule_require_date_time_and_interviewer(): void
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 80,
        ]);

        // Missing interviewer and missing time on jadwalkan
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/jadwalkan", [
                'tanggal_wawancara' => '2026-12-10',
                'format_wawancara' => 'Online',
                'interviewer' => '',
            ])
            ->assertSessionHasErrors(['tanggal_wawancara', 'interviewer']);

        // Valid jadwalkan
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/jadwalkan", [
                'tanggal_wawancara' => '2026-12-10T10:30',
                'format_wawancara' => 'Online',
                'link_meeting' => 'https://meet.google.com/abc-def',
                'interviewer' => 'Budi Santoso',
            ])
            ->assertRedirect('/hrd/manajemen-kandidat');

        // Missing interviewer on reschedule
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/reschedule", [
                'tanggal_wawancara' => '2026-12-12T14:00',
                'format_wawancara' => 'Online',
                'interviewer' => '',
            ])
            ->assertSessionHasErrors(['interviewer']);

        // Valid reschedule stores interviewer name (not HRD email)
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/reschedule", [
                'tanggal_wawancara' => '2026-12-12T14:00',
                'format_wawancara' => 'Online',
                'link_meeting' => 'https://meet.google.com/xyz-uvw',
                'interviewer' => 'Siti Aminah',
            ])
            ->assertRedirect('/hrd/manajemen-kandidat');

        $this->assertDatabaseHas('jadwal_wawancara', [
            'id_lamaran' => $lamaran->id_lamaran,
            'status_wawancara' => 'Terjadwal',
            'interviewer' => 'Siti Aminah',
        ]);

        // StatusWawancara displays interviewer name
        $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/{$lamaran->id_lamaran}/status-wawancara")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('HRD/Kandidat/StatusWawancara')
                ->where('jadwalTerakhir.interviewer', 'Siti Aminah')
            );
    }

    public function test_additional_documents_prevent_duplicate_category_and_can_be_deleted(): void
    {
        Storage::fake('local');

        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Pending',
            'skor_kecocokan' => 85,
        ]);

        $cvDoc = DokumenPelamar::create([
            'id_lamaran' => $lamaran->id_lamaran,
            'jenis_dokumen' => 'CV / Resume',
            'file_dokumen' => 'cv.pdf',
            'path_file' => 'pelamar/dokumen/cv.pdf',
            'tanggal_upload' => now(),
        ]);

        // Upload KTP once -> succeeds
        $ktpFile1 = UploadedFile::fake()->create('ktp1.pdf', 100, 'application/pdf');
        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/applications/{$lamaran->id_lamaran}/documents", [
                'jenis_dokumen' => 'KTP',
                'file_dokumen' => $ktpFile1,
            ])->assertSessionHas('success');

        // Upload KTP a second time -> blocked
        $ktpFile2 = UploadedFile::fake()->create('ktp2.pdf', 100, 'application/pdf');
        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/applications/{$lamaran->id_lamaran}/documents", [
                'jenis_dokumen' => 'KTP',
                'file_dokumen' => $ktpFile2,
            ])->assertSessionHasErrors(['jenis_dokumen']);

        $ktpDoc = DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where('jenis_dokumen', 'KTP')
            ->firstOrFail();

        // Deleting CV is blocked
        $this->actingAs($this->pelamar, 'pelamar')
            ->delete("/pelamar/applications/{$lamaran->id_lamaran}/documents/{$cvDoc->id_dokumen}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('dokumen_pelamar', ['id_dokumen' => $cvDoc->id_dokumen]);

        // Deleting KTP succeeds and allows re-upload
        $this->actingAs($this->pelamar, 'pelamar')
            ->delete("/pelamar/applications/{$lamaran->id_lamaran}/documents/{$ktpDoc->id_dokumen}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('dokumen_pelamar', ['id_dokumen' => $ktpDoc->id_dokumen]);

        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/applications/{$lamaran->id_lamaran}/documents", [
                'jenis_dokumen' => 'KTP',
                'file_dokumen' => $ktpFile2,
            ])->assertSessionHas('success');
    }

    public function test_job_show_displays_diterima_or_previous_rejection_notice(): void
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 90,
        ]);

        $this->actingAs($this->pelamar, 'pelamar')
            ->get("/jobs/{$this->lowongan->id_lowongan}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Jobs/Show')
                ->where('hasActiveApplication', true)
                ->where('applicationStatus', 'Diterima')
                ->where('wasRejectedBefore', false)
            );

        $lamaran->update(['status_lamaran' => 'Ditolak']);

        $this->actingAs($this->pelamar, 'pelamar')
            ->get("/jobs/{$this->lowongan->id_lowongan}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Jobs/Show')
                ->where('hasActiveApplication', false)
                ->where('applicationStatus', 'Ditolak')
                ->where('wasRejectedBefore', true)
            );
    }

    public function test_hrd_notifications_exclude_stale_interviews_and_sort_newest_first(): void
    {
        $pelamar2 = Pelamar::create([
            'nama_lengkap' => 'Gia',
            'email' => 'gia@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567892',
            'alamat' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        // Stale interview confirmation (candidate already Diterima) -> must NOT appear
        $lamaranDiterima = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-01',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 88,
        ]);
        JadwalWawancara::create([
            'id_lamaran' => $lamaranDiterima->id_lamaran,
            'tanggal_wawancara' => '2026-12-03 10:00:00',
            'lokasi' => 'Google Meet',
            'interviewer' => 'HR Lead',
            'status_wawancara' => 'Selesai',
            'format_wawancara' => 'Online',
            'catatan' => '[Pelamar]: Telah mengonfirmasi kehadiran wawancara.',
        ]);

        // Active interview confirmation -> MUST appear
        $lamaranWawancara = Lamaran::create([
            'id_pelamar' => $pelamar2->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-06',
            'status_lamaran' => 'Wawancara',
            'skor_kecocokan' => 82,
        ]);
        JadwalWawancara::create([
            'id_lamaran' => $lamaranWawancara->id_lamaran,
            'tanggal_wawancara' => '2026-12-08 10:00:00',
            'lokasi' => 'Google Meet',
            'interviewer' => 'Tech Lead',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
            'catatan' => '[Pelamar]: Telah mengonfirmasi kehadiran wawancara.',
        ]);

        $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/manajemen-kandidat')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('HRD/ManajemenKandidat')
                ->has('confirmedInterviews', 1)
                ->where('confirmedInterviews.0.id_lamaran', $lamaranWawancara->id_lamaran)
            );
    }

    public function test_reports_filter_by_month_and_year(): void
    {
        $lamaranNov = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-11-20',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 85,
        ]);

        $pelamar2 = Pelamar::create([
            'nama_lengkap' => 'Agia',
            'email' => 'agia@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567893',
            'alamat' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        $lamaranDec = Lamaran::create([
            'id_pelamar' => $pelamar2->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-07',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 92,
        ]);

        $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/laporan/pelamar?bulan=12&tahun=2026')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('HRD/Laporan/Pelamar')
                ->has('laporan', 1)
                ->where('laporan.0.id_lamaran', $lamaranDec->id_lamaran)
                ->where('filters.bulan', '12')
                ->where('filters.tahun', '2026')
            );

        $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/laporan/diterima?bulan=11&tahun=2026')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('HRD/Laporan/Diterima')
                ->has('laporan', 1)
                ->where('laporan.0.id_lamaran', $lamaranNov->id_lamaran)
            );
    }

    public function test_item5_interview_link_is_required_across_all_schedule_endpoints(): void
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 80,
        ]);

        // 1. jadwalkan without link_meeting -> validation error
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/jadwalkan", [
                'tanggal_wawancara' => '2026-12-10T10:00',
                'format_wawancara' => 'Online',
                'interviewer' => 'Budi Santoso',
                'link_meeting' => '',
            ])
            ->assertSessionHasErrors(['link_meeting']);

        // 2. schedule (modal) without link_meeting -> validation error
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/schedule", [
                'tanggal_wawancara' => '2026-12-10T10:00',
                'format_wawancara' => 'Online',
                'interviewer' => 'Budi Santoso',
                'link_meeting' => '',
            ])
            ->assertSessionHasErrors(['link_meeting']);

        // 3. reschedule without link_meeting -> validation error
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/reschedule", [
                'tanggal_wawancara' => '2026-12-12T14:00',
                'format_wawancara' => 'Online',
                'interviewer' => 'Siti Aminah',
                'link_meeting' => '',
            ])
            ->assertSessionHasErrors(['link_meeting']);
    }

    public function test_item9_notifications_include_real_timestamps_and_newest_first(): void
    {
        $pelamar2 = Pelamar::create([
            'nama_lengkap' => 'Pelamar Dua',
            'email' => 'pelamar2@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567895',
            'alamat' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
        ]);

        $lamaran1 = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-01',
            'status_lamaran' => 'Wawancara',
            'skor_kecocokan' => 85,
        ]);

        $jadwal1 = JadwalWawancara::create([
            'id_lamaran' => $lamaran1->id_lamaran,
            'tanggal_wawancara' => '2026-12-15 10:00:00',
            'lokasi' => 'Zoom',
            'interviewer' => 'HR A',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
            'link_meeting' => 'https://zoom.us/j/111',
        ]);

        $lamaran2 = Lamaran::create([
            'id_pelamar' => $pelamar2->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-02',
            'status_lamaran' => 'Wawancara',
            'skor_kecocokan' => 90,
        ]);

        $jadwal2 = JadwalWawancara::create([
            'id_lamaran' => $lamaran2->id_lamaran,
            'tanggal_wawancara' => '2026-12-16 10:00:00',
            'lokasi' => 'Zoom',
            'interviewer' => 'HR B',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
            'link_meeting' => 'https://zoom.us/j/222',
        ]);

        // Pelamar 2 confirms earlier, Pelamar 1 confirms later
        $this->actingAs($pelamar2, 'pelamar')
            ->post("/pelamar/interviews/{$jadwal2->id_wawancara}/accept")
            ->assertRedirect();
        $jadwal2->forceFill(['updated_at' => now()->subMinutes(10)])->saveQuietly();

        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/interviews/{$jadwal1->id_wawancara}/accept")
            ->assertRedirect();
        $jadwal1->forceFill(['updated_at' => now()])->saveQuietly();

        $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/manajemen-kandidat')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('HRD/ManajemenKandidat')
                ->has('confirmedInterviews', 2)
                ->where('confirmedInterviews.0.id_lamaran', $lamaran1->id_lamaran)
                ->where('confirmedInterviews.1.id_lamaran', $lamaran2->id_lamaran)
            );
    }

    public function test_item12_removed_social_media_links_are_not_kept_on_reapply(): void
    {
        Storage::fake('local');

        $lowongan2 = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Backend Engineer',
            'departemen' => 'Engineering',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 8000000,
            'gaji_max' => 14000000,
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
            'deskripsi' => 'Backend Laravel.',
            'kualifikasi' => 'Laravel.',
        ]);

        $pdf1 = UploadedFile::fake()->create('cv1.pdf', 100, 'application/pdf');
        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $pdf1,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://link'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://link'],
                ],
            ])->assertRedirect('/pelamar/dashboard');

        $this->assertDatabaseCount('sosial_media', 2);

        // Second application: user deleted LinkedIn & GitHub and only entered Instagram
        $pdf2 = UploadedFile::fake()->create('cv2.pdf', 100, 'application/pdf');
        $this->actingAs($this->pelamar, 'pelamar')
            ->post("/pelamar/jobs/{$lowongan2->id_lowongan}/apply", [
                'file_dokumen' => $pdf2,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [
                    ['platform' => 'Instagram', 'link_sosmed' => 'https://www.instagram.com/katsu_agi'],
                ],
            ])->assertRedirect('/pelamar/dashboard');

        $this->assertDatabaseCount('sosial_media', 1);
        $this->assertDatabaseMissing('sosial_media', ['platform' => 'LinkedIn']);
        $this->assertDatabaseMissing('sosial_media', ['platform' => 'GitHub']);
        $this->assertDatabaseHas('sosial_media', [
            'id_pelamar' => $this->pelamar->id_pelamar,
            'platform' => 'Instagram',
            'link_sosmed' => 'https://www.instagram.com/katsu_agi',
        ]);
    }

    public function test_item13_cannot_upload_surat_keputusan_unless_status_is_diterima(): void
    {
        Storage::fake('local');

        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Pending',
            'skor_kecocokan' => 88,
        ]);

        $pdfSk = UploadedFile::fake()->create('sk.pdf', 200, 'application/pdf');

        // Blocked while status is Pending
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $pdfSk,
            ])
            ->assertSessionHasErrors(['file_sk']);

        $this->assertDatabaseMissing('dokumen_pelamar', [
            'id_lamaran' => $lamaran->id_lamaran,
            'jenis_dokumen' => 'Surat Keputusan',
        ]);

        // Allowed after status becomes Diterima
        $lamaran->update(['status_lamaran' => 'Diterima']);

        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $pdfSk,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dokumen_pelamar', [
            'id_lamaran' => $lamaran->id_lamaran,
            'jenis_dokumen' => 'Surat Keputusan',
        ]);
    }

    public function test_item14_download_sk_and_view_sk_have_distinct_content_disposition(): void
    {
        Storage::fake('local');

        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 92,
        ]);

        $pdfSk = UploadedFile::fake()->create('sk_resmi.pdf', 200, 'application/pdf');
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $pdfSk,
            ])
            ->assertSessionHas('success');

        // Download endpoint must serve as attachment
        $downloadResp = $this->actingAs($this->pelamar, 'pelamar')
            ->get("/pelamar/applications/{$lamaran->id_lamaran}/surat-keputusan");
        $downloadResp->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResp->headers->get('content-disposition'));

        // View endpoint must serve inline for preview/print
        $viewResp = $this->actingAs($this->pelamar, 'pelamar')
            ->get("/pelamar/applications/{$lamaran->id_lamaran}/surat-keputusan/view");
        $viewResp->assertOk();
        $this->assertStringContainsString('inline', (string) $viewResp->headers->get('content-disposition'));
    }

    public function test_item14_download_sk_generates_valid_pdf_when_no_sk_uploaded(): void
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-05',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 95,
        ]);

        $resp = $this->actingAs($this->pelamar, 'pelamar')
            ->get("/pelamar/applications/{$lamaran->id_lamaran}/surat-keputusan");

        $resp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $resp->headers->get('content-disposition'));

        $content = $resp->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);

        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseContent($content);
        $text = $pdf->getText();
        $this->assertStringContainsString('SURAT KEPUTUSAN PENERIMAAN KARYAWAN', $text);
        $this->assertStringContainsString($this->pelamar->nama_lengkap, $text);
    }
}
