import React, { useEffect, useRef, useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import KandidatDetailLayout from '@/Components/HRD/KandidatDetailLayout';
import InfoCard from '@/Components/InfoCard';

export default function StatusWawancara({
    lamaran,
    jadwalTerakhir,
    pengajuanPelamar,
    catatanWawancara = '',
    openNote = false,
}) {
    const savedNote = (catatanWawancara || '').trim();
    const hasSavedNote = savedNote.length > 0;
    const tipePekerjaan = String(lamaran?.lowongan?.tipe_pekerjaan || '').trim().toLowerCase();
    const isInternship = tipePekerjaan.includes('intern') || tipePekerjaan.includes('pkl') || tipePekerjaan.includes('magang');
    const nextStageLabel = isInternship ? 'LANJUT KE STATUS KANDIDAT' : 'LANJUT KE PENAWARAN';

    const [showNoteSection, setShowNoteSection] = useState(hasSavedNote || openNote);
    const [isEditingNote, setIsEditingNote] = useState(!hasSavedNote && openNote);
    const noteSectionRef = useRef(null);
    const textareaRef = useRef(null);

    const noteForm = useForm({
        catatan: catatanWawancara || '',
    });

    // Sync state when props refresh after saving/updating note
    useEffect(() => {
        const nextSaved = (catatanWawancara || '').trim();
        noteForm.setData('catatan', catatanWawancara || '');
        if (nextSaved.length > 0) {
            setShowNoteSection(true);
            setIsEditingNote(false);
        }
    }, [catatanWawancara]);

    const sudahWawancara = () => {
        setShowNoteSection(true);
        setIsEditingNote(!hasSavedNote);
        setTimeout(() => {
            noteSectionRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            textareaRef.current?.focus();
        }, 50);
    };

    const belumWawancara = () => {
        router.get(route('hrd.manajemen-kandidat'));
    };

    const handleEditNote = () => {
        noteForm.clearErrors();
        noteForm.setData('catatan', savedNote);
        setIsEditingNote(true);
        setTimeout(() => {
            textareaRef.current?.focus();
        }, 50);
    };

    const handleCancelEdit = () => {
        noteForm.clearErrors();
        noteForm.setData('catatan', savedNote);
        if (hasSavedNote) {
            setIsEditingNote(false);
        } else {
            setShowNoteSection(false);
            setIsEditingNote(false);
        }
    };

    const handleSaveNote = (e) => {
        e.preventDefault();
        noteForm.post(route('hrd.kandidat.save_catatan_wawancara', lamaran.id_lamaran), {
            preserveScroll: true,
            onSuccess: () => {
                setIsEditingNote(false);
                setShowNoteSection(true);
            },
        });
    };

    const handleDecision = (action) => {
        const label = action === 'tolak' ? 'TOLAK' : nextStageLabel;
        if (confirm(`Yakin ingin ${label} kandidat ini?`)) {
            router.post(route(`hrd.kandidat.${action}`, lamaran.id_lamaran), {
                catatan: savedNote,
            });
        }
    };

    // Format tampilan tanggal
    const tanggalWawancara = jadwalTerakhir?.tanggal_wawancara
        ? new Date(jadwalTerakhir.tanggal_wawancara).toLocaleString('id-ID', {
            year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit',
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

                {/* Initial Actions (hidden once note form is opened or saved) */}
                {!showNoteSection && (
                    <div className="kandidat-form-stack mt-4">
                        <div className="kandidat-action-grid-2">
                            <button type="button" onClick={belumWawancara} className="btn-secondary w-full text-base">
                                BELUM WAWANCARA
                            </button>
                            <button type="button" onClick={sudahWawancara} className="btn-primary w-full text-base">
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
                )}

                {/* Inline Note Section (shown after clicking SUDAH WAWANCARA or when note exists in DB) */}
                {showNoteSection && (
                    <div ref={noteSectionRef} className="kandidat-form-stack mt-5 pt-5 border-t border-gray-200">
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <label htmlFor="catatan_wawancara" className="form-label-base mb-0">
                                    Note Hasil Wawancara
                                </label>
                                {hasSavedNote && !isEditingNote && (
                                    <span className="text-[10px] font-bold uppercase bg-green-100 text-green-800 border border-green-300 px-2 py-0.5 rounded tracking-wider">
                                        ✓ Tersimpan
                                    </span>
                                )}
                            </div>
                            {hasSavedNote && !isEditingNote && (
                                <button
                                    type="button"
                                    onClick={handleEditNote}
                                    className="text-xs font-bold text-black hover:underline uppercase tracking-wider"
                                >
                                    Edit Note
                                </button>
                            )}
                        </div>

                        {/* Editable Note Form */}
                        {isEditingNote || !hasSavedNote ? (
                            <form onSubmit={handleSaveNote} className="space-y-3" noValidate>
                                <textarea
                                    ref={textareaRef}
                                    id="catatan_wawancara"
                                    name="catatan"
                                    className="form-textarea-lg"
                                    value={noteForm.data.catatan}
                                    onChange={(e) => noteForm.setData('catatan', e.target.value)}
                                    placeholder="Tuliskan hasil atau catatan wawancara di sini..."
                                />
                                {noteForm.errors.catatan && (
                                    <p className="text-red-600 font-bold text-xs">
                                        {noteForm.errors.catatan}
                                    </p>
                                )}
                                <div className="kandidat-action-grid-2">
                                    <button
                                        type="button"
                                        onClick={handleCancelEdit}
                                        disabled={noteForm.processing}
                                        className="btn-secondary w-full text-sm"
                                    >
                                        BATAL
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={noteForm.processing}
                                        className="btn-primary w-full text-sm"
                                    >
                                        {noteForm.processing
                                            ? 'MENYIMPAN...'
                                            : hasSavedNote
                                                ? 'PERBARUI NOTE'
                                                : 'SIMPAN NOTE'}
                                    </button>
                                </div>
                                {!hasSavedNote && (
                                    <p className="text-[11px] text-gray-500 text-center">
                                        Simpan note hasil wawancara terlebih dahulu untuk menampilkan tombol Tolak dan {isInternship ? 'Lanjut ke Status Kandidat' : 'Lanjut ke Penawaran'}.
                                    </p>
                                )}
                            </form>
                        ) : (
                            /* Saved Note View */
                            <div className="space-y-4">
                                <div className="bg-gray-50 border border-gray-300 rounded-md p-4 text-sm text-gray-800 whitespace-pre-wrap leading-relaxed">
                                    {savedNote}
                                </div>

                                <div className="kandidat-action-grid-2">
                                    <button
                                        type="button"
                                        onClick={() => handleDecision('tolak')}
                                        className="btn-secondary w-full text-base"
                                    >
                                        TOLAK
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => handleDecision('lanjut_penawaran')}
                                        className="btn-primary w-full text-base"
                                    >
                                        {nextStageLabel}
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </KandidatDetailLayout>
    );
}
