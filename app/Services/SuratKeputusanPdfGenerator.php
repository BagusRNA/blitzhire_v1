<?php

namespace App\Services;

use App\Models\Lamaran;
use Carbon\Carbon;

class SuratKeputusanPdfGenerator
{
    /**
     * Generate a valid single-page A4 PDF document for Surat Keputusan Penerimaan.
     */
    public function generate(Lamaran $lamaran): string
    {
        $lamaran->loadMissing(['pelamar', 'lowongan']);

        $namaPelamar = $lamaran->pelamar->nama_lengkap ?? 'Kandidat';
        $refNo = '#' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT);
        $posisi = $lamaran->lowongan->judul_lowongan ?? $lamaran->lowongan->posisi ?? 'Frontend Engineer';
        $departemen = $lamaran->lowongan->departemen ?? 'Engineering';
        $tipe = $lamaran->lowongan->tipe_pekerjaan ?? 'Full-Time';
        $tanggalKeputusan = Carbon::parse($lamaran->updated_at ?? now())->translatedFormat('d F Y');
        $tanggalCetak = Carbon::now()->translatedFormat('d F Y');
        $nomorSurat = 'Nomor: SK/HRD/CBN/' . date('Y') . '/' . $refNo;

        $logo = $this->loadLogoXObject();
        $lines = [];
        $y = 770;

        // Kop surat
        if ($logo) {
            $lines[] = sprintf("q %.2F 0 0 %.2F 55 %.2F cm /Im1 Do Q", 46, 46 * ($logo['height'] / $logo['width']), $y - 17);
            $lines[] = $this->text(109, $y + 1, 'F2', 13, 'CYBERS BLITZ');
            $lines[] = $this->text(109, $y - 14, 'F2', 13, 'NUSANTARA');
        } else {
            $lines[] = $this->text(55, $y, 'F2', 16, 'CYBERS BLITZ NUSANTARA');
        }
        $lines[] = $this->text(315, $y + 4, 'F1', 8.5, 'PT CYBERS BLITZ NUSANTARA');
        $lines[] = $this->text(315, $y - 8, 'F1', 8, 'Menara Blitz Lt. 18, Jakarta Selatan 12190');
        $lines[] = $this->text(315, $y - 19, 'F1', 8, 'Email: hr@cybersblitz.id | Web: https://cybersblitz.id');

        // Double divider line
        $lines[] = "1.5 w 55 735 m 540 735 l S";
        $lines[] = "0.6 w 55 732 m 540 732 l S";

        // Judul surat
        $lines[] = $this->centeredText(702, 'F4', 13.5, 'SURAT KEPUTUSAN PENERIMAAN KARYAWAN');
        $lines[] = $this->centeredText(685, 'F3', 10.5, $nomorSurat);

        // Paragraf pembuka
        $y = 648;
        $intro = 'Berdasarkan hasil evaluasi kualifikasi, berkas administrasi, serta rangkaian tahapan seleksi wawancara dan uji kompetensi yang telah dilaksanakan, Direksi dan Manajemen PT Cybers Blitz Nusantara dengan ini memutuskan:';
        foreach ($this->wrapText($intro, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        // Detail kandidat
        $y -= 8;
        $rows = [
            ['Nama Lengkap', $namaPelamar, 'F4'],
            ['Nomor Referensi', $refNo, 'F3'],
            ['Posisi Diterima', $posisi, 'F4'],
            ['Departemen', $departemen, 'F3'],
            ['Tipe Pekerjaan', $tipe, 'F3'],
            ['Tanggal Keputusan', $tanggalKeputusan, 'F3'],
        ];

        foreach ($rows as [$label, $value, $valFont]) {
            $lines[] = $this->text(70, $y, 'F3', 11, $label);
            $lines[] = $this->text(210, $y, 'F3', 11, ':');
            $lines[] = $this->text(225, $y, $valFont, 11, $value);
            $y -= 19;
        }

        // Paragraf penutup
        $y -= 10;
        $p1 = 'Dinyatakan RESMI DITERIMA sebagai bagian dari keluarga besar PT Cybers Blitz Nusantara. Keputusan ini bersifat mutlak dan mulai berlaku sejak tanggal ditetapkan.';
        foreach ($this->wrapText($p1, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        $y -= 8;
        $p2 = 'Rincian perjanjian kerja, hak dan kewajiban, serta jadwal onboarding hari pertama kerja akan disampaikan lebih lanjut oleh Divisi Human Resources Development (HRD).';
        foreach ($this->wrapText($p2, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        // Tanda tangan
        $sigY = min($y - 36, 300);
        $lines[] = $this->text(75, $sigY, 'F3', 11, 'Kandidat yang Diterima,');
        $lines[] = $this->text(345, $sigY, 'F3', 11, 'Jakarta, ' . $tanggalCetak);
        $lines[] = $this->text(345, $sigY - 15, 'F3', 11, 'Human Resources Department');

        $lines[] = $this->text(75, $sigY - 75, 'F4', 11, $namaPelamar);
        $lines[] = $this->text(345, $sigY - 75, 'F4', 11, 'HRD Manager');
        $lines[] = $this->text(345, $sigY - 90, 'F3', 10.5, 'PT Cybers Blitz Nusantara');

        $stream = implode("\n", $lines) . "\n";

        return $this->assemblePdf($stream, $logo);
    }

    /**
     * Generate a valid single-page A4 PDF document for Surat Keputusan Tidak Diterima.
     */
    public function generateRejection(Lamaran $lamaran, string $tahap = 'Seleksi', ?string $catatan = null): string
    {
        $lamaran->loadMissing(['pelamar', 'lowongan']);

        $namaPelamar = $lamaran->pelamar->nama_lengkap ?? 'Kandidat';
        $refNo = '#' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT);
        $posisi = $lamaran->lowongan->judul_lowongan ?? $lamaran->lowongan->posisi ?? 'Posisi yang Dilamar';
        $departemen = $lamaran->lowongan->departemen ?? 'Engineering';
        $tipe = $lamaran->lowongan->tipe_pekerjaan ?? 'Full-Time';
        $tanggalKeputusan = Carbon::parse($lamaran->updated_at ?? now())->locale('id')->translatedFormat('d F Y');
        $tanggalCetak = Carbon::now()->locale('id')->translatedFormat('d F Y');
        $nomorSurat = 'Nomor: SK-TL/HRD/CBN/' . date('Y') . '/' . $refNo;

        $logo = $this->loadLogoXObject();
        $lines = [];
        $y = 770;

        // Kop surat
        if ($logo) {
            $lines[] = sprintf("q %.2F 0 0 %.2F 55 %.2F cm /Im1 Do Q", 46, 46 * ($logo['height'] / $logo['width']), $y - 17);
            $lines[] = $this->text(109, $y + 1, 'F2', 13, 'CYBERS BLITZ');
            $lines[] = $this->text(109, $y - 14, 'F2', 13, 'NUSANTARA');
        } else {
            $lines[] = $this->text(55, $y, 'F2', 16, 'CYBERS BLITZ NUSANTARA');
        }
        $lines[] = $this->text(315, $y + 4, 'F1', 8.5, 'PT CYBERS BLITZ NUSANTARA');
        $lines[] = $this->text(315, $y - 8, 'F1', 8, 'Menara Blitz Lt. 18, Jakarta Selatan 12190');
        $lines[] = $this->text(315, $y - 19, 'F1', 8, 'Email: hr@cybersblitz.id | Web: https://cybersblitz.id');

        // Double divider line
        $lines[] = "1.5 w 55 735 m 540 735 l S";
        $lines[] = "0.6 w 55 732 m 540 732 l S";

        // Judul surat
        $lines[] = $this->centeredText(702, 'F4', 13.5, 'SURAT PEMBERITAHUAN HASIL SELEKSI');
        $lines[] = $this->centeredText(685, 'F3', 10.5, $nomorSurat);

        // Paragraf pembuka
        $y = 648;
        $intro = 'Terima kasih atas waktu, minat, serta partisipasi Anda dalam mengikuti proses rekrutmen di PT Cybers Blitz Nusantara. Berdasarkan hasil evaluasi kualifikasi dan tahapan ' . $tahap . ' yang telah dilaksanakan, manajemen dengan ini menyampaikan:';
        foreach ($this->wrapText($intro, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        // Detail kandidat
        $y -= 8;
        $rows = [
            ['Nama Lengkap', $namaPelamar, 'F4'],
            ['Nomor Referensi', $refNo, 'F3'],
            ['Posisi Dilamar', $posisi, 'F4'],
            ['Departemen', $departemen, 'F3'],
            ['Tipe Pekerjaan', $tipe, 'F3'],
            ['Tahap Evaluasi', $tahap, 'F3'],
            ['Tanggal Keputusan', $tanggalKeputusan, 'F3'],
            ['Status Seleksi', 'BELUM DAPAT DITERIMA', 'F4'],
        ];

        foreach ($rows as [$label, $value, $valFont]) {
            $lines[] = $this->text(70, $y, 'F3', 11, $label);
            $lines[] = $this->text(210, $y, 'F3', 11, ':');
            $lines[] = $this->text(225, $y, $valFont, 11, $value);
            $y -= 19;
        }

        // Paragraf penutup
        $y -= 10;
        $p1 = 'Dengan berat hati kami sampaikan bahwa untuk saat ini lamaran Anda BELUM DAPAT DITERIMA ke tahap berikutnya maupun bergabung pada posisi tersebut. Keputusan ini didasarkan pada pertimbangan kesesuaian kebutuhan tim saat ini.';
        foreach ($this->wrapText($p1, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        if ($catatan !== null && trim($catatan) !== '') {
            $y -= 6;
            $lines[] = $this->text(55, $y, 'F4', 10.5, 'Catatan Evaluasi HRD:');
            $y -= 15;
            foreach ($this->wrapText(trim($catatan), 86) as $line) {
                $lines[] = $this->text(55, $y, 'F3', 10.5, $line);
                $y -= 15;
            }
        }

        $y -= 8;
        $p2 = 'Keputusan ini tidak mengurangi apresiasi kami terhadap kompetensi serta potensi yang Anda miliki. Kami mendoakan kesuksesan bagi perjalanan karier Anda dan menyambut baik apabila Anda berminat melamar kembali pada lowongan kami di kesempatan mendatang.';
        foreach ($this->wrapText($p2, 86) as $line) {
            $lines[] = $this->text(55, $y, 'F3', 11, $line);
            $y -= 16;
        }

        // Tanda tangan
        $sigY = min($y - 30, 270);
        $lines[] = $this->text(345, $sigY, 'F3', 11, 'Jakarta, ' . $tanggalCetak);
        $lines[] = $this->text(345, $sigY - 15, 'F3', 11, 'Human Resources Department');

        $lines[] = $this->text(345, $sigY - 75, 'F4', 11, 'HRD Manager');
        $lines[] = $this->text(345, $sigY - 90, 'F3', 10.5, 'PT Cybers Blitz Nusantara');

        $stream = implode("\n", $lines) . "\n";

        return $this->assemblePdf($stream, $logo);
    }

    /**
     * Load public/images/logo-cbn-icon-gitlab-dark.png composited on white as a FlateDecode RGB XObject.
     *
     * @return array{width:int, height:int, data:string}|null
     */
    private function loadLogoXObject(): ?array
    {
        $path = public_path('images/logo-cbn-icon-gitlab-dark.png');
        if (!is_file($path) || !extension_loaded('gd') || !function_exists('gzcompress')) {
            return null;
        }

        $src = @imagecreatefrompng($path);
        if (!$src) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            return null;
        }

        $targetW = min(260, $srcW);
        $targetH = max(1, (int) round($srcH * ($targetW / $srcW)));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);

        $raw = '';
        for ($py = 0; $py < $targetH; $py++) {
            for ($px = 0; $px < $targetW; $px++) {
                $rgb = imagecolorat($canvas, $px, $py);
                $raw .= chr(($rgb >> 16) & 0xFF) . chr(($rgb >> 8) & 0xFF) . chr($rgb & 0xFF);
            }
        }

        $compressed = gzcompress($raw, 6);
        if ($compressed === false) {
            return null;
        }

        return [
            'width'  => $targetW,
            'height' => $targetH,
            'data'   => $compressed,
        ];
    }

    private function text(float $x, float $y, string $font, float $size, string $content): string
    {
        $escaped = $this->escapePdfString($content);
        return sprintf("BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET", $font, $size, $x, $y, $escaped);
    }

    private function centeredText(float $y, string $font, float $size, string $content): string
    {
        // Approximate average character width (~0.48 * fontSize) on A4 (595pt)
        $approxWidth = strlen($this->sanitizeAscii($content)) * ($size * 0.48);
        $x = max(55, (595 - $approxWidth) / 2);
        return $this->text($x, $y, $font, $size, $content);
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $wrapped = wordwrap($this->sanitizeAscii($text), $maxChars, "\n", true);
        return explode("\n", $wrapped);
    }

    private function sanitizeAscii(string $text): string
    {
        $text = str_replace(['—', '–', '“', '”', '‘', '’'], ['-', '-', '"', '"', "'", "'"], $text);
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
        return $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);
    }

    private function escapePdfString(string $text): string
    {
        $clean = $this->sanitizeAscii($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    /**
     * @param  array{width:int, height:int, data:string}|null  $logo
     */
    private function assemblePdf(string $contentStream, ?array $logo = null): string
    {
        $xObjectRef = $logo ? " /XObject << /Im1 9 0 R >>" : '';

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R >>{$xObjectRef} >> /Contents 8 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>",
            7 => "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>",
            8 => "<< /Length " . strlen($contentStream) . " >>\nstream\n" . $contentStream . "endstream",
        ];

        if ($logo) {
            $objects[9] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length %d >>\nstream\n%s\nendstream",
                $logo['width'],
                $logo['height'],
                strlen($logo['data']),
                $logo['data']
            );
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
