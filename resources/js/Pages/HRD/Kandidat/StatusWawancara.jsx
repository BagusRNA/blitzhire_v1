import React from 'react';
import { router } from '@inertiajs/react';
import KandidatDetailLayout from '@/Components/HRD/KandidatDetailLayout';
import InfoCard from '@/Components/InfoCard';

export default function StatusWawancara({ lamaran, jadwalTerakhir, pengajuanPelamar }) {
    
    const sudahWawancara = () => {
        // Lanjut ke halaman pengisian hasil (Note)
        router.get(route('hrd.kandidat.hasil_wawancara', lamaran.id_lamaran));
    };

    const belumWawancara = () => {
        // Kembali ke dashboard/kanban karena wawancara belum terjadi
        router.get(route('hrd.manajemen-kandidat'));
    };

    // Format tampilan tanggal
    const tanggalWawancara = jadwalTerakhir?.tanggal_wawancara 
        ? new Date(jadwalTerakhir.tanggal_wawancara).toLocaleString('id-ID', {
            year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit'
          }) 
        : 'Belum ada jadwal';

    const isDitunda = jadwalTerakhir?.status_wawancara === 'Ditunda' || Boolean(pengajuanPelamar);
    const isConfirmed = jadwalTerakhir?.status_wawancara === 'Terkonfirmasi' ||
        Boolean(jadwalTerakhir?.catatan && jadwalTerakhir.catatan.includes('[Pelamar]: Telah mengonfirmasi'));

    return (
        <KandidatDetailLayout title="Jadwal Wawancara" lamaran={lamaran}>
            <div className="kandidat-form-flow">

                {/* Confirmed Attendance Alert */}
                {isConfirmed && (
                    <div className="bg-green-50 border border-green-500 rounded p-4 mb-4 shadow-xs">
                        <div className="flex items-center gap-2 mb-1">
                            <span className="font-extrabold text-[10px] uppercase bg-green-200 text-green-900 px-2 py-0.5 rounded tracking-wider">
                                ✓ Terkonfirmasi Hadir
                            </span>
                        </div>
                        <p className="text-xs text-green-900 font-medium">
                            Kandidat telah mengonfirmasi bahwa mereka akan hadir pada sesi wawancara sesuai jadwal.
                        </p>
                    </div>
                )}

                {/* Reschedule Alert from Pelamar */}
                {isDitunda && (
                    <div className="kandidat-alert-warning">
                        <div className="kandidat-alert-row">
                            <span className="kandidat-alert-badge">
                                ⚠️ Pelamar Mengajukan Jadwal Ulang
                            </span>
                            <span className="kandidat-alert-label">Status: PENDING</span>
                        </div>
                        <p className="kandidat-alert-desc">
                            Kandidat ini mengajukan perubahan waktu wawancara:
                        </p>
                        <div className="kandidat-alert-body">
                            {pengajuanPelamar || jadwalTerakhir?.catatan || 'Kandidat meminta jadwal ulang wawancara.'}
                        </div>
                        <button
                            type="button"
                            onClick={() => router.get(route('hrd.kandidat.jadwal_ulang', lamaran.id_lamaran))}
                            className="btn-kandidat-reschedule"
                        >
                            SETUJUI & ATUR JADWAL ULANG WAWANCARA
                        </button>
                    </div>
                )}
                
                {/* Info Fields */}
                <div className="kandidat-form-stack">
                    <InfoCard
                        label="Tanggal & Waktu Wawancara Terjadwal"
                        value={tanggalWawancara}
                    />

                    <InfoCard
                        label="Pewawancara"
                        value={jadwalTerakhir?.interviewer || '—'}
                    />

                    <InfoCard
                        label="Link Wawancara / Lokasi"
                        value={jadwalTerakhir?.format_wawancara === 'Online' 
                            ? (jadwalTerakhir?.link_meeting || '—') 
                            : (jadwalTerakhir?.lokasi || '—')}
                    />

                    <div className="flex justify-end pt-1">
                        <a
                            href={route('hrd.kandidat.detail', lamaran.id_lamaran)}
                            className="text-xs font-bold text-gray-700 hover:text-black underline flex items-center gap-1"
                        >
                            📄 Lihat Profil Lengkap & Berkas CV Kandidat →
                        </a>
                    </div>
                </div>

                {/* Actions */}
                <div className="kandidat-form-stack mt-4">
                    <div className="kandidat-action-grid-2">
                        <button onClick={belumWawancara} className="btn-secondary w-full text-base">
                            BELUM WAWANCARA
                        </button>
                        <button onClick={sudahWawancara} className="btn-primary w-full text-base">
                            SUDAH WAWANCARA
                        </button>
                    </div>
                    
                    {/* Reschedule option */}
                    <div className="kandidat-action-center">
                        <button 
                            type="button" 
                            onClick={() => router.get(route('hrd.kandidat.jadwal_ulang', lamaran.id_lamaran))} 
                            className="kandidat-reschedule-link"
                        >
                            Klik di sini untuk Menjadwalkan Ulang Wawancara
                        </button>
                    </div>
                </div>
            </div>
        </KandidatDetailLayout>
    );
}
