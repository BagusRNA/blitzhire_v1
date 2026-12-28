import React from 'react';
import { useForm, router } from '@inertiajs/react';
import KandidatDetailLayout from '@/Components/HRD/KandidatDetailLayout';

export default function JadwalWawancara({ lamaran }) {
    const { data, setData, post, processing, errors } = useForm({
        tanggal_wawancara: '',
        format_wawancara: 'Online',
        lokasi: 'Zoom',
        link_meeting: '',
        interviewer: '',
    });

    const submitJadwal = (e) => {
        e.preventDefault();
        post(route('hrd.kandidat.jadwalkan', lamaran.id_lamaran), {
            onSuccess: () => {
                alert('Jadwal wawancara telah dibuat.');
            }
        });
    };

    const tipePekerjaan = String(lamaran?.lowongan?.tipe_pekerjaan || '').trim().toLowerCase();
    const isInternship = tipePekerjaan.includes('intern') || tipePekerjaan.includes('pkl') || tipePekerjaan.includes('magang');

    const lanjutTanpaWawancara = () => {
        const targetLabel = isInternship ? 'Status Kandidat' : 'Penawaran';
        if (confirm(`Yakin ingin melanjutkan tanpa wawancara? (Kandidat akan pindah ke ${targetLabel})`)) {
            router.post(route('hrd.kandidat.lanjut_tanpa_wawancara', lamaran.id_lamaran));
        }
    };

    return (
        <KandidatDetailLayout title="Jadwal Wawancara" lamaran={lamaran}>
            <form onSubmit={submitJadwal} className="kandidat-form-flow">
                
                {/* Form Fields */}
                <div className="kandidat-form-stack">
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div className="form-group">
                            <label className="form-label-base">
                                Tanggal &amp; Waktu Wawancara <span className="text-red-600">*</span>
                            </label>
                            <div className="flex items-center gap-2">
                                <input
                                    type="datetime-local"
                                    id="jw_tanggal_wawancara"
                                    className="form-input-base flex-1"
                                    value={data.tanggal_wawancara}
                                    onChange={e => setData('tanggal_wawancara', e.target.value)}
                                    onClick={(e) => e.target.showPicker && e.target.showPicker()}
                                    required
                                />
                                <button
                                    type="button"
                                    onClick={() => {
                                        const el = document.getElementById('jw_tanggal_wawancara');
                                        if (el) el.blur();
                                    }}
                                    className="px-3.5 py-2.5 bg-black text-white text-xs font-bold uppercase tracking-wider rounded hover:bg-gray-800 transition cursor-pointer"
                                    title="Konfirmasi Pilihan Tanggal & Waktu"
                                >
                                    OK
                                </button>
                            </div>
                            {errors.tanggal_wawancara && <span className="form-error-base">{errors.tanggal_wawancara}</span>}
                        </div>

                        <div className="form-group">
                            <label className="form-label-base">Format Wawancara</label>
                            <input
                                type="text"
                                className="form-input-readonly"
                                value={data.format_wawancara}
                                readOnly
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div className="form-group">
                            <label className="form-label-base">Platform Meeting (Zoom / Google Meet)</label>
                            <input
                                type="text"
                                placeholder="Zoom / Google Meet"
                                className="form-input-base"
                                value={data.lokasi}
                                onChange={e => setData('lokasi', e.target.value)}
                            />
                            {errors.lokasi && <span className="form-error-base">{errors.lokasi}</span>}
                        </div>

                        <div className="form-group">
                            <label className="form-label-base">
                                Pewawancara (Interviewer) <span className="text-red-600">*</span>
                            </label>
                            <input
                                type="text"
                                placeholder="Masukkan nama pewawancara"
                                className="form-input-base"
                                value={data.interviewer}
                                onChange={e => setData('interviewer', e.target.value)}
                                required
                            />
                            {errors.interviewer && <span className="form-error-base">{errors.interviewer}</span>}
                        </div>
                    </div>

                    <div className="form-group">
                        <label className="form-label-base">
                            Link Wawancara (Meeting URL) <span className="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            placeholder="https://meet.google.com/... atau link Zoom"
                            className="form-input-base"
                            value={data.link_meeting}
                            onChange={e => setData('link_meeting', e.target.value)}
                            required
                        />
                        {errors.link_meeting && <span className="form-error-base">{errors.link_meeting}</span>}
                    </div>
                </div>

                {/* Actions */}
                <div className="kandidat-action-grid-responsive">
                    <button type="button" onClick={lanjutTanpaWawancara} className="btn-secondary w-full text-base">
                        LANJUT TANPA WAWANCARA
                    </button>
                    <button type="submit" disabled={processing} className="btn-primary w-full text-base">
                        {processing ? 'Menyimpan...' : 'JADWALKAN WAWANCARA'}
                    </button>
                </div>
            </form>
        </KandidatDetailLayout>
    );
}
