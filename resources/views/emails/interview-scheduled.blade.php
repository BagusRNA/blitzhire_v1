@extends('emails.layout')

@section('title', 'Jadwal Wawancara - BlitzHire')
@section('category', 'Tahap Wawancara')

@section('content')
    @if ($mode === 'jadwal_ulang')
        <div style="display:inline-block; background-color:#dbeafe; color:#1e40af; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
            Jadwal Diperbarui
        </div>
        <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
            Jadwal Wawancara Baru Telah Ditetapkan
        </h1>
    @elseif ($mode === 'tolak_jadwal_ulang')
        <div style="display:inline-block; background-color:#fef3c7; color:#92400e; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
            Info Jadwal Ulang
        </div>
        <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
            Pengajuan Jadwal Ulang Belum Dapat Disetujui
        </h1>
    @else
        <div style="display:inline-block; background-color:#ffedd5; color:#9a3412; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; padding:5px 12px; border-radius:999px; margin-bottom:14px;">
            Undangan Wawancara
        </div>
        <h1 style="margin:0 0 12px; font-size:20px; font-weight:700; color:#09090b;">
            Anda Diundang Mengikuti Sesi Wawancara
        </h1>
    @endif

    <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#3f3f46;">
        Halo <strong>{{ $namaPelamar }}</strong>,
    </p>

    @if ($mode === 'jadwal_ulang')
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Pengajuan jadwal ulang wawancara Anda untuk posisi <strong>{{ $posisi }}</strong> telah disetujui oleh tim HRD. Berikut adalah jadwal wawancara terbaru Anda:
        </p>
    @elseif ($mode === 'tolak_jadwal_ulang')
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Mohon maaf, pengajuan perubahan jadwal wawancara Anda untuk posisi <strong>{{ $posisi }}</strong> belum dapat disetujui. Sesi wawancara tetap mengacu pada jadwal sebelumnya berikut ini:
        </p>
    @else
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#3f3f46;">
            Anda dijadwalkan mengikuti sesi wawancara untuk posisi <strong>{{ $posisi }}</strong>. Berikut detail lengkap pelaksanaan wawancara Anda:
        </p>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#f4f4f5; border:1px solid #e4e4e7; border-radius:8px; padding:18px;">
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0; width:150px;">Nomor Referensi</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $refNo }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Posisi</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $posisi }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Hari & Tanggal</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $tanggalFormatted }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Waktu</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $waktuFormatted }}</td>
        </tr>
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Format</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $jadwal->format_wawancara ?? 'Online' }}</td>
        </tr>
        @if (($jadwal->format_wawancara ?? 'Online') === 'Online' && !empty($jadwal->link_meeting))
            <tr>
                <td style="font-size:13px; color:#52525b; padding:5px 0;">Link Meeting</td>
                <td style="font-size:13px; padding:5px 0;">
                    <a href="{{ $jadwal->link_meeting }}" style="color:#FF7200; font-weight:700; text-decoration:underline; word-break:break-all;">
                        {{ $jadwal->link_meeting }}
                    </a>
                </td>
            </tr>
        @elseif (!empty($jadwal->lokasi) && $jadwal->lokasi !== '-')
            <tr>
                <td style="font-size:13px; color:#52525b; padding:5px 0;">Lokasi</td>
                <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $jadwal->lokasi }}</td>
            </tr>
        @endif
        <tr>
            <td style="font-size:13px; color:#52525b; padding:5px 0;">Pewawancara</td>
            <td style="font-size:13px; color:#09090b; font-weight:700; padding:5px 0;">{{ $jadwal->interviewer ?? 'Tim HRD' }}</td>
        </tr>
    </table>

    @if ($catatanHrd)
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px; background-color:#fff7ed; border-left:4px solid #FF7200; border-radius:4px;">
            <tr>
                <td style="padding:12px 16px; font-size:13px; line-height:1.5; color:#9a3412;">
                    <strong>Catatan dari HRD:</strong><br>{{ $catatanHrd }}
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 24px; font-size:13px; line-height:1.6; color:#52525b;">
        Mohon konfirmasi kehadiran Anda melalui dashboard pelamar dan hadir minimal <strong>10 menit sebelum</strong> jadwal dimulai.
    </p>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td style="border-radius:6px; background-color:#09090b;">
                <a href="{{ url('/pelamar/dashboard') }}" style="display:inline-block; padding:12px 24px; font-size:13px; font-weight:700; color:#ffffff; text-decoration:none; text-transform:uppercase; letter-spacing:0.6px;">
                    Konfirmasi di Dashboard
                </a>
            </td>
        </tr>
    </table>
@endsection
