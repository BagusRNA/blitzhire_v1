@extends('emails.layout')

@section('title', 'Hasil Tahap Wawancara - BlitzHire')
@section('category', 'Hasil Wawancara')

@section('content')
    @if ($passed)
        <div style="display:inline-block; background-color:#dcfce7; color:#166534; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
            Lolos Wawancara
        </div>
        <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
            Selamat! Anda Lolos Tahap Wawancara
        </h1>
    @else
        <div style="display:inline-block; background-color:#fee2e2; color:#991b1b; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
            Belum Lolos Wawancara
        </div>
        <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
            Informasi Hasil Sesi Wawancara Anda
        </h1>
    @endif

    <p style="margin:0 0 14px; font-size:14px; line-height:1.6; color:#3f3f46;">
        Halo <strong>{{ $namaPelamar }}</strong>,
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#f4f4f5; border-radius:8px; padding:16px;">
        <tr>
            <td style="font-size:13px; color:#52525b; padding:4px 0; width:150px;">Nomor Referensi</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:4px 0;">{{ $refNo }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:4px 0;">Posisi Dilamar</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:4px 0;">{{ $posisi }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:4px 0;">Hasil Wawancara</td>
            <td style="font-size:13px; font-weight:700; padding:4px 0; color:{{ $passed ? '#166534' : '#991b1b' }};">
                {{ $passed ? ($isInternship ? 'Lolos ke Status Kandidat' : 'Lolos ke Tahap Penawaran') : 'Tidak Lolos Tahap Wawancara' }}
            </td>
        </tr>
    </table>

    @if ($passed)
        <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Terima kasih telah mengikuti sesi wawancara dengan sangat baik! Berdasarkan hasil evaluasi tim pewawancara, Anda dinyatakan <strong>lolos tahap wawancara</strong> untuk posisi <strong>{{ $posisi }}</strong>.
        </p>

        @if ($catatan)
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#f0fdf4; border-left:4px solid #16a34a; border-radius:4px;">
                <tr>
                    <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#166534;">
                        <strong>Catatan Pewawancara / HRD:</strong><br>{{ $catatan }}
                    </td>
                </tr>
            </table>
        @endif

        <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Lamaran Anda sekarang memasuki tahap <strong>{{ $isInternship ? 'Status Kandidat (kelengkapan dokumen dan keputusan akhir)' : 'Penawaran' }}</strong>. Pantau dashboard pelamar Anda untuk melihat perkembangan dan rincian tahap selanjutnya hingga keputusan akhir.
        </p>
    @else
        <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Terima kasih telah meluangkan waktu untuk mengikuti sesi wawancara posisi <strong>{{ $posisi }}</strong> bersama tim kami. Setelah mempertimbangkan hasil evaluasi secara menyeluruh, mohon maaf saat ini kami belum dapat melanjutkan lamaran Anda ke tahap selanjutnya.
        </p>

        @if ($catatan)
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#fafafa; border-left:4px solid #71717a; border-radius:4px;">
                <tr>
                    <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#3f3f46;">
                        <strong>Catatan Evaluasi:</strong><br>{{ $catatan }}
                    </td>
                </tr>
            </table>
        @endif

        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Kami sangat menghargai usaha dan diskusi selama sesi wawancara. Semoga sukses untuk perjalanan karier Anda, dan silakan lamar kembali jika ada posisi lain yang sesuai di BlitzHire.
        </p>

        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px; background-color:#f4f4f5; border-left:4px solid #52525b; border-radius:4px;">
            <tr>
                <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#3f3f46;">
                    <strong>Surat Pemberitahuan (PDF):</strong> Dokumen resmi pemberitahuan hasil seleksi wawancara sudah terlampir pada email ini.
                </td>
            </tr>
        </table>
    @endif

    <table role="presentation" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td style="border-radius:6px; background-color:#09090b;">
                <a href="{{ $passed ? url('/pelamar/dashboard') : url('/jobs') }}" style="display:inline-block; padding:12px 24px; font-size:13px; font-weight:700; color:#ffffff; text-decoration:none; text-transform:uppercase; letter-spacing:0.6px;">
                    {{ $passed ? 'Buka Dashboard Pelamar' : 'Lihat Lowongan Lainnya' }}
                </a>
            </td>
        </tr>
    </table>
@endsection
