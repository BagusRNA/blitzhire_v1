@extends('emails.layout')

@section('title', 'Kode OTP Reset Kata Sandi - BlitzHire')
@section('category', 'Keamanan Akun')

@section('content')
    <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
        Reset Kata Sandi Akun
    </h1>

    <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#3f3f46;">
        Halo <strong>{{ $namaPengguna }}</strong>,
    </p>

    <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#3f3f46;">
        Kami menerima permintaan untuk mengatur ulang kata sandi akun BlitzHire Anda. Gunakan kode OTP 6 digit di bawah ini untuk melanjutkan proses verifikasi:
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px;">
        <tr>
            <td align="center" style="background-color:#f4f4f5; border:2px dashed #09090b; border-radius:8px; padding:20px;">
                <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#71717a; margin-bottom:6px;">
                    Kode Verifikasi (OTP)
                </div>
                <div style="font-size:34px; font-weight:800; letter-spacing:10px; color:#09090b; font-family:'Courier New', Courier, monospace;">
                    {{ $otp }}
                </div>
            </td>
        </tr>
    </table>

    @if ($otpUrl)
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px;">
            <tr>
                <td align="center">
                    <a href="{{ $otpUrl }}" style="display:inline-block; background-color:#FF7200; color:#ffffff; font-size:13px; font-weight:700; text-decoration:none; text-transform:uppercase; letter-spacing:0.6px; padding:13px 28px; border-radius:6px;">
                        Masukkan Kode OTP
                    </a>
                </td>
            </tr>
        </table>

        <p style="margin:0 0 20px; font-size:12px; line-height:1.5; color:#71717a; text-align:center;">
            Klik tombol di atas untuk langsung menuju halaman input OTP dan lanjut mengatur kata sandi baru. Jika tombol tidak berfungsi, salin tautan berikut ke browser Anda:<br>
            <a href="{{ $otpUrl }}" style="color:#09090b; word-break:break-all;">{{ $otpUrl }}</a>
        </p>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#fff7ed; border-left:4px solid #FF7200; border-radius:4px;">
        <tr>
            <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#9a3412;">
                <strong>Penting:</strong> Kode ini hanya berlaku selama <strong>{{ $expiryMinutes }} menit</strong>. Jangan bagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku dari BlitzHire.
            </td>
        </tr>
    </table>

    <p style="margin:0; font-size:13px; line-height:1.6; color:#71717a;">
        Jika Anda tidak merasa meminta reset kata sandi, silakan abaikan email ini. Akun Anda akan tetap aman.
    </p>
@endsection
