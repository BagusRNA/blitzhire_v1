import React, { useState } from 'react';
import { router, Link, useForm } from '@inertiajs/react';
import KandidatDetailLayout from '@/Components/HRD/KandidatDetailLayout';
import InfoCard from '@/Components/InfoCard';

export default function DetailPelamar({ lamaran, backUrl = '/hrd/manajemen-kandidat' }) {
    const pelamar = lamaran.pelamar;
    const sosmed = pelamar?.sosial_media || pelamar?.sosialMedia || [];
    
    const isSuratKeputusan = (jenis = '') => {
        const j = String(jenis || '').trim().toLowerCase();
        return j === 'sk' || j.includes('surat keputusan') || /\bsk\b/.test(j);
    };

    const isSuratSebelumSk = (jenis = '') => {
        return String(jenis || '').trim().toLowerCase() === 'surat sebelum sk';
    };

    const isInternshipType = (tipe = '') => {
        const normalized = String(tipe || '').trim().toLowerCase();
        return normalized.includes('intern') || normalized.includes('pkl') || normalized.includes('magang');
    };

    const isInternship = isInternshipType(lamaran.lowongan?.tipe_pekerjaan);

    const isAdditionalDocType = (jenis = '') => {
        const j = String(jenis || '').trim().toLowerCase();
        return ['ktp', 'ijazah', 'portofolio', 'skck', 'lainnya'].some(t => j.includes(t));
    };

    // CV / Resume
    const resume = lamaran.dokumen?.find(d => {
        if (isSuratKeputusan(d.jenis_dokumen) || isSuratSebelumSk(d.jenis_dokumen)) return false;
        const j = (d.jenis_dokumen || '').toLowerCase();
        return j.includes('cv') || j.includes('resume');
    }) || lamaran.dokumen?.find(d => !isSuratKeputusan(d.jenis_dokumen) && !isSuratSebelumSk(d.jenis_dokumen) && !isAdditionalDocType(d.jenis_dokumen));

    // Dokumen Tambahan (Portofolio, Sertifikat, Ijazah, KTP, SKCK, dll)
    const dokumenTambahan = (lamaran.dokumen || []).filter(d => {
        return !isSuratKeputusan(d.jenis_dokumen) && !isSuratSebelumSk(d.jenis_dokumen) && d.id_dokumen !== resume?.id_dokumen;
    });

    // Surat Sebelum SK (diunggah HRD sebelum SK resmi)
    const suratSebelumSk = (lamaran.dokumen || []).find(d => isSuratSebelumSk(d.jenis_dokumen));

    // Surat Keputusan (SK) jika sudah diunggah HRD
    const suratKeputusan = (lamaran.dokumen || []).find(d => isSuratKeputusan(d.jenis_dokumen));

    const [isReverting, setIsReverting] = useState(false);
    const [targetRevertStatus, setTargetRevertStatus] = useState('Screening');
    const [showSuratSebelumSkForm, setShowSuratSebelumSkForm] = useState(!suratSebelumSk);
    const [showSkUploadForm, setShowSkUploadForm] = useState(!suratKeputusan);

    // Form Upload Surat Sebelum SK
    const {
        data: preSkData,
        setData: setPreSkData,
        post: postPreSk,
        processing: preSkProcessing,
        errors: preSkErrors,
        reset: resetPreSk,
    } = useForm({
        file_surat: null,
    });

    // Form Upload Surat Keputusan (HRD 22)
    const { data: skData, setData: setSkData, post: postSk, processing: skProcessing, errors: skErrors, reset: resetSk } = useForm({
        file_sk: null,
    });

    const handleAction = (action) => {
        if (confirm(`Yakin ingin ${action.toUpperCase()} kandidat ini?`)) {
            router.post(route(`hrd.kandidat.${action}`, lamaran.id_lamaran));
        }
    };

    const handleRevertStatus = (e) => {
        e.preventDefault();
        router.post(route('hrd.kandidat.revert_status', lamaran.id_lamaran), {
            target_status: targetRevertStatus
        }, {
            onSuccess: () => setIsReverting(false)
        });
    };

    const handleUploadSuratSebelumSk = (e) => {
        e.preventDefault();
        if (!preSkData.file_surat) {
            alert('Pilih file Surat Sebelum SK (PDF) terlebih dahulu!');
            return;
        }
        postPreSk(route('hrd.kandidat.upload_surat_sebelum_sk', lamaran.id_lamaran), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                alert('Surat sebelum SK berhasil diunggah!');
                resetPreSk();
                setShowSuratSebelumSkForm(false);
            }
        });
    };

    const handleUploadSk = (e) => {
        e.preventDefault();
        if (!skData.file_sk) {
            alert('Pilih file Surat Keputusan (PDF) terlebih dahulu!');
            return;
        }
        postSk(route('hrd.kandidat.upload_sk', lamaran.id_lamaran), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                alert('Surat Keputusan berhasil diunggah!');
                resetSk();
                setShowSkUploadForm(false);
            }
        });
    };

    const isFinalStatus = ['Diterima', 'Ditolak'].includes(lamaran.status_lamaran);
    const isAcceptedStatus = String(lamaran.status_lamaran || '').trim().toLowerCase() === 'diterima';
    const isScreeningStage = lamaran.status_lamaran === 'Screening';
    const isStatusKandidatStage = ['Pending', 'Dokumen', 'Dokumen Tambahan', 'Diterima', 'Ditolak'].includes(lamaran.status_lamaran);

    return (
        <KandidatDetailLayout title={isStatusKandidatStage ? 'Status Kandidat' : 'Detail Pelamar'} lamaran={lamaran} backUrl={backUrl}>
            <div className="kandidat-flow">

                {/* Status Banner */}
                {isFinalStatus && (
                    <div className={`p-4 rounded border mb-2 ${lamaran.status_lamaran === 'Diterima' ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-red-50 border-red-300 text-red-800'}`}>
                        <span className="font-bold text-xs uppercase tracking-wider block">
                            Status Kandidat Saat Ini: {lamaran.status_lamaran.toUpperCase()}
                        </span>
                        <span className="text-xs">
                            Anda dapat mengembalikan status kandidat ini jika ada perubahan keputusan.
                        </span>
                    </div>
                )}

                {/* Informasi Lowongan & Skor ATS (HRD 6 & HRD 18) */}
                <div className="kandidat-info-stack">
                    <InfoCard label="Posisi yang Dilamar" value={lamaran.lowongan?.judul_lowongan || lamaran.lowongan?.posisi || '—'} />
                    <InfoCard label="Departemen" value={lamaran.lowongan?.departemen || '—'} />
                    <InfoCard label="Pendidikan Terakhir" value={pelamar?.pendidikan_terakhir || '—'} />
                    <InfoCard label="Skor Kecocokan ATS" value={lamaran.skor_kecocokan !== null && lamaran.skor_kecocokan !== undefined ? `${lamaran.skor_kecocokan}%` : '0%'} />
                    <InfoCard label="Alamat" value={pelamar?.alamat ?? pelamar?.alamat_saat_ini ?? '—'} />
                    <InfoCard label="Domisili" value={pelamar?.domisili ?? pelamar?.alamat ?? '—'} />
                </div>

                {/* Social Media & CV Box */}
                <div className="kandidat-box">
                    <div className="kandidat-box-label">Media Sosial &amp; CV</div>

                    {/* Social Media Links */}
                    <div className="kandidat-sosmed-list">
                        {sosmed.length > 0 ? (
                            sosmed.map((sm, idx) => (
                                <div key={idx} className="kandidat-sosmed-item">
                                    <span className="form-label-base mb-0 capitalize">{sm.platform}</span>
                                    <a
                                        href={sm.link_sosmed}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="kandidat-sosmed-link"
                                    >
                                        {sm.link_sosmed}
                                    </a>
                                </div>
                            ))
                        ) : (
                            <div className="kandidat-sosmed-item">
                                <span className="text-xs text-gray-500 italic">
                                    Belum ada link media sosial yang dicantumkan.
                                </span>
                            </div>
                        )}
                    </div>

                    {/* CV / Resume (HRD 6 & HRD 17) */}
                    <div>
                        <span className="form-label-base block mb-2">CV / Resume</span>
                        {resume ? (
                            <div className="kandidat-doc-row">
                                <div className="kandidat-doc-meta">
                                    <span className="hrd-doc-icon">PDF</span>
                                    <span className="kandidat-doc-filename">
                                        {resume.file_dokumen || 'Curriculum_Vitae.pdf'}
                                    </span>
                                </div>
                                <div className="kandidat-doc-actions">
                                    <a
                                        href={route('hrd.kandidat.dokumen.download', resume.id_dokumen)}
                                        download
                                        className="btn-primary-sm flex items-center gap-1 cursor-pointer"
                                    >
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                        </svg>
                                        UNDUH CV
                                    </a>
                                </div>
                            </div>
                        ) : (
                            <div className="kandidat-doc-empty">
                                CV belum diunggah.
                            </div>
                        )}
                    </div>
                </div>

                {/* ── Dokumen Tambahan Pelamar (HRD 21) ── */}
                <div className="kandidat-box">
                    <div className="flex items-center justify-between mb-3">
                        <div className="kandidat-box-label mb-0">Berkas &amp; Dokumen Tambahan</div>
                        <span className="text-[11px] font-bold text-gray-500">
                            {dokumenTambahan.length} Berkas Tersedia
                        </span>
                    </div>

                    {dokumenTambahan.length > 0 ? (
                        <div className="space-y-2.5">
                            {dokumenTambahan.map((doc) => (
                                <div key={doc.id_dokumen} className="kandidat-doc-row bg-gray-50 p-3 rounded border border-gray-200">
                                    <div className="kandidat-doc-meta">
                                        <span className="hrd-doc-icon bg-orange-600 text-white font-bold text-[10px] px-1.5 py-0.5 rounded">
                                            {doc.jenis_dokumen ? doc.jenis_dokumen.substring(0, 3).toUpperCase() : 'DOC'}
                                        </span>
                                        <div>
                                            <div className="kandidat-doc-filename font-bold text-xs text-gray-900">
                                                {doc.file_dokumen || doc.jenis_dokumen}
                                            </div>
                                            <div className="text-[10px] text-gray-500">
                                                Jenis: <strong>{doc.jenis_dokumen}</strong>
                                                {doc.tanggal_upload && ` • Diunggah: ${new Date(doc.tanggal_upload).toLocaleDateString('id-ID')}`}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="kandidat-doc-actions flex items-center gap-2">
                                        <a
                                            href={route('hrd.kandidat.dokumen.download', doc.id_dokumen)}
                                            download
                                            className="btn-primary-sm text-xs flex items-center gap-1 cursor-pointer"
                                        >
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                            </svg>
                                            UNDUH DOKUMEN
                                        </a>
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="kandidat-doc-empty text-xs text-gray-500 p-3 bg-gray-50 rounded border border-dashed border-gray-300">
                            Belum ada dokumen tambahan yang diunggah oleh kandidat.
                        </div>
                    )}
                </div>

                {/* ── Form Upload Surat Sebelum SK (Surat Balasan / Pengantar) ── */}
                <div className="kandidat-box">
                    <div className="flex items-center justify-between mb-3">
                        <div className="kandidat-box-label mb-0">Surat Sebelum SK (Surat Balasan / Pengantar)</div>
                        {suratSebelumSk ? (
                            <span className="text-[10px] font-bold bg-green-100 text-green-800 border border-green-300 px-2 py-0.5 rounded uppercase">
                                ✓ Sudah Diunggah
                            </span>
                        ) : (
                            <span className="text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 px-2 py-0.5 rounded uppercase">
                                Belum Diunggah
                            </span>
                        )}
                    </div>

                    {suratSebelumSk && !showSuratSebelumSkForm ? (
                        <div className="kandidat-doc-row bg-blue-50/60 p-3 rounded border border-blue-200 mb-3">
                            <div className="kandidat-doc-meta">
                                <span className="hrd-doc-icon bg-blue-700 text-white font-bold text-[10px] px-1.5 py-0.5 rounded">
                                    PDF
                                </span>
                                <div>
                                    <div className="kandidat-doc-filename font-bold text-xs text-blue-950">
                                        {suratSebelumSk.file_dokumen || 'Surat_Sebelum_SK.pdf'}
                                    </div>
                                    <div className="text-[10px] text-blue-800">
                                        Surat Sebelum SK • Diunggah: {suratSebelumSk.tanggal_upload ? new Date(suratSebelumSk.tanggal_upload).toLocaleDateString('id-ID') : new Date().toLocaleDateString('id-ID')}
                                    </div>
                                </div>
                            </div>
                            <div className="kandidat-doc-actions flex items-center gap-2">
                                <a
                                    href={route('hrd.kandidat.dokumen.download', suratSebelumSk.id_dokumen)}
                                    download
                                    className="btn-primary-sm text-xs flex items-center gap-1 cursor-pointer"
                                >
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                    </svg>
                                    UNDUH SURAT
                                </a>
                                <button
                                    type="button"
                                    onClick={() => setShowSuratSebelumSkForm(true)}
                                    className="text-xs text-gray-600 hover:text-black font-semibold underline ml-1 cursor-pointer"
                                >
                                    Ganti File
                                </button>
                            </div>
                        </div>
                    ) : (
                        <form onSubmit={handleUploadSuratSebelumSk} className="p-3.5 bg-gray-50 border border-gray-300 rounded space-y-3">
                            <p className="text-xs text-gray-700 leading-relaxed">
                                Unggah berkas surat resmi sebelum penerbitan Surat Keputusan (SK) dalam format <strong>PDF</strong> (misalnya Surat Balasan, Surat Pengantar, atau Surat Keterangan Penerimaan). Dapat diunggah sebelum status kandidat diubah menjadi Diterima.
                            </p>
                            <div>
                                <label className="form-label-base block mb-1 font-bold text-xs">
                                    Pilih File Surat Sebelum SK (PDF, Maks 5MB) <span className="text-red-500">*</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,application/pdf"
                                    onChange={(e) => {
                                        const file = e.target.files[0];
                                        if (file) {
                                            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                                            if (!isPdf) {
                                                alert('Format file harus berupa PDF!');
                                                e.target.value = '';
                                                setPreSkData('file_surat', null);
                                                return;
                                            }
                                            setPreSkData('file_surat', file);
                                        }
                                    }}
                                    className="form-input-file w-full text-xs"
                                    required
                                />
                                {preSkErrors.file_surat && (
                                    <p className="form-error-base mt-1 text-xs">{preSkErrors.file_surat}</p>
                                )}
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    type="submit"
                                    disabled={preSkProcessing}
                                    className="btn-primary text-xs !py-2 !px-4 uppercase font-bold tracking-wider cursor-pointer"
                                >
                                    {preSkProcessing ? 'Mengunggah...' : 'UNGGAH SURAT SEBELUM SK'}
                                </button>
                                {suratSebelumSk && (
                                    <button
                                        type="button"
                                        onClick={() => setShowSuratSebelumSkForm(false)}
                                        className="text-xs text-gray-600 hover:text-black underline ml-2 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                )}
                            </div>
                        </form>
                    )}
                </div>

                {/* ── Form Upload Surat Keputusan (SK) Resmi (HRD 22) ── */}
                <div className="kandidat-box">
                    <div className="flex items-center justify-between mb-3">
                        <div className="kandidat-box-label mb-0">Surat Keputusan (SK) Penerimaan</div>
                        {suratKeputusan ? (
                            <span className="text-[10px] font-bold bg-green-100 text-green-800 border border-green-300 px-2 py-0.5 rounded uppercase">
                                ✓ SK Terbit &amp; Diunggah
                            </span>
                        ) : (
                            <span className="text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 px-2 py-0.5 rounded uppercase">
                                {isAcceptedStatus ? 'Belum Diunggah' : 'Menunggu Status Diterima'}
                            </span>
                        )}
                    </div>

                    {!isAcceptedStatus ? (
                        <div className="space-y-3">
                            {suratKeputusan && (
                                <div className="kandidat-doc-row bg-emerald-50/60 p-3 rounded border border-emerald-200">
                                    <div className="kandidat-doc-meta">
                                        <span className="hrd-doc-icon bg-emerald-700 text-white font-bold text-[10px] px-1.5 py-0.5 rounded">
                                            PDF
                                        </span>
                                        <div>
                                            <div className="kandidat-doc-filename font-bold text-xs text-emerald-950">
                                                {suratKeputusan.file_dokumen || 'Surat_Keputusan_Penerimaan.pdf'}
                                            </div>
                                            <div className="text-[10px] text-emerald-800">
                                                Surat Keputusan Resmi • Diunggah: {suratKeputusan.tanggal_upload ? new Date(suratKeputusan.tanggal_upload).toLocaleDateString('id-ID') : new Date().toLocaleDateString('id-ID')}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="kandidat-doc-actions flex items-center gap-2">
                                        <a
                                            href={route('hrd.kandidat.dokumen.download', suratKeputusan.id_dokumen)}
                                            download
                                            className="btn-primary-sm text-xs flex items-center gap-1 cursor-pointer"
                                        >
                                            <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                            </svg>
                                            UNDUH SK
                                        </a>
                                    </div>
                                </div>
                            )}
                            <div className="p-3.5 bg-amber-50 border border-amber-300 rounded text-xs text-amber-900 leading-relaxed">
                                Unggah Surat Keputusan (SK) hanya dapat dilakukan apabila status kandidat sudah dinyatakan <strong>Diterima</strong>. Klik tombol <strong>TERIMA</strong> terlebih dahulu sebelum mengunggah Surat Keputusan.
                            </div>
                        </div>
                    ) : suratKeputusan && !showSkUploadForm ? (
                        <div className="kandidat-doc-row bg-emerald-50/60 p-3 rounded border border-emerald-200 mb-3">
                            <div className="kandidat-doc-meta">
                                <span className="hrd-doc-icon bg-emerald-700 text-white font-bold text-[10px] px-1.5 py-0.5 rounded">
                                    PDF
                                </span>
                                <div>
                                    <div className="kandidat-doc-filename font-bold text-xs text-emerald-950">
                                        {suratKeputusan.file_dokumen || 'Surat_Keputusan_Penerimaan.pdf'}
                                    </div>
                                    <div className="text-[10px] text-emerald-800">
                                        Surat Keputusan Resmi • Diunggah: {suratKeputusan.tanggal_upload ? new Date(suratKeputusan.tanggal_upload).toLocaleDateString('id-ID') : new Date().toLocaleDateString('id-ID')}
                                    </div>
                                </div>
                            </div>
                            <div className="kandidat-doc-actions flex items-center gap-2">
                                <a
                                    href={route('hrd.kandidat.dokumen.download', suratKeputusan.id_dokumen)}
                                    download
                                    className="btn-primary-sm text-xs flex items-center gap-1 cursor-pointer"
                                >
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                                    </svg>
                                    UNDUH SK
                                </a>
                                <button
                                    type="button"
                                    onClick={() => setShowSkUploadForm(true)}
                                    className="text-xs text-gray-600 hover:text-black font-semibold underline ml-1 cursor-pointer"
                                >
                                    Ganti File
                                </button>
                            </div>
                        </div>
                    ) : (
                        <form onSubmit={handleUploadSk} className="p-3.5 bg-gray-50 border border-gray-300 rounded space-y-3">
                            <p className="text-xs text-gray-700 leading-relaxed">
                                Unggah berkas Surat Keputusan (SK) resmi dalam format <strong>PDF</strong>. Berkas ini dapat langsung diunduh oleh pelamar melalui portal kandidat setelah diterbitkan.
                            </p>
                            <div>
                                <label className="form-label-base block mb-1 font-bold text-xs">
                                    Pilih File Surat Keputusan (PDF, Maks 5MB) <span className="text-red-500">*</span>
                                </label>
                                <input
                                    type="file"
                                    accept=".pdf,application/pdf"
                                    onChange={(e) => {
                                        const file = e.target.files[0];
                                        if (file) {
                                            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                                            if (!isPdf) {
                                                alert('Format file harus berupa PDF!');
                                                e.target.value = '';
                                                setSkData('file_sk', null);
                                                return;
                                            }
                                            setSkData('file_sk', file);
                                        }
                                    }}
                                    className="form-input-file w-full text-xs"
                                    required
                                />
                                {skErrors.file_sk && (
                                    <p className="form-error-base mt-1 text-xs">{skErrors.file_sk}</p>
                                )}
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    type="submit"
                                    disabled={skProcessing}
                                    className="btn-primary text-xs !py-2 !px-4 uppercase font-bold tracking-wider cursor-pointer"
                                >
                                    {skProcessing ? 'Mengunggah...' : 'UNGGAH SURAT KEPUTUSAN'}
                                </button>
                                {suratKeputusan && (
                                    <button
                                        type="button"
                                        onClick={() => setShowSkUploadForm(false)}
                                        className="text-xs text-gray-600 hover:text-black underline ml-2 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                )}
                            </div>
                        </form>
                    )}
                </div>

                {/* ── Action Buttons (HRD 20) ── */}
                {!isFinalStatus ? (
                    // Jika di tahap Screening: terdapat pilihan Tolak, Jadwal Wawancara, atau Terima.
                    // Di Status Kandidat (Pending / pasca-Screening), HANYA ADA TOMBOL TERIMA DAN TOLAK.
                    isScreeningStage ? (
                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <button
                                onClick={() => handleAction('tolak')}
                                className="btn-secondary w-full cursor-pointer font-bold tracking-wider"
                            >
                                TOLAK
                            </button>
                            <Link
                                href={route('hrd.kandidat.jadwal_wawancara', lamaran.id_lamaran)}
                                className="btn-primary w-full text-center flex items-center justify-center font-bold tracking-wider"
                            >
                                ATUR JADWAL WAWANCARA
                            </Link>
                            <button
                                onClick={() => handleAction('terima')}
                                className="btn-primary w-full cursor-pointer font-bold tracking-wider"
                            >
                                TERIMA
                            </button>
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                onClick={() => handleAction('tolak')}
                                className="btn-secondary w-full cursor-pointer font-bold tracking-wider"
                            >
                                TOLAK
                            </button>
                            <button
                                onClick={() => handleAction('terima')}
                                className="btn-primary w-full cursor-pointer font-bold tracking-wider"
                            >
                                TERIMA
                            </button>
                        </div>
                    )
                ) : (
                    <div className="space-y-3">
                        {isReverting ? (
                            <div className="p-4 bg-amber-50 border border-amber-300 rounded shadow-sm">
                                <h4 className="font-bold text-xs uppercase tracking-wider text-amber-900 mb-2">
                                    Kembalikan Status Pelamar
                                </h4>
                                <p className="text-xs text-amber-800 mb-3">
                                    Pilih tahap proses rekrutmen untuk mengembalikan kandidat ini:
                                </p>
                                <form onSubmit={handleRevertStatus} className="flex flex-wrap items-center gap-3">
                                    <select
                                        value={targetRevertStatus}
                                        onChange={(e) => setTargetRevertStatus(e.target.value)}
                                        className="text-xs font-bold border border-gray-300 rounded px-3 py-1.5 bg-white cursor-pointer"
                                    >
                                        <option value="Screening">Tahap Screening</option>
                                        <option value="Wawancara">Tahap Wawancara</option>
                                        {!isInternship && <option value="Penawaran">Tahap Penawaran</option>}
                                        <option value="Pending">Status Kandidat (Pending)</option>
                                    </select>
                                    <button
                                        type="submit"
                                        className="px-4 py-1.5 bg-black text-white rounded text-xs font-bold uppercase hover:bg-gray-800 transition cursor-pointer"
                                    >
                                        Konfirmasi Kembalikan
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setIsReverting(false)}
                                        className="px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded text-xs hover:bg-gray-100 transition cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </form>
                            </div>
                        ) : (
                            <div className="flex justify-end">
                                <button
                                    type="button"
                                    onClick={() => setIsReverting(true)}
                                    className="btn-secondary text-xs uppercase tracking-wider font-bold cursor-pointer"
                                >
                                    ↩ Kembalikan Status Kandidat
                                </button>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </KandidatDetailLayout>
    );
}
