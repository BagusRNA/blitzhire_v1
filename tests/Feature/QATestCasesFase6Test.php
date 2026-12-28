<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\HRD;
use App\Models\Pelamar;
use App\Models\Lowongan;
use App\Models\Lamaran;
use App\Models\JadwalWawancara;
use App\Models\Penawaran;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class QATestCasesFase6Test extends TestCase
{
    use DatabaseMigrations;

    protected $hrd;
    protected $pelamarBaru;
    protected $pelamarAktif;
    protected $lowongan;
    protected $lamaran;
    protected $wawancara;
    protected $penawaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrd = HRD::create([
            'email' => 'adminhrd@blitzhire.test',
            'nama_pengguna' => 'adminhrd',
            'kata_sandi' => Hash::make('hrd12345'),
        ]);

        $this->pelamarBaru = Pelamar::create([
            'nama_lengkap' => 'Pelamar Baru',
            'email' => 'pelamarbaru@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '089999999999',
            'alamat' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->pelamarAktif = Pelamar::create([
            'nama_lengkap' => 'Pelamar Aktif',
            'email' => 'pelamaraktif@gmail.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '087777777777',
            'alamat' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->lowongan = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Fullstack Developer',
            'departemen' => 'Engineering',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 9000000,
            'gaji_max' => 15000000,
            'tanggal_buka' => '2026-09-01',
            'tanggal_tutup' => '2026-10-01',
            'deskripsi' => 'Fullstack Laravel React.',
            'kualifikasi' => 'Laravel, React, PostgreSQL/MySQL.',
        ]);

        $this->lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamarAktif->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-09-05',
            'status_lamaran' => 'Wawancara',
            'skor_kecocokan' => 90.0,
        ]);

        $this->wawancara = JadwalWawancara::create([
            'id_lamaran' => $this->lamaran->id_lamaran,
            'tanggal_wawancara' => '2026-09-12 10:00:00',
            'lokasi' => 'Google Meet',
            'interviewer' => 'HR Director',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
            'link_meeting' => 'https://meet.google.com/abc-defg-hij',
        ]);

        $this->penawaran = Penawaran::create([
            'id_lamaran' => $this->lamaran->id_lamaran,
            'nominal_gaji' => 10000000,
            'posisi_kerja' => 'Fullstack Developer',
            'lokasi_kerja' => 'Bandung',
            'status_penawaran' => 'Menunggu',
            'tanggal_penawaran' => '2026-09-15',
        ]);
    }

    /**
     * IR21 / TC32: Akun pelamar baru tidak menampilkan data dummy / lamaran orang lain
     */
    public function test_tc32_akun_baru_dashboard_kosong_tanpa_data_dummy()
    {
        $response = $this->actingAs($this->pelamarBaru, 'pelamar')
            ->get('/pelamar/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Pelamar/Dashboard')
            ->has('lamarans', 0)
        );
    }

    /**
     * IR22 / TC33: Pelamar mengajukan reschedule wawancara dan pengajuan berulang dikunci
     */
    public function test_tc33_reschedule_wawancara_dan_kunci_pengajuan_ganda()
    {
        // 1. Pengajuan pertama sukses
        $response1 = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-15',
                'waktu_baru'   => '14.00 - 15.00 WIB',
                'alasan'       => 'Ada keperluan mendadak',
            ]);

        $response1->assertRedirect();
        $response1->assertSessionHas('success', 'Pengajuan berhasil diajukan!');

        $this->wawancara->refresh();
        $this->assertEquals('Ditunda', $this->wawancara->status_wawancara);
        $this->assertStringContainsString('Ada keperluan mendadak', $this->wawancara->catatan);

        // 2. Pengajuan kedua sebelum HRD merespon -> dikunci/ditolak
        $response2 = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-16',
                'waktu_baru'   => '10.00 - 11.00 WIB',
            ]);

        $response2->assertSessionHasErrors(['reschedule']);
    }

    /**
     * IR23 / TC34 / Pelamar 10: Pelamar menerima penawaran kerja (status penawaran Diterima, status pelamar tidak otomatis berubah ke Diterima)
     */
    public function test_tc34_pelamar_terima_penawaran_kerja()
    {
        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/offers/{$this->penawaran->id_penawaran}/accept");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->penawaran->refresh();
        $this->lamaran->refresh();
        $this->assertEquals('Diterima', $this->penawaran->status_penawaran);
        // Status lamaran tidak otomatis menjadi 'Diterima', tetap di tahap sebelumnya sampai HRD memutuskan di Status Kandidat
        $this->assertNotEquals('Diterima', $this->lamaran->status_lamaran);
    }

    /**
     * IR24 / TC35: Pelamar menolak penawaran kerja dengan alasan/negosiasi
     * Pelamar tidak otomatis di-auto-reject oleh sistem, melainkan tetap di tahap penawaran.
     */
    public function test_tc35_pelamar_menolak_penawaran_kerja_dengan_alasan()
    {
        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/offers/{$this->penawaran->id_penawaran}/reject", [
                'alasan' => 'Ekspektasi gaji minimal Rp 12.000.000'
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Negoisasi telah terkirim!');

        $this->penawaran->refresh();
        $this->lamaran->refresh();
        $this->assertEquals('Ditolak', $this->penawaran->status_penawaran);
        // IR24: Status lamaran tidak otomatis 'Ditolak' oleh sistem tanpa pertimbangan HRD
        $this->assertNotEquals('Ditolak', $this->lamaran->status_lamaran);
    }

    /**
     * IR25 / TC41: Menampilkan status wawancara Selesai di Dashboard Pelamar
     */
    public function test_tc41_dashboard_menampilkan_wawancara_selesai()
    {
        $this->wawancara->update(['status_wawancara' => 'Selesai']);

        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->get('/pelamar/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Pelamar/Dashboard')
            ->where('lamarans.0.wawancara.0.status_wawancara', 'Selesai')
        );
    }

    /**
     * IR29 / TC52: Validasi upload file CV harus PDF
     */
    public function test_tc52_upload_cv_bukan_pdf_ditolak()
    {
        Storage::fake('local');

        $jpgFile = UploadedFile::fake()->create('cv_pelamar.jpg', 500, 'image/jpeg');

        $response = $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $jpgFile,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ]);

        $response->assertSessionHasErrors(['file_dokumen']);
        $this->assertDatabaseMissing('dokumen_pelamar', [
            'file_dokumen' => 'cv_pelamar.jpg',
        ]);
    }

    /**
     * IR29 / TC52: Upload file CV berupa PDF diterima
     */
    public function test_tc52_upload_cv_pdf_diterima()
    {
        Storage::fake('local');

        $pdfFile = UploadedFile::fake()->create('cv_pelamar.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $pdfFile,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ]);

        $response->assertRedirect('/pelamar/dashboard');
        $this->assertDatabaseHas('lamaran', [
            'id_pelamar' => $this->pelamarBaru->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
        ]);
    }

    /**
     * HRD 10: Pelamar tidak dapat melamar ke lowongan yang sama jika lamaran sedang diproses oleh HRD
     */
    public function test_hrd10_cegah_pelamar_melamar_ganda_pada_lowongan_yang_sama()
    {
        Storage::fake('local');
        $pdfFile = UploadedFile::fake()->create('cv_pelamar.pdf', 500, 'application/pdf');

        // $this->pelamarAktif sudah memiliki lamaran aktif pada $this->lowongan (status: 'Wawancara')
        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $pdfFile,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-aktif']],
            ]);

        $response->assertSessionHasErrors(['duplicate']);
        // Jumlah lamaran tetap 1 (tidak bertambah ganda)
        $this->assertEquals(1, Lamaran::where('id_pelamar', $this->pelamarAktif->id_pelamar)
            ->where('id_lowongan', $this->lowongan->id_lowongan)->count());
    }

    /**
     * HRD 7: Fitur mengembalikan / revert status pelamar yang terlanjur diterima atau ditolak
     */
    public function test_hrd7_revert_status_kandidat()
    {
        // Ubah lamaran ke Ditolak
        $this->lamaran->update(['status_lamaran' => 'Ditolak']);
        $this->assertEquals('Ditolak', $this->lamaran->fresh()->status_lamaran);

        // HRD revert ke Screening
        $response = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/revert-status", [
                'target_status' => 'Screening'
            ]);

        $response->assertSessionHas('success');
        $this->assertEquals('Screening', $this->lamaran->fresh()->status_lamaran);

        // Revert ke Wawancara
        $response2 = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/revert-status", [
                'target_status' => 'Wawancara'
            ]);

        $response2->assertSessionHas('success');
        $this->assertEquals('Wawancara', $this->lamaran->fresh()->status_lamaran);
    }

    /**
     * HRD 6: View dan download dokumen CV kandidat
     */
    public function test_hrd6_view_dan_download_dokumen_cv()
    {
        $dok = \App\Models\DokumenPelamar::create([
            'id_lamaran' => $this->lamaran->id_lamaran,
            'jenis_dokumen' => 'CV / Resume',
            'file_dokumen' => 'test_cv.pdf',
            'path_file' => 'dummy/test_cv.pdf',
            'tanggal_upload' => now(),
        ]);

        $responseView = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/dokumen/{$dok->id_dokumen}/view");
        $responseView->assertOk();
        $this->assertStringContainsString('application/pdf', $responseView->headers->get('content-type'));

        $responseDownload = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/dokumen/{$dok->id_dokumen}/download");
        $responseDownload->assertOk();
        $this->assertStringContainsString('application/pdf', $responseDownload->headers->get('content-type'));
    }

    /**
     * Verifikasi pelamar dibatasi maksimal 3 kali pengajuan jadwal ulang
     */
    public function test_pelamar_dibatasi_maksimal_3_kali_reschedule()
    {
        // Pengajuan 1
        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-15',
                'waktu_baru'   => '10.00 WIB',
            ])->assertSessionHas('success');

        // HRD Tolak pengajuan 1 agar status kembali Terjadwal
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/reschedule-reject", [
                'alasan_penolakan' => 'Jadwal penuh',
            ])->assertSessionHas('success');

        // Pengajuan 2
        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-16',
                'waktu_baru'   => '11.00 WIB',
            ])->assertSessionHas('success');

        // HRD Tolak pengajuan 2
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/reschedule-reject", [
                'alasan_penolakan' => 'Pewawancara cuti',
            ])->assertSessionHas('success');

        // Pengajuan 3
        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-17',
                'waktu_baru'   => '13.00 WIB',
            ])->assertSessionHas('success');

        // HRD Tolak pengajuan 3
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/reschedule-reject", [
                'alasan_penolakan' => 'Ruang rapat terpakai',
            ])->assertSessionHas('success');

        // Pengajuan 4 -> HARUS DITOLAK / DIKUNCI
        $response4 = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/interviews/{$this->wawancara->id_wawancara}/reschedule", [
                'tanggal_baru' => '2026-09-18',
                'waktu_baru'   => '14.00 WIB',
            ]);

        $response4->assertSessionHasErrors(['reschedule']);
    }

    /**
     * Verifikasi HRD dapat menerima pengajuan jadwal ulang dengan catatan
     */
    public function test_hrd_bisa_menerima_pengajuan_jadwal_ulang()
    {
        $response = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/reschedule", [
                'tanggal_wawancara' => '2026-10-15T10:00',
                'link_meeting'      => 'https://meet.google.com/test-baru',
                'format_wawancara'  => 'Online',
                'interviewer'       => 'HR Director',
                'alasan_hrd'        => 'Disetujui sesuai ketersediaan ruangan',
            ]);

        $response->assertRedirect(route('hrd.manajemen-kandidat'));
        $this->assertDatabaseHas('jadwal_wawancara', [
            'id_lamaran'       => $this->lamaran->id_lamaran,
            'status_wawancara' => 'Terjadwal',
            'link_meeting'     => 'https://meet.google.com/test-baru',
        ]);
    }

    /**
     * HRD 22: HRD mengunggah Surat Keputusan (SK) format PDF dan Pelamar dapat mengunduhnya
     */
    public function test_hrd22_upload_surat_keputusan_dan_download_pelamar()
    {
        Storage::fake('local');
        $this->lamaran->update(['status_lamaran' => 'Diterima']);
        $pdfSk = UploadedFile::fake()->create('surat_keputusan_resmi.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $pdfSk,
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('dokumen_pelamar', [
            'id_lamaran'    => $this->lamaran->id_lamaran,
            'jenis_dokumen' => 'Surat Keputusan',
        ]);

        // Pelamar mengunduh Surat Keputusan yang baru diunggah
        $downloadResponse = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->get("/pelamar/applications/{$this->lamaran->id_lamaran}/surat-keputusan");

        $downloadResponse->assertOk();
    }

    /**
     * Pelamar 9: Skor kecocokan CV kosong adalah 0%
     */
    public function test_pelamar9_skor_cv_kosong_adalah_nol()
    {
        Storage::fake('local');
        $emptyPdf = UploadedFile::fake()->create('cv_kosong.pdf', 0, 'application/pdf');

        $lowonganBaru = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'DevOps Engineer',
            'departemen' => 'Infrastructure',
            'lokasi' => 'Remote',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 12000000,
            'gaji_max' => 18000000,
            'tanggal_buka' => '2026-09-01',
            'tanggal_tutup' => '2026-10-01',
            'deskripsi' => 'Kubernetes, Docker, CI/CD pipelines.',
            'kualifikasi' => 'AWS, Terraform, Linux administration.',
        ]);

        $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$lowonganBaru->id_lowongan}/apply", [
                'file_dokumen' => $emptyPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ]);

        $lamaranBaru = Lamaran::where('id_pelamar', $this->pelamarBaru->id_pelamar)
            ->where('id_lowongan', $lowonganBaru->id_lowongan)
            ->first();

        $this->assertNotNull($lamaranBaru);
        $this->assertEquals(0.0, (float) $lamaranBaru->skor_kecocokan);
    }

    /**
     * TC37: Pelamar mengunggah dokumen tambahan dengan format tidak valid
     */
    public function test_tc37_upload_dokumen_tidak_valid_ditolak()
    {
        Storage::fake('local');
        $txtFile = UploadedFile::fake()->create('dokumen_rahasia.exe', 100);

        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/applications/{$this->lamaran->id_lamaran}/documents", [
                'file_dokumen' => $txtFile,
                'jenis_dokumen' => 'KTP',
            ]);

        $response->assertSessionHasErrors(['file_dokumen']);
    }

    /**
     * TC48 (Pelamar) / TC28 (HRD): Pelamar mencoba mengakses Dashboard Admin
     * Sistem menolak akses, menampilkan pesan error "Anda tidak memiliki hak akses!", dan mengarahkan ke Landing Page
     */
    public function test_tc48_pelamar_akses_dashboard_admin_ditolak()
    {
        $response = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->get('/hrd/dashboard');

        $response->assertRedirect(route('landing'));
        $response->assertSessionHas('error', 'Anda tidak memiliki hak akses!');

        $landingResponse = $this->followingRedirects()
            ->actingAs($this->pelamarAktif, 'pelamar')
            ->get('/hrd/dashboard');

        $landingResponse->assertStatus(200);
        $landingResponse->assertInertia(fn (Assert $page) => $page
            ->component('Public/LandingPage')
            ->where('flash.error', 'Anda tidak memiliki hak akses!')
        );
    }

    /**
     * HRD 20: HRD dapat memindahkan kandidat dari Penawaran ke Status Kandidat (Pending)
     * dan halaman detail menampilkan Status Kandidat (hanya tombol Terima dan Tolak)
     */
    public function test_hrd20_lanjut_status_kandidat_dan_aksi_terima_tolak()
    {
        $this->lamaran->update(['status_lamaran' => 'Offer']);

        // Saat status penawaran masih Menunggu, tidak bisa perbarui penawaran atau lanjut status
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/offer", [
                'nominal_gaji' => 12000000,
                'posisi_kerja' => 'Fullstack Developer',
                'lokasi_kerja' => 'Jakarta',
            ])
            ->assertSessionHasErrors('offer');

        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/lanjut-status-kandidat")
            ->assertSessionHasErrors('status');

        $this->assertEquals('Offer', $this->lamaran->fresh()->status_lamaran);

        // Setelah penawaran Diterima, HRD dapat memperbarui penawaran dan melanjutkan status
        $this->penawaran->update(['status_penawaran' => 'Diterima']);

        $moveResponse = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/lanjut-status-kandidat");

        $moveResponse->assertRedirect(route('hrd.kandidat.detail', $this->lamaran->id_lamaran));
        $this->assertEquals('Pending', $this->lamaran->fresh()->status_lamaran);

        $detailResponse = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/{$this->lamaran->id_lamaran}/detail");

        $detailResponse->assertStatus(200);
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->where('lamaran.status_lamaran', 'Pending')
        );
    }

    public function test_hrd_can_update_offer_after_offer_is_accepted()
    {
        $this->lamaran->update(['status_lamaran' => 'Offer']);
        $this->penawaran->update(['status_penawaran' => 'Diterima']);

        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/offer", [
                'nominal_gaji' => 13500000,
                'posisi_kerja' => 'Senior Fullstack Developer',
                'lokasi_kerja' => 'Jakarta',
            ])
            ->assertRedirect(route('hrd.manajemen-kandidat'))
            ->assertSessionHas('success', 'Penawaran berhasil diajukan!');

        $this->assertDatabaseHas('penawaran', [
            'id_lamaran'       => $this->lamaran->id_lamaran,
            'nominal_gaji'     => 13500000,
            'posisi_kerja'     => 'Senior Fullstack Developer',
            'status_penawaran' => 'Menunggu',
        ]);
    }

    /**
     * HRD 21: Dokumen tambahan (termasuk SKCK dan gambar PNG/JPG) muncul di Status Kandidat
     * dan dapat dibuka / diunduh oleh HRD dengan MIME type yang benar
     */
    public function test_hrd21_dokumen_tambahan_muncul_dan_dapat_diakses_hrd()
    {
        Storage::fake('local');

        $skckFile = UploadedFile::fake()->create('skck_pelamar.pdf', 120, 'application/pdf');
        $ktpImage = UploadedFile::fake()->image('ktp_pelamar.png', 200, 200);

        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/applications/{$this->lamaran->id_lamaran}/documents", [
                'file_dokumen' => $skckFile,
                'jenis_dokumen' => 'SKCK',
            ])->assertSessionHas('success');

        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/applications/{$this->lamaran->id_lamaran}/documents", [
                'file_dokumen' => $ktpImage,
                'jenis_dokumen' => 'KTP',
            ])->assertSessionHas('success');

        $detailResponse = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/{$this->lamaran->id_lamaran}/detail");

        $detailResponse->assertStatus(200);
        $detailResponse->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->has('lamaran.dokumen', 2)
        );

        $ktpDoc = \App\Models\DokumenPelamar::where('id_lamaran', $this->lamaran->id_lamaran)
            ->where('jenis_dokumen', 'KTP')
            ->firstOrFail();

        $viewKtp = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/dokumen/{$ktpDoc->id_dokumen}/view");
        $viewKtp->assertOk();
        $this->assertStringContainsString('image/png', $viewKtp->headers->get('content-type'));

        $downloadKtp = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/dokumen/{$ktpDoc->id_dokumen}/download");
        $downloadKtp->assertOk();
    }

    /**
     * HRD 22: Upload SK menolak non-PDF dan pelamar mengunduh SK resmi (bukan SKCK)
     */
    public function test_hrd22_sk_pdf_validasi_dan_tidak_tertukar_dengan_skck()
    {
        Storage::fake('local');

        // Pelamar unggah SKCK
        $skckFile = UploadedFile::fake()->create('skck.pdf', 100, 'application/pdf');
        $this->actingAs($this->pelamarAktif, 'pelamar')
            ->post("/pelamar/applications/{$this->lamaran->id_lamaran}/documents", [
                'file_dokumen' => $skckFile,
                'jenis_dokumen' => 'SKCK',
            ])->assertSessionHas('success');

        // Pastikan status lamaran Diterima sebelum mengunggah SK
        $this->lamaran->update(['status_lamaran' => 'Diterima']);

        // Upload non-PDF untuk SK harus ditolak
        $badSk = UploadedFile::fake()->create('sk.png', 100, 'image/png');
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $badSk,
            ])->assertSessionHasErrors(['file_sk']);

        // Upload PDF SK resmi
        $realSk = UploadedFile::fake()->create('surat_keputusan_resmi.pdf', 150, 'application/pdf');
        $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/surat-keputusan", [
                'file_sk' => $realSk,
            ])->assertSessionHas('success');

        // Pelamar mengunduh SK -> harus mendapatkan file SK resmi, bukan SKCK
        $download = $this->actingAs($this->pelamarAktif, 'pelamar')
            ->get("/pelamar/applications/{$this->lamaran->id_lamaran}/surat-keputusan");
        $download->assertOk();
        $this->assertStringContainsString('SK_', $download->headers->get('content-disposition'));
    }

    /**
     * Pelamar 9: PDF kosong valid (%PDF-1.4 tanpa teks) dan PDF teks tidak relevan harus mendapat skor 0%,
     * sedangkan PDF dengan teks relevan mendapat skor sesuai isi CV
     */
    public function test_pelamar9_pdf_kosong_dan_tidak_relevan_skor_nol_sedangkan_cocok_tinggi()
    {
        Storage::fake('local');

        $lowonganDev = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Laravel React Developer',
            'departemen' => 'Engineering',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 10000000,
            'gaji_max' => 16000000,
            'tanggal_buka' => '2026-09-01',
            'tanggal_tutup' => '2026-10-01',
            'deskripsi' => 'Membangun API backend Laravel dan antarmuka React Tailwind.',
            'kualifikasi' => 'Laravel, React, PHP, MySQL, Tailwind.',
        ]);

        // 1. Blank PDF dengan metadata PDF lengkap tapi tanpa isi teks halaman
        $blankPdfBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Producer(Skia/PDF)/Creator(Google Docs)/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n178\n%%EOF";
        $blankPdf = UploadedFile::fake()->createWithContent('cv_blank.pdf', $blankPdfBytes);

        $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$lowonganDev->id_lowongan}/apply", [
                'file_dokumen' => $blankPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaranBlank = Lamaran::where('id_pelamar', $this->pelamarBaru->id_pelamar)
            ->where('id_lowongan', $lowonganDev->id_lowongan)
            ->firstOrFail();

        $this->assertEquals(0.0, (float) $lamaranBlank->skor_kecocokan);

        // 2. PDF dengan isi teks yang tidak relevan (mengandung substring 'ui' dalam 'mengikuti' / 'api' dalam 'tetapi')
        $lamaranBlank->update(['status_lamaran' => 'Ditolak']);
        $unrelatedStream = "BT /F1 12 Tf 72 720 Td (Saya suka mengikuti kegiatan tetapi tidak punya keahlian teknis) Tj ET";
        $unrelatedPdfBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/Contents 4 0 R/Parent 2 0 R>>endobj\n4 0 obj<</Length " . strlen($unrelatedStream) . ">>\nstream\n{$unrelatedStream}\nendstream\nendobj\n%%EOF";
        $unrelatedPdf = UploadedFile::fake()->createWithContent('cv_unrelated.pdf', $unrelatedPdfBytes);

        $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$lowonganDev->id_lowongan}/apply", [
                'file_dokumen' => $unrelatedPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaranUnrelated = Lamaran::where('id_pelamar', $this->pelamarBaru->id_pelamar)
            ->where('id_lowongan', $lowonganDev->id_lowongan)
            ->latest('id_lamaran')
            ->firstOrFail();

        $this->assertEquals(0.0, (float) $lamaranUnrelated->skor_kecocokan);

        // 3. PDF dengan isi CV yang relevan -> skor tinggi sesuai kecocokan
        $lamaranUnrelated->update(['status_lamaran' => 'Ditolak']);
        $goodStream = "BT /F1 12 Tf 72 720 Td (Experienced Laravel React Developer with PHP MySQL Tailwind and API skills) Tj ET";
        $goodPdfBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/Contents 4 0 R/Parent 2 0 R>>endobj\n4 0 obj<</Length " . strlen($goodStream) . ">>\nstream\n{$goodStream}\nendstream\nendobj\n%%EOF";
        $goodPdf = UploadedFile::fake()->createWithContent('cv_good.pdf', $goodPdfBytes);

        $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$lowonganDev->id_lowongan}/apply", [
                'file_dokumen' => $goodPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-baru']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaranGood = Lamaran::where('id_pelamar', $this->pelamarBaru->id_pelamar)
            ->where('id_lowongan', $lowonganDev->id_lowongan)
            ->latest('id_lamaran')
            ->firstOrFail();

        $this->assertGreaterThan(50.0, (float) $lamaranGood->skor_kecocokan);
    }

    /**
     * TC53: Pelamar tidak dapat mengajukan lamaran pada lowongan yang sudah ditutup
     */
    public function test_tc53_pelamar_tidak_bisa_melamar_lowongan_ditutup()
    {
        Storage::fake('local');

        $closedJob = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Closed Job Role',
            'departemen' => 'Engineering',
            'lokasi' => 'Jakarta',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Tutup',
            'gaji_min' => 5000000,
            'gaji_max' => 8000000,
            'tanggal_buka' => '2026-08-01',
            'tanggal_tutup' => '2026-08-30',
            'deskripsi' => 'Sudah ditutup.',
            'kualifikasi' => 'Laravel.',
        ]);

        $pdfFile = UploadedFile::fake()->create('cv_pelamar.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->pelamarBaru, 'pelamar')
            ->post("/pelamar/jobs/{$closedJob->id_lowongan}/apply", [
                'file_dokumen' => $pdfFile,
                'jenis_dokumen' => 'CV / Resume',
            ]);

        $response->assertSessionHasErrors(['closed']);
        $this->assertDatabaseMissing('lamaran', [
            'id_pelamar' => $this->pelamarBaru->id_pelamar,
            'id_lowongan' => $closedJob->id_lowongan,
        ]);
    }

    /**
     * IR25 / TC41: Lanjut ke penawaran setelah wawancara menandai status wawancara Selesai
     */
    public function test_tc41_lanjut_penawaran_menandai_wawancara_selesai()
    {
        $response = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$this->lamaran->id_lamaran}/lanjut-penawaran", [
                'catatan' => 'Kandidat berkompeten dan siap ke tahap penawaran.',
            ]);

        $response->assertRedirect('/hrd/manajemen-kandidat');
        $this->assertEquals('Penawaran', $this->lamaran->fresh()->status_lamaran);
        $this->assertEquals('Selesai', $this->wawancara->fresh()->status_wawancara);
    }
}

