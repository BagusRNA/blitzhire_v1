<?php

namespace App\Services;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Konfigurasi;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class ScoringService
{
    /**
     * Extract text content from a PDF file.
     *
     * @param string $filePath
     * @return string
     */
    public function extractTextFromPdf(string $filePath): string
    {
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return '';
        }

        $content = @file_get_contents($filePath);
        if ($content === false || strlen($content) === 0) {
            return '';
        }

        $isPdf = str_starts_with(ltrim($content), '%PDF-');

        if ($isPdf) {
            try {
                $parser = new Parser();
                $pdf = $parser->parseContent($content);
                return $this->normalizeExtractedText((string) $pdf->getText());
            } catch (\Throwable $e) {
                // Fall back to lightweight stream extraction for minimal/malformed synthetic PDFs
            }
        }

        return $this->extractTextFromRawStreams($content, $isPdf);
    }

    private function extractTextFromRawStreams(string $content, bool $isPdf): string
    {
        $text = '';

        // Check for PDF stream blocks and extract text operators (Tj / TJ / ' / ")
        if (preg_match_all('#stream(?:\r\n|\n|\r)(.*?)(?:\r\n|\n|\r)?endstream#s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                $data = $this->decompressPdfStream($stream);

                // Skip binary streams (e.g. embedded images/fonts) that do not contain genuine PDF text blocks
                $hasBinaryBytes = preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $data) === 1;
                $hasTextBlock = preg_match('/(?:^|\s)BT(?:\s|$).*?(?:^|\s)ET(?:\s|$)/s', $data) === 1;
                if ($hasBinaryBytes && !$hasTextBlock) {
                    continue;
                }

                $text .= ' ' . $this->extractOperatorsFromStreamData($data);
            }
        }

        // Also check uncompressed page text outside stream blocks if any
        if ($isPdf && empty(trim($text))) {
            $text .= ' ' . $this->extractOperatorsFromStreamData($content);
        }

        // Only fall back to plain-text cleaning for non-PDF mock files (never for blank %PDF- files)
        if (!$isPdf && empty(trim($text))) {
            $clean = preg_replace('/[^\x20-\x7E\r\n\t]/', ' ', $content);
            $clean = trim(preg_replace('/\s+/', ' ', (string) $clean));
            if (strlen($clean) > 0) {
                $text = $clean;
            }
        }

        return $this->normalizeExtractedText($text);
    }

    private function decompressPdfStream(string $stream): string
    {
        foreach ([$stream, trim($stream, "\r\n")] as $candidate) {
            $uncompressed = @gzuncompress($candidate);
            if ($uncompressed !== false) {
                return $uncompressed;
            }

            $inflated = @gzinflate($candidate);
            if ($inflated !== false) {
                return $inflated;
            }
        }

        return $stream;
    }

    private function extractOperatorsFromStreamData(string $data): string
    {
        $text = '';

        // Extract literal string operators: (text) Tj, (text) ', (text) "
        if (preg_match_all('#\(((?:\\\\.|[^\\\\)])*)\)\s*(?:Tj|\'|")#s', $data, $textMatches)) {
            foreach ($textMatches[1] as $rawStr) {
                $decoded = $this->unescapePdfString($rawStr);
                if ($decoded !== '') {
                    $text .= ' ' . $decoded;
                }
            }
        }

        // Extract hex string operators: <48656C6C6F> Tj
        if (preg_match_all('#<([0-9A-Fa-f\s]+)>\s*(?:Tj|\'|")#s', $data, $hexMatches)) {
            foreach ($hexMatches[1] as $rawHex) {
                $decoded = $this->decodePdfHexString($rawHex);
                if ($decoded !== '') {
                    $text .= ' ' . $decoded;
                }
            }
        }

        // Extract array text operators: [(text) -20 <hex>] TJ
        if (preg_match_all('#\[(.*?)\]\s*TJ#s', $data, $arrayMatches)) {
            foreach ($arrayMatches[1] as $arr) {
                if (preg_match_all('#\(((?:\\\\.|[^\\\\)])*)\)|<([0-9A-Fa-f\s]+)>#s', $arr, $subMatches, PREG_SET_ORDER)) {
                    foreach ($subMatches as $subMatch) {
                        $decoded = !empty($subMatch[1])
                            ? $this->unescapePdfString($subMatch[1])
                            : $this->decodePdfHexString($subMatch[2] ?? '');
                        if ($decoded !== '') {
                            $text .= ' ' . $decoded;
                        }
                    }
                }
            }
        }

        return $text;
    }

    private function decodePdfHexString(string $hex): string
    {
        $hex = preg_replace('/\s+/', '', $hex);
        if ($hex === '' || $hex === null) {
            return '';
        }
        if (strlen($hex) % 2 !== 0) {
            $hex .= '0';
        }

        $bytes = @hex2bin($hex);
        if ($bytes === false || $bytes === '') {
            return '';
        }

        // Handle UTF-16BE strings when BOM is present
        if (str_starts_with($bytes, "\xFE\xFF") && function_exists('mb_convert_encoding')) {
            $utf8 = @mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
            return is_string($utf8) ? trim($utf8) : '';
        }

        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $bytes);
        return trim((string) $clean);
    }

    private function normalizeExtractedText(string $text): string
    {
        $text = str_replace(
            ["\xEF\xAC\x81", "\xEF\xAC\x82", "\xEF\xAC\x80", "\xEF\xAC\x83", "\xEF\xAC\x84", "\xC2\xAD", "\xE2\x80\x8B", "\xEF\xBB\xBF"],
            ['fi', 'fl', 'ff', 'ffi', 'ffl', '', '', ''],
            $text
        );

        $collapsed = @preg_replace('/\s+/u', ' ', $text);
        if ($collapsed === null) {
            $collapsed = preg_replace('/\s+/', ' ', $text);
        }

        return trim((string) $collapsed);
    }

    private function unescapePdfString(string $str): string
    {
        $clean = str_replace(
            ["\0", '\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'],
            ['', '(', ')', '\\', "\n", "\r", "\t"],
            $str
        );

        // Strip UTF-16BE BOM prefix and non-printable control characters
        $clean = ltrim($clean, "\xFE\xFF");
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean);

        return trim($clean);
    }

    /**
     * Calculate score (skor_kecocokan) based on extracted CV text and job requirements.
     *
     * @param Lamaran $lamaran
     * @param string $extractedCvText
     * @return float
     */
    public function calculateScore(Lamaran $lamaran, string $extractedCvText): float
    {
        $trimmedCv = trim($extractedCvText);

        // Pelamar 9: Jika isi CV kosong atau tidak memiliki teks kata yang bermakna, skor kecocokan adalah 0%
        if (empty($trimmedCv) || !preg_match('/[a-zA-Z0-9]{2,}/', $trimmedCv)) {
            $lamaran->update(['skor_kecocokan' => 0.0]);
            return 0.0;
        }

        $lowongan = $lamaran->lowongan;
        if (!$lowongan) {
            $lowongan = Lowongan::find($lamaran->id_lowongan);
        }

        if (!$lowongan) {
            $lamaran->update(['skor_kecocokan' => 0.0]);
            return 0.0;
        }

        // Kumpulkan kata kunci dari posisi, kualifikasi, deskripsi, dan konfigurasi penilaian
        $keywords = [];
        $stopwords = [
            'dengan', 'untuk', 'dalam', 'yang', 'serta', 'dapat', 'memiliki', 'adalah',
            'atau', 'dari', 'pada', 'sebagai', 'minimal', 'pengalaman', 'mampu', 'bekerja',
            'secara', 'baik', 'akan', 'oleh', 'dan', 'di', 'ke', 'the', 'and', 'for',
            'with', 'are', 'this', 'that', 'from', 'into', 'have', 'has', 'tahun',
        ];

        // 1. Dari posisi lowongan
        $posisi = $lowongan->posisi ?? $lowongan->judul_lowongan ?? '';
        foreach (preg_split('/[\s,;.()\/-]+/', mb_strtolower($posisi, 'UTF-8')) as $word) {
            $word = trim($word);
            if (strlen($word) >= 2 && !in_array($word, $stopwords)) {
                $keywords[] = $word;
            }
        }

        // 2. Dari kualifikasi lowongan
        if (!empty($lowongan->kualifikasi)) {
            $tokens = preg_split('/[\s,;.()\/:\r\n-]+/', mb_strtolower($lowongan->kualifikasi, 'UTF-8'));
            foreach ($tokens as $token) {
                $token = trim($token);
                if (strlen($token) >= 2 && !in_array($token, $stopwords)) {
                    $keywords[] = $token;
                }
            }
        }

        // 3. Dari deskripsi lowongan
        if (!empty($lowongan->deskripsi)) {
            $words = preg_split('/[\s,;.()\/:\r\n-]+/', mb_strtolower($lowongan->deskripsi, 'UTF-8'));
            foreach ($words as $w) {
                $w = trim($w);
                if (strlen($w) > 3 && !in_array($w, $stopwords)) {
                    $keywords[] = $w;
                }
            }
        }

        // 4. Dari Konfigurasi Kata Kunci HRD (prioritas DB, fallback konfigurasi_penilaian.json)
        $loadedConfigFromDb = false;
        $konfigurasi = Konfigurasi::where('id_lowongan', $lowongan->id_lowongan)
            ->whereHas('kategori')
            ->first()
            ?? Konfigurasi::whereNull('id_lowongan')
                ->whereHas('kategori')
                ->first()
            ?? Konfigurasi::whereHas('kategori')->first();

        if ($konfigurasi) {
            $kategoriList = $konfigurasi->kategori()->with('kataKunci')->get();
            foreach ($kategoriList as $kategori) {
                foreach ($kategori->kataKunci as $kk) {
                    $kWord = mb_strtolower(trim($kk->kata_kunci), 'UTF-8');
                    if (!empty($kWord)) {
                        $keywords[] = $kWord;
                        $loadedConfigFromDb = true;
                    }
                }
            }
        }

        if (!$loadedConfigFromDb && Storage::disk('local')->exists('konfigurasi_penilaian.json')) {
            $savedConfig = json_decode(Storage::disk('local')->get('konfigurasi_penilaian.json'), true);
            if (!empty($savedConfig['categories']) && is_array($savedConfig['categories'])) {
                foreach ($savedConfig['categories'] as $cat) {
                    foreach ($cat['chips'] ?? [] as $chip) {
                        $chipWord = mb_strtolower(trim((string) $chip), 'UTF-8');
                        if (!empty($chipWord)) {
                            $keywords[] = $chipWord;
                        }
                    }
                }
            }
        }

        // Fallback minimal hanya jika lowongan belum memiliki keyword sama sekali
        if (empty($keywords)) {
            $keywords = ['laravel', 'react', 'php', 'javascript', 'sql', 'figma', 'html', 'css'];
        }

        $keywords = array_values(array_unique($keywords));

        $lowerCv = mb_strtolower($trimmedCv, 'UTF-8');
        $matchedCount = 0;
        $totalKeywords = count($keywords);

        foreach ($keywords as $kw) {
            $pattern = '/(?<![a-z0-9])' . preg_quote($kw, '/') . '(?![a-z0-9])/i';
            if (preg_match($pattern, $lowerCv)) {
                $matchedCount++;
            }
        }

        if ($matchedCount === 0) {
            $score = 0.0;
        } else {
            // Hitung persentase kecocokan secara proporsional terhadap isi CV
            $ratio = $matchedCount / max(1, min($totalKeywords, 15));
            $score = round(min(100.0, $ratio * 100), 1);
        }

        $lamaran->update(['skor_kecocokan' => $score]);
        return $score;
    }
}
