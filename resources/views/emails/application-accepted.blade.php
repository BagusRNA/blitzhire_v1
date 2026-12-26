@extends('emails.layout')

@section('title', 'Surat Keputusan Penerimaan - BlitzHire')
@section('category', 'Keputusan Akhir')

@section('content')
    <div style="display:inline-block; background-color:#dcfce7; color:#166534; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
        {{ $isSkUpdate ? 'Dokumen SK Resmi' : 'Resmi Diterima' }}
    </div>

    <h1 style="margin:0 0 12px; font-size:21px; font-weight:700; color:#09090b;">
        @if ($isSkUpdate)
            Surat Keputusan (SK) Resmi Telah Diunggah
        @else
            Selamat! Anda Resmi Diterima
        @endif
    </h1>

    <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#3f3f46;">
        Halo <strong>{{ $namaPelamar }}</strong>,
    </p>

    @if ($isSkUpdate)
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Tim HRD PT Cybers Blitz Nusantara telah mengunggah dokumen <strong>Surat Keputusan (SK) Penerimaan</strong> resmi terbaru untuk posisi <strong>{{ $posisi }}</strong>. File PDF sudah terlampir langsung pada email ini dan juga dapat diunduh melalui dashboard pelamar Anda.
        </p>
    @else
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Dengan penuh rasa bangga kami informasikan bahwa Anda telah dinyatakan <strong>RESMI DITERIMA</strong> bergabung bersama <strong>PT Cybers Blitz Nusantara</strong> untuk posisi <strong>{{ $posisi }}</strong>!
        </p>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px; background-color:#f4f4f5; border:1px solid #e4e4e7; border-radius:8px; padding:18px;">
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0; width:150px;">Nomor Referensi</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $refNo }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Posisi Diterima</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $posisi }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Departemen</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $departemen }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Tanggal Keputusan</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $tanggalKeputusan }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Status Akhir</td>
            <td style="font-size:13px; color:#166534; font-weight:700; padding:5px 0;">Diterima (Hired)</td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px; background-color:#fff7ed; border-left:4px solid #FF7200; border-radius:4px;">
        <tr>
            <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#9a3412;">
                <strong>Surat Keputusan (PDF):</strong> Dokumen SK Penerimaan Anda sudah <strong>terlampir pada email ini</strong>. Anda juga dapat melihat dan mengunduh dokumen SK resmi tersebut melalui dashboard pelamar di sistem BlitzHire.
            </td>
        </tr>
    </table>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 18px;">
        <tr>
            <td style="border-radius:6px; background-color:#09090b;">
                <a href="{{ $dashboardUrl }}" style="display:inline-block; padding:12px 24px; font-size:13px; font-weight:700; color:#ffffff; text-decoration:none; text-transform:uppercase; letter-spacing:0.6px;">
                    Buka Dashboard
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:13px; line-height:1.6; color:#71717a;">
        Informasi mengenai rincian kontrak kerja dan jadwal onboarding hari pertama akan segera disampaikan oleh tim HRD. Selamat bergabung bersama kami!
    </p>
@endsection
