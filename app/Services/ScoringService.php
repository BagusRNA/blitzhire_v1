<?php

namespace App\Services;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Konfigurasi;
use Illuminate\Support\Facades\Storage;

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
        $text = '';

        // Check for PDF stream blocks and extract text operators (Tj / TJ / ' / ")
        if (preg_match_all('#stream(?:\r\n|\n|\r)(.*?)(?:\r\n|\n|\r)?endstream#s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                $data = $stream;
                $decompressed = false;
                $uncompressed = @gzuncompress($stream);
                if ($uncompressed !== false) {
                    $data = $uncompressed;
                    $decompressed = true;
                } else {
                    $inflated = @gzinflate($stream);
                    if ($inflated !== false) {
                        $data = $inflated;
                        $decompressed = true;
                    }
                }

                // Skip binary streams (e.g. embedded images/fonts) that do not contain PDF text blocks
                if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $data) && !str_contains($data, 'BT')) {
                    continue;
                }

                // Extract literal string operators: (text) Tj, (text) ', (text) "
                if (preg_match_all('#\(((?:\\\\.|[^\\\\)])*)\)\s*(?:Tj|\'|")#s', $data, $textMatches)) {
                    foreach ($textMatches[1] as $rawStr) {
                        $decoded = $this->unescapePdfString($rawStr);
                        if ($decoded !== '') {
                            $text .= ' ' . $decoded;
                        }
                    }
                }

                // Extract array text operators: [(text) -20 (more)] TJ
                if (preg_match_all('#\[(.*?)\]\s*TJ#s', $data, $arrayMatches)) {
                    foreach ($arrayMatches[1] as $arr) {
                        if (preg_match_all('#\(((?:\\\\.|[^\\\\)])*)\)#s', $arr, $subMatches)) {
                            foreach ($subMatches[1] as $rawStr) {
                                $decoded = $this->unescapePdfString($rawStr);
                                if ($decoded !== '') {
                                    $text .= ' ' . $decoded;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Also check uncompressed page text outside stream blocks if any
        if ($isPdf && empty(trim($text))) {
            if (preg_match_all('#\(((?:\\\\.|[^\\\\)])*)\)\s*(?:Tj|\'|")#s', $content, $textMatches)) {
                foreach ($textMatches[1] as $rawStr) {
                    $text .= ' ' . $this->unescapePdfString($rawStr);
                }
            }
        }

        // Only fall back to plain-text cleaning for non-PDF mock files (never for blank %PDF- files)
        if (!$isPdf && empty(trim($text))) {
            $clean = preg_replace('/[^\x20-\x7E\r\n\t]/', ' ', $content);
            $clean = trim(preg_replace('/\s+/', ' ', $clean));
            if (strlen($clean) > 0) {
                $text = $clean;
            }
        }

        return trim(preg_replace('/\s+/', ' ', $text));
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
        foreach (preg_split('/[\s,;.()\/-]+/', strtolower($posisi)) as $word) {
            $word = trim($word);
            if (strlen($word) >= 2 && !in_array($word, $stopwords)) {
                $keywords[] = $word;
            }
        }

        // 2. Dari kualifikasi lowongan
        if (!empty($lowongan->kualifikasi)) {
            $tokens = preg_split('/[\s,;.()\/:\r\n-]+/', strtolower($lowongan->kualifikasi));
            foreach ($tokens as $token) {
                $token = trim($token);
                if (strlen($token) >= 2 && !in_array($token, $stopwords)) {
                    $keywords[] = $token;
                }
            }
        }

        // 3. Dari deskripsi lowongan
        if (!empty($lowongan->deskripsi)) {
            $words = preg_split('/[\s,;.()\/:\r\n-]+/', strtolower($lowongan->deskripsi));
            foreach ($words as $w) {
                $w = trim($w);
                if (strlen($w) > 3 && !in_array($w, $stopwords)) {
                    $keywords[] = $w;
                }
            }
        }

        // 4. Dari Konfigurasi Kata Kunci HRD (DB + konfigurasi_penilaian.json) jika ada
        $konfigurasi = Konfigurasi::where('id_lowongan', $lowongan->id_lowongan)->first();
        if ($konfigurasi) {
            $kategoriList = $konfigurasi->kategori()->with('kataKunci')->get();
            foreach ($kategoriList as $kategori) {
                foreach ($kategori->kataKunci as $kk) {
                    $kWord = strtolower(trim($kk->kata_kunci));
                    if (!empty($kWord)) {
                        $keywords[] = $kWord;
                    }
                }
            }
        }

        if (Storage::disk('local')->exists('konfigurasi_penilaian.json')) {
            $savedConfig = json_decode(Storage::disk('local')->get('konfigurasi_penilaian.json'), true);
            if (!empty($savedConfig['categories']) && is_array($savedConfig['categories'])) {
                foreach ($savedConfig['categories'] as $cat) {
                    foreach ($cat['chips'] ?? [] as $chip) {
                        $chipWord = strtolower(trim((string) $chip));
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

        $lowerCv = strtolower($trimmedCv);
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
