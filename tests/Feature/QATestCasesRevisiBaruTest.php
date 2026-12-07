<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\HRD;
use App\Models\Pelamar;
use App\Models\Lowongan;
use App\Models\Lamaran;
use App\Models\JadwalWawancara;
use App\Models\Penawaran;
use App\Models\SosialMedia;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class QATestCasesRevisiBaruTest extends TestCase
{
    use DatabaseMigrations;

    protected $hrd;
    protected $pelamar1;
    protected $pelamar2;
    protected $lowongan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hrd = HRD::create([
            'email' => 'hrd@blitzhire.test',
            'nama_pengguna' => 'adminhrd',
            'kata_sandi' => Hash::make('hrd12345'),
        ]);

        $this->pelamar1 = Pelamar::create([
            'nama_lengkap' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '081234567890',
            'alamat' => 'Bandung',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->pelamar2 = Pelamar::create([
            'nama_lengkap' => 'Budi Pratama',
            'email' => 'budi@example.com',
            'kata_sandi' => Hash::make('password123'),
            'nomor_hp' => '089876543210',
            'alamat' => 'Jakarta',
            'pendidikan_terakhir' => 'S1',
        ]);

        $this->lowongan = Lowongan::create([
            'id_hrd' => $this->hrd->id_hrd,
            'posisi' => 'Sistem Informasi Analyst',
            'departemen' => 'IT',
            'lokasi' => 'Bandung',
            'tipe_pekerjaan' => 'Full-Time',
            'status_lowongan' => 'Aktif',
            'gaji_min' => 8000000,
            'gaji_max' => 12000000,
            'tanggal_buka' => '2026-12-01',
            'tanggal_tutup' => '2026-12-31',
            'deskripsi' => 'Analisis sistem informasi perusahaan.',
            'kualifikasi' => 'SQL, Sistem Informasi.',
        ]);
    }

    /**
     * HRD 24: Wawancara hanya mendukung format Online (opsi Offline ditolak)
     */
    public function test_hrd24_wawancara_hanya_menerima_format_online()
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-03',
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 80.0,
        ]);

        // Format Offline harus ditolak validasi
        $offlineResp = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/jadwalkan", [
                'tanggal_wawancara' => '2026-12-10T10:00',
                'format_wawancara' => 'Offline',
                'lokasi' => 'Kantor Pusat',
                'interviewer' => 'HR Manager',
            ]);
        $offlineResp->assertSessionHasErrors(['format_wawancara']);

        $offlineModalResp = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/schedule", [
                'tanggal_wawancara' => '2026-12-10T10:00',
                'format_wawancara' => 'Offline',
                'lokasi' => 'Kantor Pusat',
                'interviewer' => 'HR Manager',
            ]);
        $offlineModalResp->assertSessionHasErrors(['format_wawancara']);

        // Format Online diterima
        $onlineResp = $this->actingAs($this->hrd, 'hrd')
            ->post("/hrd/kandidat/{$lamaran->id_lamaran}/jadwalkan", [
                'tanggal_wawancara' => '2026-12-10T10:00',
                'format_wawancara' => 'Online',
                'link_meeting' => 'https://meet.google.com/online-only',
                'interviewer' => 'HR Manager',
            ]);
        $onlineResp->assertRedirect('/hrd/manajemen-kandidat');
        $this->assertDatabaseHas('jadwal_wawancara', [
            'id_lamaran' => $lamaran->id_lamaran,
            'format_wawancara' => 'Online',
        ]);
    }

    /**
     * HRD 26 & HRD 28: Kata kunci multi-kata dapat disimpan dan jumlah keyword Kelola Job sinkron dengan Konfigurasi Penilaian
     */
    public function test_hrd26_dan_hrd28_konfigurasi_keyword_multikata_sinkron_dengan_kelola_job()
    {
        Storage::fake('local');

        $payload = [
            'thresholds' => [
                ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '65%'],
                ['label' => 'Skor Auto-Reject', 'key' => 'auto_reject', 'value' => '35%'],
                ['label' => 'Skor Minimum tanpa Screening', 'key' => 'auto_pass', 'value' => '90%'],
            ],
            'categories' => [
                ['name' => 'Pendidikan', 'weight' => '25%', 'chips' => ['S1', 'SISTEM INFORMASI']],
                ['name' => 'Technical Skills', 'weight' => '75%', 'chips' => ['Laravel', 'React', 'SQL']],
            ],
        ];

        $saveResp = $this->actingAs($this->hrd, 'hrd')
            ->post('/hrd/konfigurasi-penilaian', $payload);
        $saveResp->assertSessionHas('success');

        // Buka Lowongan (create) dan Edit Lowongan harus menampilkan total 5 keyword & threshold sesuai konfigurasi tersimpan
        $createResp = $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/lowongan/create');
        $createResp->assertStatus(200);
        $createResp->assertInertia(fn (Assert $page) => $page
            ->component('HRD/EditLowongan')
            ->where('atsConfig.active_keywords_count', 5)
            ->where('atsConfig.min_screening', '65%')
            ->where('atsConfig.auto_reject', '35%')
        );

        $editResp = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/lowongan/{$this->lowongan->id_lowongan}/edit");
        $editResp->assertStatus(200);
        $editResp->assertInertia(fn (Assert $page) => $page
            ->component('HRD/EditLowongan')
            ->where('atsConfig.active_keywords_count', 5)
            ->where('atsConfig.min_screening', '65%')
        );
    }

    /**
     * HRD 27: Cetak Laporan dari Manajemen Data hanya mencetak data yang dipilih melalui checkbox (?ids=...)
     */
    public function test_hrd27_cetak_laporan_hanya_mencetak_data_yang_dicentang()
    {
        $lamaran1 = Lamaran::create([
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-01',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 90.0,
        ]);

        $lamaran2 = Lamaran::create([
            'id_pelamar' => $this->pelamar2->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-02',
            'status_lamaran' => 'Diterima',
            'skor_kecocokan' => 85.0,
        ]);

        JadwalWawancara::create([
            'id_lamaran' => $lamaran1->id_lamaran,
            'tanggal_wawancara' => '2026-12-08 10:00:00',
            'lokasi' => 'Google Meet',
            'interviewer' => 'HR',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
        ]);

        JadwalWawancara::create([
            'id_lamaran' => $lamaran2->id_lamaran,
            'tanggal_wawancara' => '2026-12-09 10:00:00',
            'lokasi' => 'Google Meet',
            'interviewer' => 'HR',
            'status_wawancara' => 'Terjadwal',
            'format_wawancara' => 'Online',
        ]);

        // Pilih hanya lamaran 1 di Laporan Pelamar
        $respPelamar = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/laporan/pelamar?format=print&ids={$lamaran1->id_lamaran}");
        $respPelamar->assertStatus(200);
        $respPelamar->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Laporan/Pelamar')
            ->has('laporan', 1)
            ->where('laporan.0.id_lamaran', $lamaran1->id_lamaran)
        );

        // Pilih hanya lamaran 2 di Laporan Wawancara
        $respWawancara = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/laporan/wawancara?format=print&ids={$lamaran2->id_lamaran}");
        $respWawancara->assertStatus(200);
        $respWawancara->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Laporan/Wawancara')
            ->has('laporan', 1)
            ->where('laporan.0.id_lamaran', $lamaran2->id_lamaran)
        );

        // Pilih hanya lamaran 1 di Laporan Diterima
        $respDiterima = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/laporan/diterima?format=print&ids={$lamaran1->id_lamaran}");
        $respDiterima->assertStatus(200);
        $respDiterima->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Laporan/Diterima')
            ->has('laporan', 1)
            ->where('laporan.0.id_lamaran', $lamaran1->id_lamaran)
        );
    }

    /**
     * Pelamar 12: Pelamar menginput link social media saat apply job dan tersimpan serta tampil untuk HRD
     */
    public function test_pelamar12_input_link_social_media_saat_apply_job()
    {
        Storage::fake('local');

        $pdf = UploadedFile::fake()->create('cv_andi.pdf', 100, 'application/pdf');

        $applyResp = $this->actingAs($this->pelamar1, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $pdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'linkedin.com/in/andi-wijaya'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://github.com/andiwijaya'],
                ],
            ]);

        $applyResp->assertRedirect('/pelamar/dashboard');

        $this->assertDatabaseHas('sosial_media', [
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'platform' => 'LinkedIn',
            'link_sosmed' => 'https://linkedin.com/in/andi-wijaya',
        ]);

        $this->assertDatabaseHas('sosial_media', [
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'platform' => 'GitHub',
            'link_sosmed' => 'https://github.com/andiwijaya',
        ]);

        $lamaran = Lamaran::where('id_pelamar', $this->pelamar1->id_pelamar)->firstOrFail();

        // HRD melihat link sosial media di Detail Pelamar
        $detailResp = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/{$lamaran->id_lamaran}/detail");
        $detailResp->assertStatus(200);
        $detailResp->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->has('lamaran.pelamar.sosial_media', 2)
        );

        // Pelamar membuka halaman job lagi -> link sosial media terisi otomatis
        $jobShowResp = $this->actingAs($this->pelamar1, 'pelamar')
            ->get("/jobs/{$this->lowongan->id_lowongan}");
        $jobShowResp->assertStatus(200);
        $jobShowResp->assertInertia(fn (Assert $page) => $page
            ->component('Jobs/Show')
            ->has('pelamarSosialMedia', 2)
        );
    }

    /**
     * Pelamar 9 (Hardening): PDF stream terkompresi tanpa teks / biner menghasilkan skor 0%,
     * sedangkan kata kunci multi-kata pada Konfigurasi Penilaian terdeteksi akurat
     */
    public function test_pelamar9_compressed_blank_pdf_skor_nol_dan_keyword_konfigurasi_cocok()
    {
        Storage::fake('local');

        // Simpan keyword konfigurasi termasuk multi-kata
        $this->actingAs($this->hrd, 'hrd')->post('/hrd/konfigurasi-penilaian', [
            'thresholds' => [
                ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '60%'],
            ],
            'categories' => [
                ['name' => 'Pendidikan', 'weight' => '100%', 'chips' => ['SISTEM INFORMASI', 'SQL']],
            ],
        ])->assertSessionHas('success');

        // 1. PDF dengan compressed stream kosong / whitespace + binary noise stream
        $emptyCompressed = gzcompress("BT /F1 12 Tf 72 720 Td (   ) Tj ET");
        $binaryNoise = gzcompress("\x00\x01\xFF(fake)'(noise)\"\x10\x11");
        $blankPdfBytes = "%PDF-1.4\n1 0 obj<</Length " . strlen($emptyCompressed) . ">>\nstream\n{$emptyCompressed}\nendstream\nendobj\n2 0 obj<</Length " . strlen($binaryNoise) . ">>\nstream\n{$binaryNoise}\nendstream\nendobj\n%%EOF";
        $blankPdf = UploadedFile::fake()->createWithContent('blank_compressed.pdf', $blankPdfBytes);

        $this->actingAs($this->pelamar1, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $blankPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/andi']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaranBlank = Lamaran::where('id_pelamar', $this->pelamar1->id_pelamar)->firstOrFail();
        $this->assertEquals(0.0, (float) $lamaranBlank->skor_kecocokan);

        // 2. PDF dengan isi teks sesuai keyword multi-kata -> skor > 0
        $textCompressed = gzcompress("BT /F1 12 Tf 72 720 Td (Lulusan S1 Sistem Informasi berpengalaman Analyst SQL) Tj ET");
        $goodPdfBytes = "%PDF-1.4\n1 0 obj<</Length " . strlen($textCompressed) . ">>\nstream\n{$textCompressed}\nendstream\nendobj\n%%EOF";
        $goodPdf = UploadedFile::fake()->createWithContent('good_compressed.pdf', $goodPdfBytes);

        $this->actingAs($this->pelamar2, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $goodPdf,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/budi']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaranGood = Lamaran::where('id_pelamar', $this->pelamar2->id_pelamar)->firstOrFail();
        $this->assertGreaterThan(50.0, (float) $lamaranGood->skor_kecocokan);
    }

    /**
     * HRD 29: Konfirmasi hapus data di Manajemen Data menghapus data lamaran dari database
     */
    public function test_hrd29_hapus_data_manajemen_data_menghapus_dari_database()
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-04',
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 75.0,
        ]);

        $response = $this->actingAs($this->hrd, 'hrd')
            ->delete("/hrd/manajemen-data/{$lamaran->id_lamaran}");

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Data pelamar berhasil dihapus.');

        $this->assertDatabaseMissing('lamaran', [
            'id_lamaran' => $lamaran->id_lamaran,
        ]);
    }

    /**
     * HRD 30: Tombol kembali pada Detail Pelamar yang dibuka dari Dashboard HRD mengarah ke Dashboard
     */
    public function test_hrd30_detail_pelamar_dari_dashboard_kembali_ke_dashboard()
    {
        $lamaran = Lamaran::create([
            'id_pelamar' => $this->pelamar1->id_pelamar,
            'id_lowongan' => $this->lowongan->id_lowongan,
            'tanggal_lamaran' => '2026-12-04',
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 82.0,
        ]);

        // Dari Dashboard (?from=dashboard) -> backUrl ke /hrd/dashboard
        $fromDashboard = $this->actingAs($this->hrd, 'hrd')
            ->get("/hrd/kandidat/{$lamaran->id_lamaran}/detail?from=dashboard");
        $fromDashboard->assertStatus(200);
        $fromDashboard->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->where('backUrl', '/hrd/dashboard')
        );

        // Dari Referer Dashboard tanpa query param -> backUrl ke /hrd/dashboard
        $fromReferer = $this->actingAs($this->hrd, 'hrd')
            ->from('/hrd/dashboard')
            ->get("/hrd/kandidat/{$lamaran->id_lamaran}/detail");
        $fromReferer->assertStatus(200);
        $fromReferer->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->where('backUrl', '/hrd/dashboard')
        );

        // Dari Manajemen Kandidat -> backUrl tetap ke /hrd/manajemen-kandidat
        $fromKandidat = $this->actingAs($this->hrd, 'hrd')
            ->from('/hrd/manajemen-kandidat')
            ->get("/hrd/kandidat/{$lamaran->id_lamaran}/detail");
        $fromKandidat->assertStatus(200);
        $fromKandidat->assertInertia(fn (Assert $page) => $page
            ->component('HRD/Kandidat/DetailPelamar')
            ->where('backUrl', '/hrd/manajemen-kandidat')
        );
    }

    /**
     * HRD 31: Kategori dan kata kunci konfigurasi penilaian tersimpan ke tabel kategori dan kata_kunci
     */
    public function test_hrd31_kategori_dan_kata_kunci_tersimpan_di_database()
    {
        Storage::fake('local');

        $payload = [
            'thresholds' => [
                ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '68%'],
                ['label' => 'Skor Auto-Reject', 'key' => 'auto_reject', 'value' => '38%'],
                ['label' => 'Skor Minimum tanpa Screening', 'key' => 'auto_pass', 'value' => '88%'],
            ],
            'categories' => [
                ['name' => 'Pendidikan', 'weight' => '25%', 'chips' => ['S1', 'SISTEM INFORMASI']],
                ['name' => 'Technical Skills', 'weight' => '75%', 'chips' => ['Laravel', 'React']],
            ],
        ];

        $saveResp = $this->actingAs($this->hrd, 'hrd')
            ->post('/hrd/konfigurasi-penilaian', $payload);
        $saveResp->assertRedirect();
        $saveResp->assertSessionHas('success', 'Konfigurasi penilaian berhasil disimpan.');

        $this->assertDatabaseHas('konfigurasi', [
            'Skor_min' => 68,
            'Skor_gagal_otomatis' => 38,
            'Skor_lolos_otomatis' => 88,
        ]);

        $this->assertDatabaseHas('kategori', [
            'nama_kategori' => 'Pendidikan',
            'bobot' => '25%',
            'urutan' => '1',
        ]);
        $this->assertDatabaseHas('kategori', [
            'nama_kategori' => 'Technical Skills',
            'bobot' => '75%',
            'urutan' => '2',
        ]);

        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'S1']);
        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'SISTEM INFORMASI']);
        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'Laravel']);
        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'React']);

        // Simpan ulang dengan data baru -> data lama diganti bersih tanpa duplikat/sisa
        $updatePayload = [
            'thresholds' => [
                ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '72%'],
                ['label' => 'Skor Auto-Reject', 'key' => 'auto_reject', 'value' => '42%'],
                ['label' => 'Skor Minimum tanpa Screening', 'key' => 'auto_pass', 'value' => '90%'],
            ],
            'categories' => [
                ['name' => 'Pendidikan', 'weight' => '40%', 'chips' => ['S2']],
                ['name' => 'Technical Skills', 'weight' => '60%', 'chips' => ['PostgreSQL']],
            ],
        ];

        $this->actingAs($this->hrd, 'hrd')
            ->post('/hrd/konfigurasi-penilaian', $updatePayload)
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kata_kunci', ['kata_kunci' => 'SISTEM INFORMASI']);
        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'S2']);
        $this->assertDatabaseHas('kata_kunci', ['kata_kunci' => 'PostgreSQL']);

        // Hapus file JSON agar memastikan GET memuat langsung dari database
        Storage::disk('local')->delete('konfigurasi_penilaian.json');

        $reloadResp = $this->actingAs($this->hrd, 'hrd')
            ->get('/hrd/konfigurasi-penilaian');
        $reloadResp->assertStatus(200);
        $reloadResp->assertInertia(fn (Assert $page) => $page
            ->component('HRD/KonfigurasiPenilaian')
            ->where('thresholds.0.value', '72%')
            ->where('categories.0.name', 'Pendidikan')
            ->where('categories.0.weight', '40%')
            ->where('categories.0.chips', ['S2'])
            ->where('categories.1.chips', ['PostgreSQL'])
        );
    }

    /**
     * Ekstraksi PDF berbasis Identity-H / ToUnicode CMap (seperti Microsoft Print to PDF / Word)
     * tetap terbaca akurat dan tidak 0%.
     */
    public function test_tounicode_cmap_hex_pdf_terbaca_dan_mendapat_skor(): void
    {
        Storage::fake('local');

        $this->actingAs($this->hrd, 'hrd')->post('/hrd/konfigurasi-penilaian', [
            'thresholds' => [
                ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '60%'],
            ],
            'categories' => [
                ['name' => 'Pendidikan', 'weight' => '100%', 'chips' => ['SISTEM INFORMASI', 'SQL']],
            ],
        ])->assertSessionHas('success');

        // Bangun PDF valid dengan ToUnicode CMap & hex glyph IDs [<0001><0002>...] TJ
        // Mapping: 0001='S', 0002='I', 0003='T', 0004='E', 0005='M', 0006=' ', 0007='N', 0008='F',
        //          0009='O', 000A='R', 000B='A', 000C='Q', 000D='L', 000E='Y'
        // Teks: "SISTEM INFORMASI ANALYST SQL"
        $cmap = "/CIDInit /ProcSet findresource begin\n"
            . "12 dict begin begincmap\n"
            . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
            . "/CMapName /Adobe-Identity-UCS def /CMapType 2 def\n"
            . "1 begincodespacerange <0000> <FFFF> endcodespacerange\n"
            . "14 beginbfchar\n"
            . "<0001> <0053> <0002> <0049> <0003> <0054> <0004> <0045> <0005> <004D>\n"
            . "<0006> <0020> <0007> <004E> <0008> <0046> <0009> <004F> <000A> <0052>\n"
            . "<000B> <0041> <000C> <0051> <000D> <004C> <000E> <0059>\n"
            . "endbfchar endcmap CMapName currentdict /CMap defineresource pop end end";

        $hexText = '<0001><0002><0001><0003><0004><0005><0006>'
            . '<0002><0007><0008><0009><000A><0005><000B><0001><0002><0006>'
            . '<000B><0007><000B><000D><000E><0001><0003><0006>'
            . '<0001><000C><000D>';
        $contentStream = gzcompress("BT /F1 12 Tf 72 720 Td [{$hexText}] TJ ET");

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Count 1 /Kids [3 0 R] >>",
            3 => "<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type0 /BaseFont /CustomFont /Encoding /Identity-H /ToUnicode 5 0 R >>",
            5 => "<< /Length " . strlen($cmap) . " >>\nstream\n{$cmap}\nendstream",
            6 => "<< /Filter /FlateDecode /Length " . strlen($contentStream) . " >>\nstream\n{$contentStream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($objects as $num => $_) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        $uploaded = UploadedFile::fake()->createWithContent('cv_identity_h.pdf', $pdf);

        $this->actingAs($this->pelamar1, 'pelamar')
            ->post("/pelamar/jobs/{$this->lowongan->id_lowongan}/apply", [
                'file_dokumen' => $uploaded,
                'jenis_dokumen' => 'CV / Resume',
                'sosial_media' => [['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/andi']],
            ])->assertRedirect('/pelamar/dashboard');

        $lamaran = Lamaran::where('id_pelamar', $this->pelamar1->id_pelamar)->firstOrFail();
        $this->assertGreaterThan(50.0, (float) $lamaran->skor_kecocokan);
    }
}
