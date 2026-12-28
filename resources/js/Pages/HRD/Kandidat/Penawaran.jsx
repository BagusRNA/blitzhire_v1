import React from 'react';
import { useForm, router } from '@inertiajs/react';
import KandidatDetailLayout from '@/Components/HRD/KandidatDetailLayout';

export default function Penawaran({ lamaran }) {
    const existingOffer = lamaran.penawaran && lamaran.penawaran.length > 0
        ? lamaran.penawaran[lamaran.penawaran.length - 1]
        : null;

    const offerStatus = existingOffer?.status_penawaran || null;
    const tipePekerjaan = String(lamaran.lowongan?.tipe_pekerjaan || '').trim().toLowerCase();
    const isInternship = tipePekerjaan.includes('intern') || tipePekerjaan.includes('pkl') || tipePekerjaan.includes('magang');

    const isWaitingOffer = !isInternship && String(offerStatus || '').trim().toLowerCase() === 'menunggu';
    const isAcceptedOffer = String(offerStatus || '').trim().toLowerCase() === 'diterima';

    const { data, setData, post, processing, errors } = useForm({
        nominal_gaji: existingOffer?.nominal_gaji ? String(Math.round(existingOffer.nominal_gaji)) : '',
        tipe_penawaran: existingOffer?.tipe_penawaran || lamaran.lowongan?.tipe_pekerjaan || 'Full-Time',
        posisi_kerja: existingOffer?.posisi_kerja || lamaran.lowongan?.judul_lowongan || lamaran.lowongan?.posisi || 'Posisi',
        lokasi_kerja: existingOffer?.lokasi_kerja || lamaran.lowongan?.lokasi || 'Lokasi',
    });

    const submitPenawaran = (e) => {
        e.preventDefault();
        if (isWaitingOffer) return;
        post(route('hrd.kandidat.offer', lamaran.id_lamaran));
    };

    const formatCurrency = (val) => {
        if (!val) return '0';
        const num = Number(val);
        return isNaN(num) ? val : num.toLocaleString('id-ID');
    };

    const isSuratKeputusan = (jenis = '') => {
        const j = String(jenis || '').trim().toLowerCase();
        return j === 'sk' || j.includes('surat keputusan') || /\bsk\b/.test(j);
    };

    const isSuratSebelumSk = (jenis = '') => {
        return String(jenis || '').trim().toLowerCase() === 'surat sebelum sk';
    };

    const dokumenTambahan = (lamaran.dokumen || []).filter(d => {
        const j = (d.jenis_dokumen || '').toLowerCase();
        const isCv = j.includes('cv') || j.includes('resume');
        return !isCv && !isSuratKeputusan(d.jenis_dokumen) && !isSuratSebelumSk(d.jenis_dokumen);
    });

    const handleLanjutStatusKandidat = () => {
        if (isWaitingOffer) return;
        router.post(route('hrd.kandidat.lanjut_status_kandidat', lamaran.id_lamaran));
    };

    return (
        <KandidatDetailLayout title="Penawaran" lamaran={lamaran}>
            <div className="space-y-4">
                {/* ── Riwayat Penawaran Sebelumnya (HRD 19) ── */}
                {existingOffer && (
                    <div className="p-4 bg-orange-50 border border-orange-300 rounded-lg shadow-xs">
                        <div className="flex items-center justify-between mb-2 pb-2 border-b border-orange-200">
                            <span className="text-xs font-bold uppercase tracking-wider text-orange-950 flex items-center gap-1.5">
                                📋 Data Penawaran Sebelumnya Tersimpan
                            </span>
                            <span className={`text-[10px] font-extrabold uppercase px-2 py-0.5 rounded ${
                                existingOffer.status_penawaran === 'Diterima'
                                    ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                                    : existingOffer.status_penawaran === 'Ditolak'
                                    ? 'bg-red-100 text-red-800 border border-red-300'
                                    : 'bg-amber-100 text-amber-800 border border-amber-300'
                            }`}>
                                Status: {existingOffer.status_penawaran || 'Menunggu'}
                            </span>
                        </div>
                        <div className="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs text-orange-900">
                            <div>
                                <span className="text-[10px] font-bold text-gray-500 uppercase block">Gaji Ditawarkan</span>
                                <strong className="text-gray-900">Rp {formatCurrency(existingOffer.nominal_gaji)}</strong>
                            </div>
                            <div>
                                <span className="text-[10px] font-bold text-gray-500 uppercase block">Posisi</span>
                                <strong className="text-gray-900">{existingOffer.posisi_kerja || '—'}</strong>
                            </div>
                            <div>
                                <span className="text-[10px] font-bold text-gray-500 uppercase block">Lokasi</span>
                                <strong className="text-gray-900">{existingOffer.lokasi_kerja || '—'}</strong>
                            </div>
                            <div>
                                <span className="text-[10px] font-bold text-gray-500 uppercase block">Tanggal Penawaran</span>
                                <strong className="text-gray-900">
                                    {existingOffer.tanggal_penawaran ? new Date(existingOffer.tanggal_penawaran).toLocaleDateString('id-ID') : '—'}
                                </strong>
                            </div>
                        </div>
                    </div>
                )}

                {isWaitingOffer && (
                    <div className="p-3.5 bg-amber-50 border border-amber-400 rounded-md text-xs text-amber-900 font-medium">
                        <strong>Penawaran Terkunci (Menunggu Respon):</strong> Penawaran tidak dapat diperbarui dan status kandidat belum dapat dilanjutkan sampai kandidat menerima atau menolak penawaran ini.
                    </div>
                )}

                {isAcceptedOffer && (
                    <div className="p-3.5 bg-emerald-50 border border-emerald-400 rounded-md text-xs text-emerald-900 font-medium">
                        <strong>Penawaran Diterima:</strong> Kandidat telah menerima penawaran. Anda dapat memperbarui penawaran jika diperlukan atau melanjutkan ke Status Kandidat.
                    </div>
                )}

                {(errors.offer || errors.status) && (
                    <div className="p-3 bg-red-50 border border-red-300 rounded-md text-xs font-bold text-red-700">
                        {errors.offer || errors.status}
                    </div>
                )}

                {isInternship ? (
                    <div className="kandidat-box space-y-4">
                        <div className="p-4 bg-blue-50 border border-blue-300 rounded-md text-xs text-blue-900 leading-relaxed">
                            <strong>Lowongan Internship / PKL:</strong> Tidak ada tahap penawaran gaji untuk kandidat Internship / PKL. Setelah tahap wawancara, kandidat langsung dilanjutkan ke <strong>Status Kandidat</strong> untuk unggah surat sebelum SK, keputusan akhir, dan penerbitan SK.
                        </div>
                        <button
                            type="button"
                            onClick={handleLanjutStatusKandidat}
                            className="btn-primary w-full text-xs cursor-pointer font-bold tracking-wider uppercase"
                        >
                            LANJUT KE STATUS KANDIDAT (UPLOAD SURAT &amp; KEPUTUSAN AKHIR) →
                        </button>
                    </div>
                ) : (
                <form onSubmit={submitPenawaran} className="kandidat-form-flow">
                    {/* Form Fields */}
                    <div className="kandidat-form-grid-2">
                        <div className="form-group">
                            <label className="form-label-base">Posisi Kerja</label>
                            <input
                                type="text"
                                placeholder="Frontend Engineer"
                                className="form-input-base disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                                value={data.posisi_kerja}
                                onChange={e => setData('posisi_kerja', e.target.value)}
                                disabled={isWaitingOffer}
                                required
                            />
                            {errors.posisi_kerja && <span className="form-error-base">{errors.posisi_kerja}</span>}
                        </div>

                        <div className="form-group">
                            <label className="form-label-base">Lokasi Kerja</label>
                            <input
                                type="text"
                                placeholder="Bandung"
                                className="form-input-base disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                                value={data.lokasi_kerja}
                                onChange={e => setData('lokasi_kerja', e.target.value)}
                                disabled={isWaitingOffer}
                                required
                            />
                            {errors.lokasi_kerja && <span className="form-error-base">{errors.lokasi_kerja}</span>}
                        </div>

                        <div className="form-group">
                            <label className="form-label-base">Tipe Penawaran</label>
                            <select
                                className="form-select-base cursor-pointer disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                                value={data.tipe_penawaran}
                                onChange={e => setData('tipe_penawaran', e.target.value)}
                                disabled={isWaitingOffer}
                            >
                                <option value="Full-Time">Full-Time</option>
                                <option value="Part-Time">Part-Time</option>
                                <option value="Contract">Contract</option>
                                <option value="Internship">Internship</option>
                                <option value="Internship/PKL">Internship/PKL</option>
                            </select>
                        </div>

                        <div className="form-group">
                            <label className="form-label-base">Nominal Gaji (IDR / Bulan)</label>
                            <input
                                type="number"
                                placeholder="7000000"
                                className="form-input-base disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                                value={data.nominal_gaji}
                                onChange={e => setData('nominal_gaji', e.target.value)}
                                disabled={isWaitingOffer}
                                required
                            />
                            {errors.nominal_gaji && <span className="form-error-base">{errors.nominal_gaji}</span>}
                        </div>
                    </div>

                    <div className="card-base-sm my-2">
                        <div className="text-xs text-gray-600 flex justify-between items-center">
                            <span>Status Pengajuan: <strong className="text-black">{existingOffer ? `Terakhir: ${existingOffer.status_penawaran || 'Menunggu'}` : 'Belum Ada Penawaran'}</strong></span>
                            <span>Tanggal: <strong className="text-black">{new Date().toLocaleDateString('id-ID')}</strong></span>
                        </div>
                    </div>

                    {/* Actions */}
                    <div className="kandidat-action-mt space-y-3">
                        <button
                            type="submit"
                            disabled={processing || isWaitingOffer}
                            className="btn-primary w-full text-base cursor-pointer font-bold tracking-wider disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {processing ? 'Menyimpan...' : (existingOffer ? 'PERBARUI & AJUKAN PENAWARAN' : 'AJUKAN PENAWARAN')}
                        </button>
                        <button
                            type="button"
                            onClick={handleLanjutStatusKandidat}
                            disabled={isWaitingOffer}
                            className="btn-secondary w-full text-xs cursor-pointer font-bold tracking-wider uppercase disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            LANJUT KE STATUS KANDIDAT (KEPUTUSAN AKHIR &amp; UNGGAH SK) →
                        </button>
                    </div>
                </form>
                )}

                {/* ── Berkas & Dokumen Tambahan Pelamar (HRD 21) ── */}
                {dokumenTambahan.length > 0 && (
                    <div className="kandidat-box">
                        <div className="flex items-center justify-between mb-3">
                            <div className="kandidat-box-label mb-0">Berkas &amp; Dokumen Tambahan</div>
                            <span className="text-[11px] font-bold text-gray-500">
                                {dokumenTambahan.length} Berkas Tersedia
                            </span>
                        </div>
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
                    </div>
                )}
            </div>
        </KandidatDetailLayout>
    );
}
