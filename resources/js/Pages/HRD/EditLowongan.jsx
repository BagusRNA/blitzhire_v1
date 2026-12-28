import React, { useState } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import HRDLayout from '@/Layouts/HRDLayout';

export default function EditLowongan({ lowongan = null, isEdit = false, atsConfig = null }) {
    // Current wizard step: 1, 2, or 3
    const [currentStep, setCurrentStep] = useState(1);
    const [step1Errors, setStep1Errors] = useState({});
    const [step2Errors, setStep2Errors] = useState({});

    // Form data initialization
    const { data, setData, post, put, processing, errors } = useForm({
        posisi: lowongan?.posisi ?? lowongan?.judul_lowongan ?? '',
        judul_lowongan: lowongan?.judul_lowongan ?? lowongan?.posisi ?? '',
        departemen: lowongan?.departemen ?? '',
        lokasi: lowongan?.lokasi ?? '',
        tipe_pekerjaan: lowongan?.tipe_pekerjaan ?? 'Full-Time',
        gaji_min: lowongan?.gaji_min ? String(Math.round(lowongan.gaji_min)) : '',
        gaji_max: lowongan?.gaji_max ? String(Math.round(lowongan.gaji_max)) : '',
        status_lowongan: lowongan?.status_lowongan ?? 'Aktif',
        tanggal_buka: lowongan?.tanggal_buka ?? new Date().toISOString().split('T')[0],
        tanggal_tutup: lowongan?.tanggal_tutup ?? new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        deskripsi: lowongan?.deskripsi ?? '',
        kualifikasi: lowongan?.kualifikasi ?? '',
    });

    const isInternshipType = (tipe) => {
        const normalized = String(tipe || '').trim().toLowerCase();
        return normalized.includes('intern') || normalized.includes('pkl') || normalized.includes('magang');
    };

    const isInternship = isInternshipType(data.tipe_pekerjaan);

    // Step 1 Validation
    const validateStep1 = () => {
        const errs = {};
        if (!data.posisi.trim()) errs.posisi = 'Posisi pekerjaan wajib diisi.';
        setStep1Errors(errs);
        return Object.keys(errs).length === 0;
    };

    // Step 2 Validation
    const validateStep2 = () => {
        setStep2Errors({});
        return true;
    };

    const handleNextToStep2 = (e) => {
        if (e) e.preventDefault();
        if (validateStep1()) {
            setCurrentStep(2);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };

    const handleNextToStep3 = (e) => {
        if (e) e.preventDefault();
        setCurrentStep(3);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    // Form Submission on Step 3: Publish
    const handleSubmit = (e) => {
        if (e) e.preventDefault();

        // Validate all required fields for publishing (TC33, TC35)
        const isMissingFields = !data.posisi.trim() || !data.departemen.trim() || !data.lokasi.trim() || !data.deskripsi.trim();
        if (isMissingFields) {
            alert('Masih ada kolom kosong!');
            return;
        }

        if (isEdit && lowongan?.id_lowongan) {
            put(`/hrd/lowongan/${lowongan.id_lowongan}`, {
                transform: (formData) => (
                    isInternshipType(formData.tipe_pekerjaan)
                        ? { ...formData, gaji_min: 0, gaji_max: 0 }
                        : formData
                ),
            });
        } else {
            post('/hrd/lowongan', {
                transform: (formData) => (
                    isInternshipType(formData.tipe_pekerjaan)
                        ? { ...formData, gaji_min: 0, gaji_max: 0 }
                        : formData
                ),
            });
        }
    };

    // Save as Draft on Step 3 (TC36, TC37)
    const handleSaveDraft = (e) => {
        if (e) e.preventDefault();
        const payload = {
            ...data,
            posisi: data.posisi || data.judul_lowongan || 'Draft Lowongan',
            status_lowongan: 'Draft',
            ...(isInternship ? { gaji_min: 0, gaji_max: 0 } : {}),
        };
        if (isEdit && lowongan?.id_lowongan) {
            router.put(`/hrd/lowongan/${lowongan.id_lowongan}`, payload);
        } else {
            router.post('/hrd/lowongan', payload);
        }
    };

    // Formatting helpers for Preview
    const formatCurrency = (val) => {
        if (!val) return '0';
        const num = Number(val);
        return isNaN(num) ? val : num.toLocaleString('id-ID');
    };

    const formatDatePreview = (dateStr) => {
        if (!dateStr) return 'HH/BB/TTTT';
        try {
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            });
        } catch {
            return dateStr;
        }
    };

    // Jumlah keyword & threshold sesuai Konfigurasi Penilaian yang tersimpan (HRD 28)
    const minScreeningDisplay = atsConfig?.min_screening ?? '60%';
    const autoRejectDisplay = atsConfig?.auto_reject ?? '40%';
    const activeKeywordsCount = atsConfig?.active_keywords_count ?? 18;

    return (
        <HRDLayout title={isEdit ? 'Edit Lowongan' : 'Buka Lowongan'}>
            <div className="hrd-wizard-container">
                {/* ── Page Title with Line ── */}
                <div className="hrd-page-inline-wrap">
                    <h1 className="hrd-page-inline-title">
                        {isEdit ? 'Edit Lowongan' : 'Buka Lowongan'}
                    </h1>
                    <div className="hrd-page-inline-line"></div>
                </div>

                {/* ── Stepper (1 Basic Info — 2 Description — 3 Review & Publish) ── */}
                <div className="hrd-stepper-wrap">
                    {/* Step 1 */}
                    <div
                        className="hrd-stepper-item cursor-pointer"
                        onClick={() => setCurrentStep(1)}
                    >
                        <div
                            className={`hrd-stepper-box ${
                                currentStep === 1
                                    ? 'hrd-stepper-box--active'
                                    : currentStep > 1
                                    ? 'hrd-stepper-box--completed'
                                    : ''
                            }`}
                        >
                            {currentStep > 1 ? (
                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="3"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            ) : (
                                '1'
                            )}
                        </div>
                        <span className="hrd-stepper-label">Basic Information</span>
                    </div>

                    {/* Line 1 -> 2 */}
                    <div className="hrd-stepper-connector"></div>

                    {/* Step 2 */}
                    <div
                        className="hrd-stepper-item cursor-pointer"
                        onClick={() => {
                            if (validateStep1()) setCurrentStep(2);
                        }}
                    >
                        <div
                            className={`hrd-stepper-box ${
                                currentStep === 2
                                    ? 'hrd-stepper-box--active'
                                    : currentStep > 2
                                    ? 'hrd-stepper-box--completed'
                                    : ''
                            }`}
                        >
                            {currentStep > 2 ? (
                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="3"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            ) : (
                                '2'
                            )}
                        </div>
                        <span className="hrd-stepper-label">
                            Description & Requirements
                        </span>
                    </div>

                    {/* Line 2 -> 3 */}
                    <div className="hrd-stepper-connector"></div>

                    {/* Step 3 */}
                    <div
                        className="hrd-stepper-item cursor-pointer"
                        onClick={() => {
                            if (validateStep1() && validateStep2()) setCurrentStep(3);
                        }}
                    >
                        <div
                            className={`hrd-stepper-box ${
                                currentStep === 3 ? 'hrd-stepper-box--active' : ''
                            }`}
                        >
                            3
                        </div>
                        <span className="hrd-stepper-label">Review & Publish</span>
                    </div>
                </div>

                {/* ══════════════════════════════════════════════
                    STEP 1: INFORMASI LOWONGAN (IMAGE 1)
                   ══════════════════════════════════════════════ */}
                {currentStep === 1 && (
                    <div className="hrd-wizard-card">
                        <div className="hrd-wizard-section-head">
                            <h2 className="hrd-wizard-section-title">
                                INFORMASI LOWONGAN
                            </h2>
                            <div className="hrd-wizard-section-line"></div>
                        </div>

                        <p className="text-xs text-gray-500 mb-4">
                            Kolom bertanda <span className="text-red-500 font-bold">*</span> wajib diisi saat memposting lowongan.
                        </p>

                        <div className="hrd-form-two-col">
                            {/* Posisi Pekerjaan */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">
                                    Posisi Pekerjaan <span className="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.posisi}
                                    onChange={(e) => setData((prev) => ({
                                        ...prev,
                                        posisi: e.target.value,
                                        judul_lowongan: e.target.value,
                                    }))}
                                    placeholder="Posisi Pekerjaan ..."
                                    className="hrd-input-control"
                                    required
                                />
                                {(step1Errors.posisi || errors.posisi) && (
                                    <span className="form-error">
                                        {step1Errors.posisi || errors.posisi}
                                    </span>
                                )}
                            </div>

                            {/* Department */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">
                                    Department <span className="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.departemen}
                                    onChange={(e) =>
                                        setData('departemen', e.target.value)
                                    }
                                    placeholder="Department ..."
                                    className="hrd-input-control"
                                    required
                                />
                                {(step1Errors.departemen || errors.departemen) && (
                                    <span className="form-error">
                                        {step1Errors.departemen || errors.departemen}
                                    </span>
                                )}
                            </div>

                            {/* Lokasi Pekerjaan */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">
                                    Lokasi Pekerjaan <span className="text-red-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.lokasi}
                                    onChange={(e) => setData('lokasi', e.target.value)}
                                    placeholder="Lokasi Pekerjaan ..."
                                    className="hrd-input-control"
                                    required
                                />
                                {(step1Errors.lokasi || errors.lokasi) && (
                                    <span className="form-error">
                                        {step1Errors.lokasi || errors.lokasi}
                                    </span>
                                )}
                            </div>

                            {/* Tipe Lowongan (Toggle Buttons: FULL-TIME / INTERNSHIP/PKL) */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">
                                    Tipe Lowongan <span className="text-red-500">*</span>
                                </label>
                                <div className="hrd-toggle-group">
                                    <button
                                        type="button"
                                        onClick={() => setData('tipe_pekerjaan', 'Full-Time')}
                                        className={`hrd-toggle-btn ${
                                            data.tipe_pekerjaan === 'Full-Time'
                                                ? 'hrd-toggle-btn--active'
                                                : 'hrd-toggle-btn--inactive'
                                        }`}
                                    >
                                        FULL-TIME
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setData((prev) => ({
                                                ...prev,
                                                tipe_pekerjaan: 'Internship/PKL',
                                                gaji_min: '',
                                                gaji_max: '',
                                            }))
                                        }
                                        className={`hrd-toggle-btn ${isInternship ? 'hrd-toggle-btn--active' : 'hrd-toggle-btn--inactive'}`}
                                    >
                                        INTERNSHIP/PKL
                                    </button>
                                </div>
                            </div>

                            {/* Gaji Pekerjaan (IDR / Bulan) Min & Max — hanya untuk Full-Time */}
                            {!isInternship ? (
                                <div className="hrd-input-group">
                                    <label className="hrd-input-label">
                                        Gaji Pekerjaan ( IDR / Bulan ) <span className="text-gray-400 font-normal">(opsional)</span>
                                    </label>
                                    <div className="hrd-range-inputs">
                                        <input
                                            type="text"
                                            inputMode="numeric"
                                            pattern="[0-9]*"
                                            value={data.gaji_min}
                                            onKeyDown={(e) => {
                                                if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab'].includes(e.key) && !e.ctrlKey && !e.metaKey) {
                                                    e.preventDefault();
                                                }
                                            }}
                                            onChange={(e) => {
                                                const val = e.target.value.replace(/[^0-9]/g, '');
                                                setData('gaji_min', val);
                                            }}
                                            placeholder="Min xxxxxxx"
                                            className="hrd-input-control"
                                        />
                                        <input
                                            type="text"
                                            inputMode="numeric"
                                            pattern="[0-9]*"
                                            value={data.gaji_max}
                                            onKeyDown={(e) => {
                                                if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab'].includes(e.key) && !e.ctrlKey && !e.metaKey) {
                                                    e.preventDefault();
                                                }
                                            }}
                                            onChange={(e) => {
                                                const val = e.target.value.replace(/[^0-9]/g, '');
                                                setData('gaji_max', val);
                                            }}
                                            placeholder="Max xxxxxxx"
                                            className="hrd-input-control"
                                        />
                                    </div>
                                </div>
                            ) : (
                                <div className="hrd-input-group">
                                    <label className="hrd-input-label">
                                        Gaji Pekerjaan
                                    </label>
                                    <div className="hrd-input-control bg-gray-100 text-gray-500 text-xs flex items-center">
                                        Tidak ada gaji pekerjaan untuk lowongan Internship / PKL.
                                    </div>
                                </div>
                            )}

                            {/* Status Lowongan */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">
                                    Status Lowongan <span className="text-red-500">*</span>
                                </label>
                                <select
                                    value={data.status_lowongan}
                                    onChange={(e) =>
                                        setData('status_lowongan', e.target.value)
                                    }
                                    className="hrd-input-control cursor-pointer"
                                >
                                    <option value="Aktif">Terbuka - Aktif Merekrut</option>
                                    <option value="Draft">Draft</option>
                                    <option value="Tutup">Tutup</option>
                                </select>
                            </div>

                            {/* Tanggal Buka */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">Tanggal Buka</label>
                                <input
                                    type="date"
                                    value={data.tanggal_buka}
                                    onChange={(e) =>
                                        setData('tanggal_buka', e.target.value)
                                    }
                                    className="hrd-input-control"
                                />
                                {(step1Errors.tanggal_buka || errors.tanggal_buka) && (
                                    <span className="form-error">
                                        {step1Errors.tanggal_buka || errors.tanggal_buka}
                                    </span>
                                )}
                            </div>

                            {/* Tanggal Tutup */}
                            <div className="hrd-input-group">
                                <label className="hrd-input-label">Tanggal Tutup</label>
                                <input
                                    type="date"
                                    value={data.tanggal_tutup}
                                    onChange={(e) =>
                                        setData('tanggal_tutup', e.target.value)
                                    }
                                    className="hrd-input-control"
                                />
                                {(step1Errors.tanggal_tutup || errors.tanggal_tutup) && (
                                    <span className="form-error">
                                        {step1Errors.tanggal_tutup || errors.tanggal_tutup}
                                    </span>
                                )}
                            </div>
                        </div>

                        {/* Navigation Footer Step 1 */}
                        <div className="hrd-wizard-footer">
                            <Link
                                href="/hrd/kelola-job"
                                className="hrd-wizard-back-btn"
                            >
                                ← KEMBALI
                            </Link>
                            <button
                                type="button"
                                onClick={handleNextToStep2}
                                className="hrd-wizard-forward-btn"
                            >
                                LANJUT KE DESKRIPSI & KUALIFIKASI →
                            </button>
                        </div>
                    </div>
                )}

                {/* ══════════════════════════════════════════════
                    STEP 2: DESKRIPSI & KUALIFIKASI (IMAGE 2)
                   ══════════════════════════════════════════════ */}
                {currentStep === 2 && (
                    <div className="hrd-wizard-card">
                        <div className="hrd-wizard-section-head">
                            <h2 className="hrd-wizard-section-title">
                                DESKRIPSI & KUALIFIKASI LOWONGAN
                            </h2>
                            <div className="hrd-wizard-section-line"></div>
                        </div>

                        <p className="text-xs text-gray-500 mb-4">
                            Kolom bertanda <span className="text-red-500 font-bold">*</span> wajib diisi saat memposting lowongan.
                        </p>

                        <div className="flex flex-col gap-6">
                            {/* Deskripsi Pekerjaan */}
                            <div className="flex flex-col gap-2">
                                <label className="hrd-input-label font-bold text-gray-800">
                                    Deskripsi Pekerjaan <span className="text-red-500">*</span>
                                </label>
                                <textarea
                                    rows={7}
                                    value={data.deskripsi}
                                    onChange={(e) => setData('deskripsi', e.target.value)}
                                    placeholder="Tuliskan deskripsi lengkap pekerjaan, tanggung jawab, dan peran..."
                                    className="hrd-textarea-large"
                                    required
                                ></textarea>
                                {(step2Errors.deskripsi || errors.deskripsi) && (
                                    <span className="form-error">
                                        {step2Errors.deskripsi || errors.deskripsi}
                                    </span>
                                )}
                            </div>

                            {/* Kualifikasi Pekerjaan */}
                            <div className="flex flex-col gap-2">
                                <label className="hrd-input-label font-bold text-gray-800">
                                    Kualifikasi / Persyaratan <span className="text-gray-400 font-normal">(opsional)</span>
                                </label>
                                <textarea
                                    rows={7}
                                    value={data.kualifikasi}
                                    onChange={(e) => setData('kualifikasi', e.target.value)}
                                    placeholder="Tuliskan kualifikasi, keahlian khusus, pengalaman, atau latar belakang pendidikan yang dibutuhkan..."
                                    className="hrd-textarea-large"
                                ></textarea>
                                {errors.kualifikasi && (
                                    <span className="form-error">
                                        {errors.kualifikasi}
                                    </span>
                                )}
                            </div>
                        </div>

                        {/* Navigation Footer Step 2 */}
                        <div className="hrd-wizard-footer">
                            <button
                                type="button"
                                onClick={() => setCurrentStep(1)}
                                className="hrd-wizard-back-btn"
                            >
                                ← KEMBALI KE INFORMASI
                            </button>
                            <button
                                type="button"
                                onClick={handleNextToStep3}
                                className="hrd-wizard-forward-btn"
                            >
                                LANJUT KE REVIEW →
                            </button>
                        </div>
                    </div>
                )}

                {/* ══════════════════════════════════════════════
                    STEP 3: REVIEW & PUBLISH (IMAGE 3)
                   ══════════════════════════════════════════════ */}
                {currentStep === 3 && (
                    <div className="hrd-wizard-card">
                        {/* Section Header: PREVIEW POST [DRAFT] */}
                        <div className="hrd-wizard-section-head justify-between">
                            <div className="hrd-wizard-title-group">
                                <h2 className="hrd-wizard-section-title">
                                    PREVIEW POST
                                </h2>
                                <div className="hrd-wizard-section-line"></div>
                            </div>
                            <span className="hrd-wizard-status-tag">
                                {data.status_lowongan === 'Draft' ? 'DRAFT' : 'AKTIF'}
                            </span>
                        </div>

                        {/* Preview Post Card */}
                        <div className="hrd-preview-post-card">
                            <div className="hrd-preview-header-line">
                                <h3 className="hrd-preview-title">
                                    [ {(data.judul_lowongan || data.posisi) ? (data.judul_lowongan || data.posisi).toUpperCase() : 'JUDUL POSISI'} ]
                                </h3>
                                <span className="hrd-job-type-outline font-bold">
                                    [ {data.tipe_pekerjaan ? data.tipe_pekerjaan.toUpperCase() : 'FULL-TIME'} ]
                                </span>
                            </div>

                            <div className="hrd-preview-submeta">
                                [ {data.departemen ? data.departemen.toUpperCase() : 'DEPARTMENT'} ] • [ {data.lokasi ? data.lokasi.toUpperCase() : 'LOKASI'} ] • {data.tipe_pekerjaan ? data.tipe_pekerjaan.toUpperCase() : 'FULL-TIME'}
                            </div>

                            <div className="hrd-preview-body-content">
                                <h4 className="font-bold text-xs uppercase tracking-wider text-gray-500 mb-1">Deskripsi:</h4>
                                <div className="whitespace-pre-line text-sm text-gray-800">
                                    {data.deskripsi ||
                                        'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.'}
                                </div>
                            </div>

                            {data.kualifikasi && (
                                <div className="hrd-preview-body-content mt-4 pt-4 border-t border-gray-200">
                                    <h4 className="font-bold text-xs uppercase tracking-wider text-gray-500 mb-1">Kualifikasi:</h4>
                                    <div className="whitespace-pre-line text-sm text-gray-800">
                                        {data.kualifikasi}
                                    </div>
                                </div>
                            )}

                            {/* Bottom Chips: [RESUME WAJIB] [IDR [MIN] - [MAX]] [BATAS: [DATETIME]] */}
                            <div className="hrd-preview-badge-row">
                                <span className="hrd-preview-pill-badge">
                                    [ RESUME WAJIB ]
                                </span>
                                {!isInternship && (
                                    <span className="hrd-preview-pill-badge">
                                        IDR {formatCurrency(data.gaji_min)} - {formatCurrency(data.gaji_max)}
                                    </span>
                                )}
                                <span className="hrd-preview-pill-badge">
                                    BATAS: {formatDatePreview(data.tanggal_tutup)}
                                </span>
                            </div>
                        </div>

                        {/* Section Header: KONFIGURASI ATS */}
                        <div className="hrd-wizard-section-head mt-8">
                            <h2 className="hrd-wizard-section-title">
                                KONFIGURASI ATS
                            </h2>
                            <div className="hrd-wizard-section-line"></div>
                        </div>

                        {/* ATS Stats Grid (Sesuai Konfigurasi Penilaian tersimpan) */}
                        <div className="hrd-ats-section-card">
                            <div className="hrd-ats-grid-3col">
                                <div className="hrd-ats-metric">
                                    <div className="hrd-ats-number">{minScreeningDisplay}</div>
                                    <div className="hrd-ats-sub">SKOR MINIMUM</div>
                                </div>
                                <div className="hrd-ats-metric">
                                    <div className="hrd-ats-number">{autoRejectDisplay}</div>
                                    <div className="hrd-ats-sub">
                                        AUTO REJECT DI BAWAH
                                    </div>
                                </div>
                                <div className="hrd-ats-metric">
                                    <div className="hrd-ats-number">
                                        {activeKeywordsCount} Keyword
                                    </div>
                                    <div className="hrd-ats-sub">
                                        KATA KUNCI AKTIF
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Navigation Footer Step 3 */}
                        <div className="hrd-wizard-footer flex items-center justify-between">
                            <button
                                type="button"
                                onClick={() => setCurrentStep(2)}
                                className="hrd-wizard-back-btn"
                            >
                                ← KEMBALI KE DESKRIPSI
                            </button>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={handleSaveDraft}
                                    disabled={processing}
                                    className="btn-secondary font-bold text-xs py-2.5 px-4 tracking-wider uppercase border border-gray-400 hover:bg-gray-100"
                                >
                                    SIMPAN DRAFT
                                </button>
                                <button
                                    type="button"
                                    onClick={handleSubmit}
                                    disabled={processing}
                                    className="hrd-wizard-forward-btn"
                                >
                                    {processing
                                        ? 'MENYIMPAN...'
                                        : isEdit
                                        ? 'EDIT LOWONGAN'
                                        : 'POSTING JOB'}
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </HRDLayout>
    );
}
