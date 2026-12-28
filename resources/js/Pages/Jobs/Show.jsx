import React, { useState, useEffect } from 'react';
import { Head, Link, useForm, router, usePage } from '@inertiajs/react';
import Header from '@/Components/Header';
import Footer from '@/Components/Footer';
import PelamarModal from '@/Components/PelamarModal';

export default function JobShow({ job, hasActiveApplication = false, applicationStatus = null, wasRejectedBefore = false, pelamarSosialMedia = [] }) {
    const { auth, flash = {} } = usePage().props;
    const isHRD = Boolean(auth?.user && ('id_hrd' in auth.user || auth.user.role === 'hrd'));
    const pelamar = auth?.user && 'id_pelamar' in auth.user ? auth.user : null;
    const [isApplying, setIsApplying] = useState(false);

    const buildInitialSosmed = () => {
        if (Array.isArray(pelamarSosialMedia) && pelamarSosialMedia.length > 0) {
            return pelamarSosialMedia.map((s) => ({
                platform: s.platform || 'LinkedIn',
                link_sosmed: s.link_sosmed || '',
            }));
        }
        return [{ platform: 'LinkedIn', link_sosmed: '' }];
    };

    const { data, setData, post, processing, errors, reset } = useForm({
        nama: pelamar?.nama_lengkap ?? '',
        email: pelamar?.email ?? '',
        nomor_telepon: pelamar?.nomor_hp ?? '',
        alamat: pelamar?.alamat ?? '',
        domisili: pelamar?.alamat ?? '',
        sosial_media: buildInitialSosmed(),
        jenis_dokumen: 'CV / Resume',
        file_dokumen: null
    });

    // Auto-fill data diri pelamar jika terdaftar (HRD 8 & Pelamar 7)
    useEffect(() => {
        if (pelamar) {
            setData((prev) => ({
                ...prev,
                nama: pelamar.nama_lengkap || prev.nama || '',
                email: pelamar.email || prev.email || '',
                nomor_telepon: pelamar.nomor_hp || prev.nomor_telepon || '',
                alamat: pelamar.alamat || prev.alamat || '',
                domisili: pelamar.alamat || prev.domisili || '',
            }));
        }
    }, [pelamar]);

    const isClosed = job.status_lowongan && job.status_lowongan !== 'Aktif';
    const jobTypeLower = String(job.tipe_pekerjaan || '').trim().toLowerCase();
    const isInternship = jobTypeLower.includes('intern') || jobTypeLower.includes('pkl') || jobTypeLower.includes('magang');

    const handleOpenApply = () => {
        if (isClosed) return;
        if (!pelamar) {
            router.visit('/login');
            return;
        }
        setData((prev) => ({
            ...prev,
            nama: pelamar.nama_lengkap || '',
            email: pelamar.email || '',
            nomor_telepon: pelamar.nomor_hp || '',
            alamat: pelamar.alamat || '',
            domisili: pelamar.alamat || '',
            sosial_media: buildInitialSosmed(),
        }));
        setIsApplying(true);
    };

    const handleAddSocialMedia = () => {
        setData('sosial_media', [
            ...(data.sosial_media || []),
            { platform: 'GitHub', link_sosmed: '' },
        ]);
    };

    const handleRemoveSocialMedia = (index) => {
        const list = [...(data.sosial_media || [])];
        list.splice(index, 1);
        setData('sosial_media', list.length > 0 ? list : [{ platform: 'LinkedIn', link_sosmed: '' }]);
    };

    const handleChangeSocialMedia = (index, field, value) => {
        const list = [...(data.sosial_media || [])];
        list[index] = { ...list[index], [field]: value };
        setData('sosial_media', list);
    };

    const submitApplication = (e) => {
        e.preventDefault();
        post(route('pelamar.jobs.apply', job.id_lowongan), {
            onSuccess: () => {
                setIsApplying(false);
                reset();
            }
        });
    };

    return (
        <div className="job-detail-page">
            <Head title={`${job.judul_lowongan || job.posisi} - BlitzHire`} />
            
            <Header />

            <main className="job-detail-main">
                <div className="mb-4">
                    <button
                        type="button"
                        onClick={() => {
                            if (window.history.length > 1) {
                                window.history.back();
                            } else {
                                router.visit(isHRD ? '/hrd/kelola-job' : '/jobs');
                            }
                        }}
                        className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-black bg-white hover:bg-black hover:text-white py-2 px-4 rounded border-2 border-black shadow-xs transition duration-150 cursor-pointer"
                    >
                        ← Kembali
                    </button>
                </div>

                <div className="job-detail-card">
                    <div className="job-detail-header">
                        <div>
                            <h1 className="job-detail-title">{job.judul_lowongan || job.posisi}</h1>
                            <div className="job-detail-meta">
                                <span>📍 {job.lokasi}</span>
                                {job.departemen && <span>💼 {job.departemen}</span>}
                                <span className="badge-status-solid">{job.tipe_pekerjaan}</span>
                            </div>
                        </div>
                        {isClosed ? (
                            <div className="flex flex-col items-end">
                                <button
                                    type="button"
                                    disabled
                                    className="px-4 py-2.5 rounded bg-gray-200 text-gray-600 text-xs font-bold uppercase tracking-wider cursor-not-allowed border border-gray-300"
                                >
                                    Lowongan Ditutup
                                </button>
                                <span className="text-[11px] text-gray-500 mt-1">
                                    Pendaftaran untuk lowongan ini sudah ditutup.
                                </span>
                            </div>
                        ) : hasActiveApplication ? (
                            applicationStatus === 'Diterima' ? (
                                <div className="flex flex-col items-end">
                                    <button
                                        type="button"
                                        disabled
                                        className="px-4 py-2.5 rounded bg-green-100 text-green-800 text-xs font-bold uppercase tracking-wider cursor-not-allowed border border-green-400 flex items-center gap-1.5"
                                        title="Lamaran Anda untuk lowongan ini sudah diterima"
                                    >
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Diterima
                                    </button>
                                    <span className="text-[11px] text-green-700 font-semibold mt-1">
                                        Selamat! Anda telah diterima pada posisi ini.
                                    </span>
                                </div>
                            ) : (
                                <div className="flex flex-col items-end">
                                    <button 
                                        type="button"
                                        disabled
                                        className="px-4 py-2.5 rounded bg-gray-200 text-gray-600 text-xs font-bold uppercase tracking-wider cursor-not-allowed border border-gray-300 flex items-center gap-1.5"
                                        title="Anda sudah mendaftar lowongan ini dan sedang diproses oleh HRD"
                                    >
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                        Sudah Dilamar (Sedang Diproses)
                                    </button>
                                    <span className="text-[11px] text-gray-500 mt-1">
                                        Lamaran Anda sedang dalam peninjauan oleh HRD.
                                    </span>
                                </div>
                            )
                        ) : (
                            <div className="flex flex-col items-end">
                                <button 
                                    id="apply-now-btn"
                                    onClick={handleOpenApply}
                                    className="btn-primary cursor-pointer"
                                >
                                    Apply Now
                                </button>
                                {wasRejectedBefore && (
                                    <div className="job-rejected-notice">
                                        Anda pernah ditolak pada posisi ini sebelumnya. Anda tetap dapat mengajukan lamaran kembali.
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <div className="job-detail-content">
                        <div>
                            <h3 className="job-section-label">Job Description</h3>
                            <p className="job-section-text">{job.deskripsi}</p>
                        </div>
                        
                        <div>
                            <h3 className="job-section-label">Qualifications</h3>
                            <p className="job-section-text">{job.kualifikasi}</p>
                        </div>
                        
                        {!isInternship && (Number(job.gaji_min) > 0 || Number(job.gaji_max) > 0) && (
                            <div className="job-salary-card">
                                <h3 className="job-salary-label">Salary Range</h3>
                                <p className="job-salary-value">
                                    Rp {Number(job.gaji_min || 0).toLocaleString('id-ID')} - Rp {Number(job.gaji_max || 0).toLocaleString('id-ID')}
                                </p>
                            </div>
                        )}
                    </div>
                </div>
            </main>

            {/* Application Modal */}
            <PelamarModal
                isOpen={isApplying}
                onClose={() => setIsApplying(false)}
                title="Submit Application"
                maxWidth="max-w-lg"
            >
                <form onSubmit={submitApplication} className="job-apply-form">
                    {(errors.duplicate || errors.closed || errors.sosial_media || flash?.error) && (
                        <div className="p-3 mb-4 bg-red-50 border border-red-300 text-red-700 text-xs font-semibold rounded">
                            {errors.duplicate || errors.closed || errors.sosial_media || flash?.error}
                        </div>
                    )}
                    {wasRejectedBefore && (
                        <div className="p-3 mb-4 bg-amber-50 border border-amber-300 text-amber-900 text-xs font-medium rounded">
                            Catatan: Anda pernah ditolak pada posisi ini sebelumnya. Pastikan CV dan data pendukung telah diperbarui sebelum melamar kembali.
                        </div>
                    )}
                    <div className="form-group">
                        <label className="form-label-base">Nama</label>
                        <input 
                            type="text" 
                            className="form-input-base" 
                            value={data.nama} 
                            onChange={e => setData('nama', e.target.value)}
                            required
                        />
                        {errors.nama && <p className="form-error-base">{errors.nama}</p>}
                    </div>
                    <div className="form-group">
                        <label className="form-label-base">Email</label>
                        <input 
                            type="email" 
                            className="form-input-base" 
                            value={data.email} 
                            onChange={e => setData('email', e.target.value)}
                            required
                        />
                        {errors.email && <p className="form-error-base">{errors.email}</p>}
                    </div>
                    <div className="form-group">
                        <label className="form-label-base">Nomor Telepon</label>
                        <input 
                            type="text" 
                            inputMode="numeric"
                            pattern="[0-9]*"
                            placeholder="08xxxxxxxxxx"
                            className="form-input-base" 
                            value={data.nomor_telepon} 
                            onKeyDown={(e) => {
                                if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab'].includes(e.key) && !e.ctrlKey && !e.metaKey) {
                                    e.preventDefault();
                                }
                            }}
                            onChange={e => {
                                const val = e.target.value.replace(/[^0-9]/g, '');
                                setData('nomor_telepon', val);
                            }}
                            required
                        />
                        {errors.nomor_telepon && <p className="form-error-base">{errors.nomor_telepon}</p>}
                    </div>
                    <div className="form-group">
                        <label className="form-label-base">Alamat</label>
                        <textarea 
                            className="form-textarea-base" 
                            rows="2"
                            value={data.alamat} 
                            onChange={e => setData('alamat', e.target.value)}
                            required
                        />
                        {errors.alamat && <p className="form-error-base">{errors.alamat}</p>}
                    </div>
                    <div className="form-group">
                        <label className="form-label-base">Domisili</label>
                        <textarea 
                            className="form-textarea-base" 
                            rows="2"
                            value={data.domisili} 
                            onChange={e => setData('domisili', e.target.value)} 
                        />
                        {errors.domisili && <p className="form-error-base">{errors.domisili}</p>}
                    </div>

                    {/* Input Link Social Media Pelamar (Pelamar 12 - Wajib) */}
                    <div className="form-group">
                        <div className="flex items-center justify-between mb-1">
                            <label className="form-label-base mb-0">
                                Link Social Media <span className="text-red-600">*</span>
                            </label>
                            <button
                                type="button"
                                onClick={handleAddSocialMedia}
                                className="text-[11px] font-bold text-orange-600 hover:text-orange-700 cursor-pointer"
                            >
                                + Tambah Link
                            </button>
                        </div>
                        <div className="space-y-2">
                            {(data.sosial_media || []).map((sm, idx) => (
                                <div key={idx} className="space-y-1">
                                    <div className="flex items-center gap-2">
                                        <select
                                            className="form-select-base w-36 shrink-0"
                                            value={sm.platform}
                                            onChange={(e) => handleChangeSocialMedia(idx, 'platform', e.target.value)}
                                        >
                                            <option value="LinkedIn">LinkedIn</option>
                                            <option value="GitHub">GitHub</option>
                                            <option value="Portfolio">Portfolio</option>
                                            <option value="Instagram">Instagram</option>
                                            <option value="X / Twitter">X / Twitter</option>
                                            <option value="TikTok">TikTok</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                        <input
                                            type="text"
                                            placeholder="https://linkedin.com/in/username"
                                            className="form-input-base flex-1"
                                            value={sm.link_sosmed}
                                            onChange={(e) => handleChangeSocialMedia(idx, 'link_sosmed', e.target.value)}
                                            required={(data.sosial_media || []).every((item) => !String(item.link_sosmed || '').trim()) && idx === 0}
                                        />
                                        {(data.sosial_media || []).length > 1 && (
                                            <button
                                                type="button"
                                                onClick={() => handleRemoveSocialMedia(idx)}
                                                className="px-2 py-1.5 text-xs font-bold text-gray-500 hover:text-red-600 cursor-pointer"
                                                title="Hapus link"
                                            >
                                                ✕
                                            </button>
                                        )}
                                    </div>
                                    {errors[`sosial_media.${idx}.link_sosmed`] && (
                                        <p className="form-error-base">{errors[`sosial_media.${idx}.link_sosmed`]}</p>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="form-group">
                        <label className="form-label-base">Document Type</label>
                        <input 
                            type="text" 
                            className="form-input-readonly" 
                            value={data.jenis_dokumen} 
                            readOnly 
                        />
                    </div>
                    
                    <div className="form-group">
                        <label className="form-label-base">Upload CV (PDF, Max 5MB)</label>
                        <input 
                            type="file" 
                            accept=".pdf,application/pdf"
                            onChange={(e) => {
                                const file = e.target.files[0];
                                if (file) {
                                    const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                                    if (!isPdf) {
                                        alert('Format file tidak tepat! Harap unggah berkas berformat PDF.');
                                        e.target.value = '';
                                        setData('file_dokumen', null);
                                        return;
                                    }
                                    setData('file_dokumen', file);
                                }
                            }}
                            className="form-input-file" 
                            required
                        />
                        {errors.file_dokumen && <p className="form-error-base">{errors.file_dokumen}</p>}
                    </div>

                    <div className="job-apply-actions">
                        <button 
                            type="button" 
                            onClick={() => setIsApplying(false)} 
                            className="btn-secondary"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            disabled={processing} 
                            className="btn-primary"
                        >
                            {processing ? 'Submitting...' : 'Confirm Application'}
                        </button>
                    </div>
                </form>
            </PelamarModal>
            
            <Footer />
        </div>
    );
}