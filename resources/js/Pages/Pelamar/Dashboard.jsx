import React, { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import PelamarLayout from '@/Layouts/PelamarLayout';
import InfoCard from '@/Components/InfoCard';
import StatusBadge from '@/Components/StatusBadge';
import SectionHeader from '@/Components/SectionHeader';
import PelamarModal from '@/Components/PelamarModal';

export default function Dashboard({ lamarans, lamaran }) {
    const { flash, errors = {} } = usePage().props;
    const applications = lamarans || lamaran || [];

    // State for selected application card
    const [selectedId, setSelectedId] = useState(applications[0]?.id_lamaran || null);

    // State for viewing a specific stage in the stepper (null = current active stage)
    const [selectedStageIndex, setSelectedStageIndex] = useState(null);

    // Reschedule form state
    const [isRescheduling, setIsRescheduling] = useState(false);
    const [rescheduleForm, setRescheduleForm] = useState({
        tanggal_baru: '',
        waktu_baru: '',
        alasan: ''
    });

    // Reject offer negotiation modal state (IR24 / TC35)
    const [rejectOfferModal, setRejectOfferModal] = useState({
        open: false,
        id_penawaran: null,
        alasan: ''
    });

    // Modal state for docs
    const [uploadModal, setUploadModal] = useState({ open: false, lamaranId: null, docType: 'KTP', file: null });

    const activeApp = applications.find(a => a.id_lamaran === selectedId) || applications[0] || null;

    // Helper: Indonesian Month names
    const indonesianMonths = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    const formatIndoDate = (dateStr) => {
        if (!dateStr) return '—';
        try {
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return dateStr;
            const day = String(d.getDate()).padStart(2, '0');
            const month = indonesianMonths[d.getMonth()];
            const year = d.getFullYear();
            return `${day} ${month} ${year}`;
        } catch {
            return dateStr;
        }
    };

    const formatInterviewTime = (dateStr) => {
        if (!dateStr) return '—';
        try {
            const cleanStr = String(dateStr).replace('T', ' ');
            const parts = cleanStr.split(' ');
            if (parts.length >= 2 && parts[1].includes(':')) {
                const timeParts = parts[1].split(':');
                const hour = parseInt(timeParts[0], 10);
                const min = timeParts[1] || '00';
                if (!isNaN(hour)) {
                    const startHour = String(hour).padStart(2, '0');
                    const endHour = String((hour + 1) % 24).padStart(2, '0');
                    return `${startHour}.${min} - ${endHour}.${min} WIB`;
                }
            }
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return '—';
            const hours = String(d.getHours()).padStart(2, '0');
            const minutes = String(d.getMinutes()).padStart(2, '0');
            const endHour = String((d.getHours() + 1) % 24).padStart(2, '0');
            return `${hours}.${minutes} - ${endHour}.${minutes} WIB`;
        } catch {
            return '—';
        }
    };

    const formatRefNo = (id) => {
        if (!id) return '—';
        return `#${String(id).padStart(4, '0')}`;
    };

    const isInternshipType = (tipe = '') => {
        const normalized = String(tipe || '').trim().toLowerCase();
        return normalized.includes('intern') || normalized.includes('pkl') || normalized.includes('magang');
    };

    const isActiveInternship = isInternshipType(activeApp?.lowongan?.tipe_pekerjaan);

    const stepperStages = isActiveInternship
        ? [
            { key: 'submitted', label: 'Lamaran Diterima' },
            { key: 'screening', label: 'Screening' },
            { key: 'wawancara', label: 'Wawancara' },
            { key: 'dokumen', label: 'Dokumen Tambahan' },
            { key: 'sk', label: 'Surat Keputusan' },
        ]
        : [
            { key: 'submitted', label: 'Lamaran Diterima' },
            { key: 'screening', label: 'Screening' },
            { key: 'wawancara', label: 'Wawancara' },
            { key: 'penawaran', label: 'Penawaran' },
            { key: 'dokumen', label: 'Dokumen Tambahan' },
            { key: 'sk', label: 'Surat Keputusan' },
        ];

    const stepperSteps = stepperStages.map((s) => s.label);

    // Stage calculations for Stepper
    const getStageIndex = (app) => {
        if (!app) return 0;
        const stages = isInternshipType(app.lowongan?.tipe_pekerjaan)
            ? ['submitted', 'screening', 'wawancara', 'dokumen', 'sk']
            : ['submitted', 'screening', 'wawancara', 'penawaran', 'dokumen', 'sk'];
        const idxOf = (key) => {
            const found = stages.indexOf(key);
            return found >= 0 ? found : stages.indexOf('dokumen');
        };
        const status = (app.status_lamaran || '').toLowerCase();
        if (status.includes('diterima') || status.includes('hired')) return idxOf('sk');
        if (status.includes('ditolak')) {
            if (!isInternshipType(app.lowongan?.tipe_pekerjaan) && app.penawaran && app.penawaran.length > 0) return idxOf('sk');
            if (app.wawancara && app.wawancara.length > 0) return idxOf('wawancara');
            return idxOf('screening');
        }
        if (status.includes('dokumen') || status.includes('pending')) return idxOf('dokumen');
        if (status.includes('penawaran') || status.includes('offer')) {
            if (isInternshipType(app.lowongan?.tipe_pekerjaan)) return idxOf('dokumen');
            const latestAppOffer = app.penawaran?.[app.penawaran.length - 1];
            if (latestAppOffer?.status_penawaran === 'Diterima') return idxOf('dokumen');
            return idxOf('penawaran');
        }
        if (status.includes('wawancara') || status.includes('interview')) return idxOf('wawancara');
        if (status.includes('screening')) return idxOf('screening');
        return idxOf('submitted');
    };

    const currentStageIndex = getStageIndex(activeApp);
    const viewedStageIndex = selectedStageIndex !== null && selectedStageIndex < stepperStages.length
        ? selectedStageIndex
        : currentStageIndex;
    const viewedStageKey = stepperStages[viewedStageIndex]?.key || 'submitted';
    const isRejected = (activeApp?.status_lamaran || '').toLowerCase().includes('ditolak');
    const suratSebelumSk = (activeApp?.dokumen || []).find(
        (d) => String(d.jenis_dokumen || '').trim().toLowerCase() === 'surat sebelum sk'
    );

    const latestInterview = activeApp?.wawancara && activeApp.wawancara.length > 0
        ? [...activeApp.wawancara]
            .sort((a, b) => (Number(a.id_wawancara) || 0) - (Number(b.id_wawancara) || 0))
            .filter(w => w.status_wawancara !== 'Dibatalkan')
            .pop() || activeApp.wawancara[activeApp.wawancara.length - 1]
        : null;
    const latestOffer = activeApp?.penawaran && activeApp.penawaran.length > 0
        ? activeApp.penawaran[activeApp.penawaran.length - 1]
        : null;

    const extractHrdNote = (catatan) => {
        if (!catatan) return '';
        const marker = '[Catatan Wawancara HRD]:';
        const idx = catatan.indexOf(marker);
        if (idx !== -1) {
            return catatan.slice(idx + marker.length).trim();
        }
        return catatan
            .split(/\r?\n/)
            .filter((line) => {
                const t = line.trim();
                return t && !t.startsWith('[Pelamar]:') && !t.startsWith('[Pengajuan Jadwal Ulang') && !t.startsWith('Pengajuan jadwal ulang disetujui HRD.');
            })
            .join('\n')
            .trim();
    };

    const parseRescheduleInfo = (catatan) => {
        if (!catatan || !catatan.includes('[Pengajuan Jadwal Ulang Pelamar')) return null;
        try {
            const matchTanggal = catatan.match(/Tanggal Baru:\s*([^|\n]+)/i);
            const matchWaktu = catatan.match(/Waktu:\s*([^|\n]+)/i);
            const matchAlasan = catatan.match(/Alasan:\s*([^\n]+)/i);
            return {
                tanggal: matchTanggal ? matchTanggal[1].trim() : '',
                waktu: matchWaktu ? matchWaktu[1].trim() : '',
                alasan: matchAlasan ? matchAlasan[1].trim() : '',
            };
        } catch {
            return null;
        }
    };

    const getRescheduleCount = (app) => {
        if (!app?.wawancara) return 0;
        let count = 0;
        app.wawancara.forEach(w => {
            const matches = (w.catatan || '').match(/\[Pengajuan Jadwal Ulang Pelamar(?:\s*#(\d+))?\]/gi);
            if (matches) {
                matches.forEach(m => {
                    const numMatch = m.match(/#(\d+)/);
                    if (numMatch) {
                        count = Math.max(count, parseInt(numMatch[1], 10));
                    } else {
                        count++;
                    }
                });
            }
        });
        return count;
    };

    const currentRescheduleCount = getRescheduleCount(activeApp);
    const maxRescheduleLimit = 3;
    const isRescheduleLimitReached = currentRescheduleCount >= maxRescheduleLimit;

    const parseRejectionInfo = (catatan) => {
        if (!catatan || !catatan.includes('[Pengajuan Jadwal Ulang Ditolak HRD]')) return null;
        try {
            const match = catatan.match(/\[Pengajuan Jadwal Ulang Ditolak HRD\]:\s*Alasan:\s*([^\n]+)/i);
            return match ? match[1].trim() : 'Jadwal wawancara tetap mengikuti jadwal semula.';
        } catch {
            return null;
        }
    };

    const rescheduleInfo = parseRescheduleInfo(latestInterview?.catatan);
    const rejectionInfo = parseRejectionInfo(latestInterview?.catatan);
    const isPendingReschedule = latestInterview?.status_wawancara === 'Ditunda';
    const isInterviewAccepted = latestInterview?.catatan?.includes('[Pelamar]: Telah mengonfirmasi kehadiran');

    // Helper to calculate stage display text and banners
    const getStageDetail = (app, targetStageIndex, curStageIndex) => {
        if (!app) {
            return {
                bannerTitle: 'STATUS LAMARAN',
                bannerBadge: 'BELUM ADA DATA',
                boxTitle: 'TIDAK ADA DATA',
                boxDesc: 'Belum ada data lamaran yang dipilih.',
            };
        }

        const status = (app.status_lamaran || '').toLowerCase();
        const isAppRejected = status.includes('ditolak');
        const targetKey = stepperStages[targetStageIndex]?.key || 'submitted';
        const stageNum = targetStageIndex + 1;

        // If target stage is in the future
        if (targetStageIndex > curStageIndex && !isAppRejected) {
            return {
                bannerTitle: `TAHAP ${stageNum}: ${(stepperSteps[targetStageIndex] || '').toUpperCase()}`,
                bannerBadge: 'BELUM DIBUKA',
                boxTitle: 'TAHAPAN INI BELUM DILALUI',
                boxDesc: `Tahapan ini belum dapat diakses karena lamaran Anda saat ini masih berada pada tahap "${stepperSteps[curStageIndex]}". Informasi dan formulir untuk tahapan ini akan terbuka secara otomatis setelah Anda berhasil menyelesaikan tahapan sebelumnya.`,
                isFutureStage: true,
            };
        }

        // Stage: Lamaran Diterima
        if (targetKey === 'submitted') {
            return {
                bannerTitle: 'TAHAP 1: LAMARAN DITERIMA',
                bannerBadge: 'TERCATAT',
                boxTitle: 'BERKAS LAMARAN BERHASIL DITERIMA SISTEM',
                boxDesc: `Lamaran Anda untuk posisi ${app.lowongan?.judul_lowongan || app.lowongan?.posisi || 'Pekerjaan'} di Cybers Blitz Nusantara telah berhasil dikirim pada tanggal ${formatIndoDate(app.tanggal_lamaran)}. Seluruh berkas administrasi dan data profil Anda telah tersimpan secara aman dalam sistem rekrutmen kami.`,
            };
        }

        // Stage: Screening
        if (targetKey === 'screening') {
            const isDone = curStageIndex > targetStageIndex || app.skor_kecocokan !== null;
            if (isAppRejected && curStageIndex === targetStageIndex) {
                return {
                    bannerTitle: 'TAHAP 2: SCREENING CV & PORTOFOLIO',
                    bannerBadge: 'TIDAK LOLOS',
                    boxTitle: 'STATUS EVALUASI SCREENING: TIDAK LOLOS',
                    boxDesc: 'Setelah meninjau profil dan kualifikasi Anda secara komprehensif, saat ini kami belum dapat melanjutkan lamaran Anda ke tahapan berikutnya. Kami menghargai waktu serta dedikasi yang Anda berikan.',
                };
            }
            return {
                bannerTitle: 'TAHAP 2: SCREENING CV & PORTOFOLIO',
                bannerBadge: isDone ? 'LOLOS SCREENING' : 'SEDANG BERJALAN',
                boxTitle: isDone ? 'BERKAS TELAH DITINJAU & MEMENUHI SYARAT' : 'BERKAS ANDA SEDANG DITINJAU',
                boxDesc: isDone
                    ? 'Berkas lamaran, resume, serta pengalaman kerja Anda telah selesai ditinjau secara mendalam oleh tim rekrutmen. Kualifikasi Anda dinilai relevan dan memenuhi syarat standar untuk posisi ini.'
                    : 'Tim rekrutmen Cybers Blitz Nusantara sedang meninjau dan mengevaluasi portofolio serta dokumen pendukung Anda. Proses evaluasi ini memerlukan waktu sekitar 2-4 hari kerja.',
            };
        }

        // Stage: Wawancara
        if (targetKey === 'wawancara') {
            const isInterviewDone = latestInterview?.status_wawancara === 'Selesai' || curStageIndex > targetStageIndex;
            const isScheduled = latestInterview?.status_wawancara === 'Terjadwal';
            const isRescheduleMode = isRescheduling || isPendingReschedule;

            if (isAppRejected && curStageIndex === targetStageIndex) {
                return {
                    bannerTitle: 'TAHAP WAWANCARA',
                    bannerBadge: 'TIDAK LOLOS',
                    boxTitle: 'STATUS EVALUASI WAWANCARA',
                    boxDesc: 'Terima kasih atas partisipasi Anda dalam sesi wawancara. Berdasarkan evaluasi akhir tim hiring, saat ini kami belum dapat melanjutkan proses rekrutmen Anda.',
                    interviewDone: true,
                };
            }

            if (isRescheduleMode) {
                return {
                    bannerTitle: 'JADWAL ULANG WAWANCARA',
                    bannerBadge: 'PENDING',
                    boxTitle: 'PENGAJUAN JADWAL ULANG WAWANCARA',
                    boxDesc: 'Silakan tentukan usulan tanggal dan jam baru jika Anda berhalangan hadir pada jadwal wawancara awal.',
                    isRescheduleState: true,
                };
            }

            if (rejectionInfo) {
                return {
                    bannerTitle: 'TAHAP WAWANCARA',
                    bannerBadge: 'JADWAL ULANG DITOLAK',
                    boxTitle: 'PENGAJUAN JADWAL ULANG DITOLAK',
                    boxDesc: `Pengajuan jadwal wawancara ulang Anda telah ditolak oleh HRD (Alasan: ${rejectionInfo}). Jadwal wawancara Anda tetap mengikuti jadwal yang tertera di bawah. Mohon menunggu tindakan HRD selanjutnya.`,
                    interviewDone: false,
                };
            }

            if (isInterviewDone) {
                const cleanNote = extractHrdNote(latestInterview?.catatan);
                return {
                    bannerTitle: 'TAHAP WAWANCARA',
                    bannerBadge: 'SELESAI',
                    boxTitle: 'Note !',
                    boxDesc: cleanNote || 'Wawancara telah selesai dilaksanakan. Tim HRD sedang memproses keputusan tahap selanjutnya.',
                    interviewDone: true,
                };
            }

            return {
                bannerTitle: 'TAHAP WAWANCARA',
                bannerBadge: isScheduled ? 'TERJADWAL' : 'WAWANCARA',
                boxTitle: 'UNDANGAN WAWANCARA',
                boxDesc: extractHrdNote(latestInterview?.catatan) || 'Mohon hadir tepat waktu sesuai jadwal wawancara yang tertera di bawah dan konfirmasi kehadiran Anda.',
                interviewDone: false,
            };
        }

        // Stage: Penawaran (hanya Full-Time)
        if (targetKey === 'penawaran') {
            const offerStatus = latestOffer?.status_penawaran || (curStageIndex > targetStageIndex ? 'Diterima' : 'Menunggu');
            const isWaiting = latestOffer?.status_penawaran === 'Menunggu';

            return {
                bannerTitle: `TAHAP ${stageNum}: SURAT PENAWARAN KERJA`,
                bannerBadge: isWaiting ? 'MENUNGGU AKSI' : offerStatus.toUpperCase(),
                boxTitle: 'SURAT PENAWARAN KERJA (OFFERING LETTER)',
                boxDesc: offerStatus === 'Diterima'
                    ? 'Selamat! Anda telah menerima surat penawaran kerja resmi ini. Berkas penawaran telah disetujui dan data Anda diproses ke tahap administrasi onboarding serta penerbitan Surat Keputusan (SK).'
                    : (offerStatus === 'Ditolak'
                        ? 'Anda telah menolak surat penawaran kerja ini.'
                        : 'Berdasarkan serangkaian evaluasi dan hasil wawancara yang memuaskan, kami dengan bangga menawarkan kesempatan berkarir di Cybers Blitz Nusantara. Silakan tinjau rincian penawaran berikut:'),
            };
        }

        // Stage: Dokumen Tambahan
        if (targetKey === 'dokumen') {
            const hasDocs = app.dokumen && app.dokumen.length > 0;
            return {
                bannerTitle: `TAHAP ${stageNum}: DOKUMEN TAMBAHAN & ONBOARDING`,
                bannerBadge: hasDocs ? 'TERSEDIA' : 'MENUNGGU UNGGAH',
                boxTitle: 'UNGGAH DOKUMEN TAMBAHAN / PENDUKUNG',
                boxDesc: 'Tim rekrutmen membutuhkan dokumen pendukung tambahan (seperti KTP, Ijazah, Transkrip Nilai, Portofolio, atau Sertifikat) untuk melengkapi berkas administrasi dan persiapan onboarding kerja Anda di Cybers Blitz Nusantara.',
            };
        }

        // Stage: Surat Keputusan
        if (targetKey === 'sk') {
            if (isAppRejected) {
                return {
                    bannerTitle: `TAHAP ${stageNum}: SURAT KEPUTUSAN RESMI`,
                    bannerBadge: 'TIDAK LOLOS',
                    boxTitle: 'STATUS AKHIR SELEKSI',
                    boxDesc: 'Terima kasih atas minat dan partisipasi Anda dalam proses rekrutmen di Cybers Blitz Nusantara. Setelah mempertimbangkan secara saksama, saat ini kami belum dapat melanjutkan proses lamaran Anda ke tahapan berikutnya. Kami menghargai waktu serta dedikasi yang Anda berikan.',
                };
            }

            return {
                bannerTitle: `TAHAP ${stageNum}: SURAT KEPUTUSAN RESMI`,
                bannerBadge: 'DITERIMA',
                boxTitle: 'SELAMAT! ANDA RESMI DITERIMA',
                boxDesc: 'Selamat bergabung dengan Cybers Blitz Nusantara! Anda dinyatakan resmi lolos seluruh tahapan seleksi. Tim HRD kami akan segera menghubungi Anda terkait kelengkapan administrasi dan jadwal onboarding.',
            };
        }

        // Default
        return {
            bannerTitle: 'LAMARAN DIKIRIM',
            bannerBadge: 'TERCATAT',
            boxTitle: 'STATUS LAMARAN',
            boxDesc: 'Berkas lamaran Anda telah berhasil dikirim dan tersimpan di sistem kami.',
        };
    };

    const stageInfo = getStageDetail(activeApp, viewedStageIndex, currentStageIndex);

    // Actions
    const handleAcceptOffer = (id_penawaran) => {
        if (confirm('Apakah Anda yakin ingin menerima penawaran pekerjaan ini?')) {
            router.post(`/pelamar/offers/${id_penawaran}/accept`, {}, {
                onSuccess: () => {
                    alert('Penawaran diterima!');
                }
            });
        }
    };

    const handleRejectOffer = (id_penawaran) => {
        setRejectOfferModal({
            open: true,
            id_penawaran: id_penawaran,
            alasan: ''
        });
    };

    const handleAcceptInterview = (id_wawancara) => {
        if (confirm('Konfirmasi kehadiran Anda pada jadwal wawancara ini?')) {
            router.post(`/pelamar/interviews/${id_wawancara}/accept`, {}, {
                onSuccess: () => {
                    alert('Undangan wawancara berhasil dikonfirmasi!');
                }
            });
        }
    };

    const handleOpenReschedule = () => {
        if (isPendingReschedule) {
            alert('Pengajuan jadwal ulang Anda sedang diproses oleh HRD. Harap menunggu konfirmasi sebelum mengajukan perubahan baru.');
            return;
        }
        if (isRescheduleLimitReached) {
            alert('Batas maksimal pengajuan jadwal ulang telah tercapai (maksimal 3 kali). Anda tidak dapat mengajukan perubahan jadwal lagi.');
            return;
        }
        let initialWaktu = rescheduleInfo?.waktu || '';
        const timeMatch = initialWaktu.match(/(\d{1,2})[:.](\d{2})/);
        if (timeMatch) {
            initialWaktu = `${timeMatch[1].padStart(2, '0')}:${timeMatch[2]}`;
        }
        setRescheduleForm({
            tanggal_baru: rescheduleInfo?.tanggal || '',
            waktu_baru: initialWaktu,
            alasan: rescheduleInfo?.alasan || ''
        });
        setIsRescheduling(true);
    };

    const handleSubmitRescheduleForm = (e) => {
        e.preventDefault();
        if (!latestInterview) return;
        if (isRescheduleLimitReached) {
            alert('Batas maksimal pengajuan jadwal ulang telah tercapai (maksimal 3 kali).');
            return;
        }
        if (!rescheduleForm.tanggal_baru.trim() || !rescheduleForm.waktu_baru.trim()) {
            alert('Mohon isi tanggal baru dan waktu yang diinginkan.');
            return;
        }
        const formattedWaktu = rescheduleForm.waktu_baru.includes('WIB')
            ? rescheduleForm.waktu_baru
            : `${rescheduleForm.waktu_baru} WIB`;

        router.post(`/pelamar/interviews/${latestInterview.id_wawancara}/reschedule`, {
            tanggal_baru: rescheduleForm.tanggal_baru,
            waktu_baru: formattedWaktu,
            alasan: rescheduleForm.alasan || ''
        }, {
            onSuccess: () => {
                setIsRescheduling(false);
                alert('Pengajuan berhasil diajukan!');
            },
            onError: (err) => {
                const msg = err.reschedule || Object.values(err)[0];
                if (msg) alert(msg);
            }
        });
    };

    const docCategories = [
        { value: 'KTP', label: 'KTP / Identitas' },
        { value: 'Ijazah', label: 'Ijazah / Transkrip' },
        { value: 'Portofolio', label: 'Portofolio / Sertifikat' },
        { value: 'SKCK', label: 'SKCK / Surat Keterangan' },
        { value: 'Lainnya', label: 'Dokumen Lainnya' },
    ];

    const isProtectedDocument = (jenis = '') => {
        const j = String(jenis || '').trim().toLowerCase();
        return j.includes('cv') || j.includes('resume') || j === 'surat sebelum sk' || j === 'sk' || j.includes('surat keputusan') || /\bsk\b/.test(j);
    };

    const uploadedDocCategories = new Set(
        (activeApp?.dokumen || []).map((d) => String(d.jenis_dokumen || '').trim())
    );

    const availableDocCategories = docCategories.filter((c) => !uploadedDocCategories.has(c.value));

    const handleOpenUploadModal = () => {
        const defaultType = availableDocCategories[0]?.value || 'KTP';
        setUploadModal({
            open: true,
            lamaranId: activeApp?.id_lamaran,
            docType: defaultType,
            file: null,
        });
    };

    const handleUploadDoc = (e) => {
        e.preventDefault();
        if (uploadedDocCategories.has(uploadModal.docType)) {
            alert(`Dokumen kategori ${uploadModal.docType} sudah diunggah dan tidak dapat diunggah ganda.`);
            return;
        }
        if (!uploadModal.file) {
            alert('Pilih file dokumen terlebih dahulu.');
            return;
        }
        const formData = new FormData();
        formData.append('jenis_dokumen', uploadModal.docType);
        formData.append('file_dokumen', uploadModal.file);

        router.post(`/pelamar/applications/${uploadModal.lamaranId}/documents`, formData, {
            onSuccess: () => {
                setUploadModal({ open: false, lamaranId: null, docType: 'KTP', file: null });
                alert('Dokumen berhasil diunggah!');
            },
            onError: (err) => {
                const msg = err?.jenis_dokumen || err?.file_dokumen || 'Dokumen gagal diunggah!';
                alert(msg);
            }
        });
    };

    const handleDeleteDoc = (doc) => {
        if (!activeApp?.id_lamaran || !doc?.id_dokumen) return;
        if (confirm(`Yakin ingin menghapus dokumen ${doc.jenis_dokumen} (${doc.file_dokumen})?`)) {
            router.delete(`/pelamar/applications/${activeApp.id_lamaran}/documents/${doc.id_dokumen}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <PelamarLayout title="Dashboard Pelamar">
            <div className="pelamar-dashboard-container">

                {/* Flash Messages */}
                {flash?.success && (
                    <div className="flash-success-row">
                        <span>{flash.success}</span>
                        <button onClick={() => router.reload()} className="flash-close-green">✕</button>
                    </div>
                )}
                {flash?.error && (
                    <div className="flash-error-row">
                        <span>{flash.error}</span>
                        <button onClick={() => router.reload()} className="flash-close-red">✕</button>
                    </div>
                )}

                {/* Main 2-Column Wireframe Grid */}
                <div className="pelamar-dashboard-grid">

                    {/* ══════════════════════════════════════════
                        KOLOM KIRI: "Lamaran" (List of applications)
                       ══════════════════════════════════════════ */}
                    <div className="pelamar-grid-left">
                        {/* Section Header */}
                        <SectionHeader title="Lamaran" meta={`${applications.length} Total`} />

                        {/* List of Application Cards */}
                        {applications.length === 0 ? (
                            <div className="pelamar-empty-card">
                                <p className="pelamar-empty-title">Belum ada lamaran diajukan</p>
                                <p className="pelamar-empty-desc">Mulai eksplorasi lowongan kerja yang tersedia sekarang.</p>
                                <a
                                    href="/jobs"
                                    className="btn-primary"
                                >
                                    + Cari Lowongan Sekarang
                                </a>
                            </div>
                        ) : (
                            <div className="pelamar-app-list">
                                {applications.map((app) => {
                                    const isSelected = app.id_lamaran === activeApp?.id_lamaran;
                                    const statusLower = (app.status_lamaran || '').toLowerCase();
                                    const appIsInternship = isInternshipType(app.lowongan?.tipe_pekerjaan);
                                    const hasOffer = !appIsInternship && app.penawaran && app.penawaran.length > 0;
                                    const isWaitingAction = (!appIsInternship && statusLower.includes('penawaran')) ||
                                        (app.wawancara && app.wawancara.some(w => w.status_wawancara === 'Terjadwal' || w.status_wawancara === 'Ditunda'));

                                    return (
                                        <div
                                            key={app.id_lamaran}
                                            onClick={() => {
                                                setSelectedId(app.id_lamaran);
                                                setSelectedStageIndex(null);
                                                setIsRescheduling(false);
                                            }}
                                            className={`card-interactive ${isSelected ? 'card-interactive-active' : ''}`}
                                        >
                                            {/* Row 1: Position Title & Top-Right Badge */}
                                            <div className="pelamar-card-top">
                                                <h3 className="pelamar-card-title">
                                                    {app.lowongan?.judul_lowongan || app.lowongan?.posisi || 'Frontend Engineer'}
                                                </h3>
                                                {isWaitingAction && (
                                                    <StatusBadge variant="pill">
                                                        MENUNGGU AKSI
                                                    </StatusBadge>
                                                )}
                                            </div>

                                            {/* Row 2: Subtitle (Tipe Lowongan — #Ref) */}
                                            <p className="pelamar-card-sub">
                                                Lamaran {app.lowongan?.tipe_pekerjaan || 'Full-Time'} — {formatRefNo(app.id_lamaran)}
                                            </p>

                                            {/* Row 3: Action Tag & Sent Date */}
                                            <div className="pelamar-card-foot">
                                                {/* Status / Stage Pill */}
                                                <div>
                                                    {statusLower.includes('ditolak') ? (
                                                        <StatusBadge variant="danger">DITOLAK</StatusBadge>
                                                    ) : statusLower.includes('diterima') || statusLower.includes('hired') ? (
                                                        <StatusBadge variant="success">DITERIMA</StatusBadge>
                                                    ) : statusLower.includes('dokumen') || (appIsInternship && statusLower.includes('pending')) ? (
                                                        <StatusBadge variant="outline">DOKUMEN TAMBAHAN</StatusBadge>
                                                    ) : !appIsInternship && (statusLower.includes('penawaran') || statusLower.includes('offer') || (hasOffer && !statusLower.includes('diterima'))) ? (
                                                        <StatusBadge variant="solid">PENAWARAN</StatusBadge>
                                                    ) : statusLower.includes('wawancara') ? (
                                                        <StatusBadge variant="solid">WAWANCARA</StatusBadge>
                                                    ) : (
                                                        <StatusBadge variant="outline">SCREENING</StatusBadge>
                                                    )}
                                                </div>

                                                {/* Date */}
                                                <span className="pelamar-card-date">
                                                    Dikirim {formatIndoDate(app.tanggal_lamaran)}
                                                </span>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        {/* Button: + CARI LOWONGAN LAINNYA */}
                        <a
                            href="/jobs"
                            className="btn-explore-more"
                        >
                            + CARI LOWONGAN LAINNYA
                        </a>
                    </div>


                    {/* ══════════════════════════════════════════
                        KOLOM KANAN: "Detail Lamaran"
                       ══════════════════════════════════════════ */}
                    <div className="pelamar-grid-right">
                        {/* Section Header */}
                        <SectionHeader title="Detail Lamaran" />

                        {applications.length === 0 ? (
                            <div className="card-base text-center py-16 px-6">
                                <div className="w-16 h-16 mx-auto mb-4 bg-gray-100 rounded-full flex items-center justify-center text-2xl">
                                    📄
                                </div>
                                <h3 className="text-base font-bold text-gray-800 mb-2">Belum Ada Lamaran Aktif</h3>
                                <p className="text-xs text-gray-500 max-w-md mx-auto mb-6 leading-relaxed">
                                    Akun Anda belum memiliki riwayat pengajuan lamaran pekerjaan. Seluruh tahapan seleksi rekrutmen akan ditampilkan secara otomatis di sini setelah Anda melamar lowongan.
                                </p>
                                <a href="/jobs" className="btn-primary inline-flex items-center text-xs px-5 py-2.5">
                                    Jelajahi Lowongan Kerja →
                                </a>
                            </div>
                        ) : (
                            <>
                        {/* 1. TAHAPAN REKRUTMEN (Stepper / Interactive Stage Tracker) */}
                        <div className="pelamar-stepper-card">
                            <div className="pelamar-stepper-head">
                                <div className="pelamar-stepper-title">
                                    <span>TAHAPAN REKRUTMEN</span>
                                    <span className="pelamar-stepper-sep">|</span>
                                    <span className="pelamar-stepper-hint">Klik tahapan mana saja untuk melihat data</span>
                                </div>
                                <div className="pelamar-stepper-status">
                                    Tahap Aktif: <strong className="pelamar-strong">{stepperSteps[currentStageIndex]}</strong>
                                </div>
                            </div>

                            {/* Stepper Grid with equal spacing, clean alignment & horizontal connecting strips */}
                            <div className="pelamar-stepper-track">
                                <div className="pelamar-stepper-steps">
                                    {stepperSteps.map((stepName, idx) => {
                                        const isDone = idx <= currentStageIndex && !isRejected;
                                        const isCurrent = idx === currentStageIndex;
                                        const isViewed = idx === viewedStageIndex;

                                        return (
                                            <div
                                                key={idx}
                                                onClick={() => {
                                                    setSelectedStageIndex(idx);
                                                    setIsRescheduling(false);
                                                }}
                                                role="button"
                                                tabIndex={0}
                                                onKeyDown={(e) => {
                                                    if (e.key === 'Enter' || e.key === ' ') {
                                                        e.preventDefault();
                                                        setSelectedStageIndex(idx);
                                                        setIsRescheduling(false);
                                                    }
                                                }}
                                                title={`Klik untuk melihat data tahapan: ${stepName}`}
                                                className="pelamar-step-btn group"
                                            >
                                                {/* Connecting horizontal strip between steps */}
                                                {idx > 0 && (
                                                    <div
                                                        className={`absolute top-5 -left-1/2 w-full h-[2px] -translate-y-1/2 z-0 pointer-events-none transition-colors ${
                                                            idx <= currentStageIndex && !isRejected ? 'bg-black' : 'bg-gray-300'
                                                        }`}
                                                    />
                                                )}

                                                {/* Square Box (z-10 so it cleanly overlays the strip) */}
                                                <div
                                                    className={`relative z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-xs flex items-center justify-center transition-all duration-200 ${
                                                        isDone
                                                            ? 'bg-black text-white shadow-xs'
                                                            : 'border-2 border-black bg-white text-black'
                                                    } ${
                                                        isViewed
                                                            ? 'ring-2 ring-black ring-offset-2 ring-offset-white scale-110 shadow-md'
                                                            : 'group-hover:scale-105'
                                                    }`}
                                                >
                                                    {isDone ? (
                                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3" className="stroke-white">
                                                            <polyline points="20 6 9 17 4 12"></polyline>
                                                        </svg>
                                                    ) : (
                                                        <div className={`w-3 h-3 sm:w-3.5 sm:h-3.5 border-2 border-black ${isViewed ? 'bg-black' : 'bg-white'}`}></div>
                                                    )}
                                                </div>

                                                {/* Step Label with Active & Current Indicators */}
                                                <div
                                                    className={`mt-2.5 text-[10px] sm:text-[11px] font-bold leading-tight px-1 min-h-[2.5rem] flex flex-col items-center justify-start transition-colors ${
                                                        isViewed
                                                            ? 'text-black underline underline-offset-4 decoration-2'
                                                            : 'text-gray-700 group-hover:text-black'
                                                    }`}
                                                >
                                                    <span>{stepName}</span>
                                                    {isViewed ? (
                                                        <span className="mt-1 text-[8px] sm:text-[9px] uppercase tracking-wider font-extrabold bg-black text-white px-1.5 py-0.5 rounded shadow-xs">
                                                            Dilihat
                                                        </span>
                                                    ) : isCurrent ? (
                                                        <span className="mt-1 text-[8px] sm:text-[9px] uppercase tracking-wider font-bold border border-black text-black px-1 py-0.2 rounded">
                                                            Tahap Kini
                                                        </span>
                                                    ) : null}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        {/* Mode Riwayat Alert Banner (when viewing non-current stage) */}
                        {viewedStageIndex !== currentStageIndex && (
                            <div className="pelamar-history-alert">
                                <div className="pelamar-history-text">
                                    <span className="font-bold uppercase tracking-wider bg-amber-200 text-amber-900 px-2 py-0.5 rounded text-[10px]">
                                        Mode Riwayat
                                    </span>
                                    <span>
                                        Anda sedang melihat data tahapan: <strong className="font-bold text-black">{stepperSteps[viewedStageIndex]}</strong>
                                    </span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setSelectedStageIndex(currentStageIndex)}
                                    className="pelamar-history-btn"
                                >
                                    Kembali ke Tahap Saat Ini ({stepperSteps[currentStageIndex]}) →
                                </button>
                            </div>
                        )}

                        {/* 2. Banner Bar + Details Container */}
                        <div className="pelamar-card-stage-wrap">
                            {/* Black Banner Bar */}
                            <div className="card-header-dark">
                                <span className="card-header-title">
                                    {stageInfo.bannerTitle}
                                </span>
                                <span className="card-header-badge">
                                    {stageInfo.bannerBadge}
                                </span>
                            </div>

                            {/* White Body Details */}
                            <div className="pelamar-stage-body">

                                {/* Sub-box A: Explanatory / Description Card (For stages other than wawancara) */}
                                {viewedStageKey !== 'wawancara' && (
                                    <div className="pelamar-stage-desc-card">
                                        <div className="pelamar-stage-desc-head">
                                            <h4 className="pelamar-stage-desc-title">
                                                {stageInfo.boxTitle}
                                            </h4>
                                            {viewedStageIndex === currentStageIndex ? (
                                                <span className="text-[10px] font-bold bg-black text-white px-2 py-0.5 rounded uppercase tracking-wider">
                                                    Tahap Terkini
                                                </span>
                                            ) : (
                                                <span className="text-[10px] font-bold bg-gray-200 text-gray-700 px-2 py-0.5 rounded uppercase tracking-wider">
                                                    Riwayat Tahap
                                                </span>
                                            )}
                                        </div>
                                        <p className="pelamar-stage-desc-text">
                                            {stageInfo.boxDesc}
                                        </p>
                                    </div>
                                )}

                                {/* Sub-box B: Specific Stage Info */}

                                {/* ── TAHAP 0: LAMARAN DITERIMA ── */}
                                {viewedStageKey === 'submitted' && (
                                    <div className="space-y-3">
                                        <div className="pelamar-stage-grid-2">
                                            <InfoCard
                                                label="TANGGAL PENGAJUAN"
                                                value={formatIndoDate(activeApp?.tanggal_lamaran)}
                                            />
                                            <InfoCard
                                                label="NOMOR REFERENSI"
                                                value={formatRefNo(activeApp?.id_lamaran)}
                                            />
                                            <InfoCard
                                                label="POSISI YANG DILAMAR"
                                                value={activeApp?.lowongan?.judul_lowongan || activeApp?.lowongan?.posisi}
                                            />
                                            <InfoCard
                                                label="STATUS PENDAFTARAN"
                                                value="BERKAS TERCATAT LENGKAP"
                                                valueClassName="text-green-700"
                                            />
                                        </div>

                                        {/* Dokumen Lamaran Awal */}
                                        <div className="card-base-sm bg-gray-50/60 space-y-2">
                                            <div className="text-xs font-bold text-gray-800 uppercase tracking-wider">
                                                Dokumen Lamaran Awal
                                            </div>
                                            {activeApp?.dokumen && activeApp.dokumen.length > 0 ? (
                                                <div className="space-y-1.5">
                                                    {activeApp.dokumen.map(doc => (
                                                        <div key={doc.id_dokumen} className="flex justify-between items-center text-xs p-2.5 bg-white border border-gray-300 rounded">
                                                            <div className="flex items-center gap-2">
                                                                <span className="font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded text-[10px]">FILE</span>
                                                                <span className="font-semibold text-gray-800">{doc.jenis_dokumen}: {doc.file_dokumen}</span>
                                                            </div>
                                                            <span className="text-gray-500 text-[10px]">Diunggah {formatIndoDate(doc.tanggal_upload)}</span>
                                                        </div>
                                                    ))}
                                                </div>
                                            ) : (
                                                <div className="p-3 bg-white border border-gray-200 rounded text-xs text-gray-600">
                                                    CV dan biodata pelamar tersimpan secara terpusat pada akun profil Anda.
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                )}

                                {/* ── TAHAP 1: SCREENING ── */}
                                {viewedStageKey === 'screening' && (() => {
                                    const hasScore = activeApp?.skor_kecocokan !== null && activeApp?.skor_kecocokan !== undefined;
                                    const skor = hasScore ? Number(activeApp.skor_kecocokan) : null;
                                    const skorLabel = !hasScore ? 'Belum Dinilai' : `${skor}%`;
                                    const screeningStatus = isRejected && currentStageIndex === 1
                                        ? 'TIDAK LOLOS'
                                        : currentStageIndex > 1
                                            ? 'LOLOS SELEKSI AWAL'
                                            : (skor !== null && skor >= 60)
                                                ? 'MEMENUHI SYARAT'
                                                : 'DALAM PENINJAUAN';

                                    return (
                                    <div className="space-y-3">
                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <InfoCard
                                                label="SKOR KECOCOKAN KUALIFIKASI"
                                                value={skorLabel}
                                                valueClassName="text-black font-extrabold"
                                            />
                                            <InfoCard
                                                label="STATUS SCREENING"
                                                value={screeningStatus}
                                                valueClassName={currentStageIndex > 1 ? 'text-green-700 font-bold' : (isRejected && currentStageIndex === 1 ? 'text-red-700 font-bold' : 'text-gray-800')}
                                            />
                                            <InfoCard
                                                label="TIM EVALUATOR"
                                                value="Talent Acquisition & HRD"
                                            />
                                            <InfoCard
                                                label="PENDIDIKAN TERAKHIR"
                                                value={activeApp?.pelamar?.pendidikan_terakhir || 'Sesuai Portofolio'}
                                            />
                                        </div>

                                        <div className="card-base-sm bg-gray-50/60 p-3 space-y-1.5 text-xs text-gray-700">
                                            <div className="font-bold text-gray-900 uppercase tracking-wider text-[11px]">Catatan Evaluasi Screening</div>
                                            <p className="leading-relaxed">
                                                Penilaian awal CV dan kualifikasi telah dianalisis berdasarkan kecocokan kompetensi, riwayat pendidikan, dan portofolio keahlian terhadap persyaratan lowongan {activeApp?.lowongan?.judul_lowongan || activeApp?.lowongan?.posisi || 'pekerjaan'}.
                                            </p>
                                        </div>
                                    </div>
                                    );
                                })()}

                                {/* ── TAHAP 2: WAWANCARA (INTERVIEW) ── */}
                                {viewedStageKey === 'wawancara' && (
                                    <div className="space-y-4">
                                        {/* OPTION A: RESCHEDULE FORM / PENDING VIEW (Image 1) */}
                                        {(isRescheduling || isPendingReschedule) ? (
                                            <div className="space-y-4">
                                                {/* If already submitted and waiting for HRD, and user is not editing */}
                                                {isPendingReschedule && !isRescheduling ? (
                                                    <div className="space-y-4">
                                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                            <div className="border border-gray-800 rounded-lg p-3 sm:p-4 bg-white">
                                                                <span className="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                    TANGGAL BARU
                                                                </span>
                                                                <span className="text-sm font-bold text-black block">
                                                                    {rescheduleInfo?.tanggal || rescheduleForm.tanggal_baru || '12 Agustus 2026'}
                                                                </span>
                                                            </div>
                                                            <div className="border border-gray-800 rounded-lg p-3 sm:p-4 bg-white">
                                                                <span className="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                    WAKTU
                                                                </span>
                                                                <span className="text-sm font-bold text-black block">
                                                                    {rescheduleInfo?.waktu || rescheduleForm.waktu_baru || '10.00 - 11.00 WIB'}
                                                                </span>
                                                            </div>
                                                        </div>

                                                        {rescheduleInfo?.alasan && (
                                                            <div className="border border-gray-800 rounded-lg p-3 bg-gray-50">
                                                                <span className="text-[10px] font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                    ALASAN
                                                                </span>
                                                                <p className="text-xs text-gray-800 font-medium">
                                                                    {rescheduleInfo.alasan}
                                                                </p>
                                                            </div>
                                                        )}

                                                        <div className="p-3 bg-amber-50 border border-amber-300 rounded text-xs text-amber-900 font-medium leading-relaxed">
                                                            ⚠️ <strong>Pengajuan Sedang Diproses</strong>: Anda telah mengajukan perubahan jadwal wawancara. Mohon menunggu konfirmasi jadwal baru dari tim HRD sebelum mengajukan perubahan lainnya.
                                                        </div>
                                                    </div>
                                                ) : (
                                                    /* Active Reschedule Form (Image 1) */
                                                    <form onSubmit={handleSubmitRescheduleForm} className="space-y-4">
                                                        <div className="flex items-center justify-between p-2.5 bg-gray-50 border border-gray-300 rounded text-xs">
                                                            <span className="font-semibold text-gray-700">Batas Pengajuan Jadwal Ulang:</span>
                                                            <span className={`font-extrabold px-2 py-0.5 rounded text-[11px] ${isRescheduleLimitReached ? 'bg-red-100 text-red-700 border border-red-300' : 'bg-white text-gray-900 border border-gray-400'}`}>
                                                                Pengajuan ke-{Math.min(currentRescheduleCount + 1, maxRescheduleLimit)} dari {maxRescheduleLimit} kali
                                                            </span>
                                                        </div>

                                                        {isRescheduleLimitReached && (
                                                            <div className="p-3 bg-red-50 border border-red-300 rounded text-xs text-red-800 font-semibold">
                                                                ⚠️ Batas maksimal 3 kali pengajuan jadwal ulang telah tercapai. Anda tidak dapat mengajukan lagi.
                                                            </div>
                                                        )}

                                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                            <div className="border border-gray-800 rounded-lg p-3 sm:p-4 bg-white flex items-center justify-between">
                                                                <div className="flex-1">
                                                                    <label className="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                        TANGGAL BARU
                                                                    </label>
                                                                    <input
                                                                        type="date"
                                                                        id="reschedule_tanggal_baru"
                                                                        value={rescheduleForm.tanggal_baru}
                                                                        onChange={(e) => setRescheduleForm({ ...rescheduleForm, tanggal_baru: e.target.value })}
                                                                        onClick={(e) => e.target.showPicker && e.target.showPicker()}
                                                                        className="w-full text-sm font-bold text-black border-none p-0 focus:ring-0 focus:outline-none bg-transparent cursor-pointer"
                                                                        required
                                                                    />
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    onClick={(e) => {
                                                                        e.preventDefault();
                                                                        const el = document.getElementById('reschedule_tanggal_baru');
                                                                        if (el) el.blur();
                                                                    }}
                                                                    className="px-2.5 py-1 bg-black text-white text-xs font-bold rounded hover:bg-gray-800 transition active:scale-95 ml-2 cursor-pointer"
                                                                    title="Konfirmasi Tanggal"
                                                                >
                                                                    OK
                                                                </button>
                                                            </div>
                                                            <div className="border border-gray-800 rounded-lg p-3 sm:p-4 bg-white flex items-center justify-between">
                                                                <div className="flex-1">
                                                                    <label className="text-[10px] sm:text-xs font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                        WAKTU
                                                                    </label>
                                                                    <input
                                                                        type="time"
                                                                        id="reschedule_waktu_baru"
                                                                        value={rescheduleForm.waktu_baru}
                                                                        onChange={(e) => setRescheduleForm({ ...rescheduleForm, waktu_baru: e.target.value })}
                                                                        onClick={(e) => e.target.showPicker && e.target.showPicker()}
                                                                        className="w-full text-sm font-bold text-black border-none p-0 focus:ring-0 focus:outline-none bg-transparent cursor-pointer"
                                                                        required
                                                                    />
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    onClick={(e) => {
                                                                        e.preventDefault();
                                                                        const el = document.getElementById('reschedule_waktu_baru');
                                                                        if (el) el.blur();
                                                                    }}
                                                                    className="px-2.5 py-1 bg-black text-white text-xs font-bold rounded hover:bg-gray-800 transition active:scale-95 ml-2 cursor-pointer"
                                                                    title="Konfirmasi Waktu"
                                                                >
                                                                    OK
                                                                </button>
                                                            </div>
                                                        </div>

                                                        {/* Optional Alasan */}
                                                        <div className="border border-gray-800 rounded-lg p-3 bg-white">
                                                            <label className="text-[10px] font-bold text-gray-500 uppercase tracking-wider block mb-1">
                                                                ALASAN PERUBAHAN JADWAL (OPSIONAL)
                                                            </label>
                                                            <input
                                                                type="text"
                                                                placeholder="Cantumkan alasan atau preferensi waktu jika ada..."
                                                                value={rescheduleForm.alasan}
                                                                onChange={(e) => setRescheduleForm({ ...rescheduleForm, alasan: e.target.value })}
                                                                className="w-full text-xs font-semibold text-black border-none p-0 focus:ring-0 focus:outline-none placeholder-gray-400 bg-transparent"
                                                            />
                                                        </div>

                                                        <div>
                                                            <button
                                                                type="submit"
                                                                className="btn-primary w-full text-xs !py-3 tracking-widest font-bold"
                                                            >
                                                                AJUKAN JADWAL ULANG
                                                            </button>
                                                            {!isPendingReschedule && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setIsRescheduling(false)}
                                                                    className="text-xs text-gray-500 hover:text-black font-semibold text-center w-full mt-2.5 block underline cursor-pointer"
                                                                >
                                                                    ← Batal & Kembali ke Undangan Wawancara
                                                                </button>
                                                            )}
                                                        </div>
                                                    </form>
                                                )}
                                            </div>
                                        ) : latestInterview ? (
                                            /* OPTION B: SCHEDULED (Image 3) OR COMPLETED (Image 2) */
                                            <>
                                                {/* Rejection Alert from HRD if previous reschedule was rejected (Pelamar 11) */}
                                                {rejectionInfo && (
                                                    <div className="p-4 bg-red-50 border-2 border-red-400 rounded-lg text-xs text-red-900 leading-relaxed space-y-2 shadow-xs">
                                                        <div className="flex items-center gap-2 font-bold text-red-800 text-sm">
                                                            <span>⚠️</span>
                                                            <span>Notifikasi: Jadwal Wawancara yang Diajukan Ditolak oleh HRD</span>
                                                        </div>
                                                        <p className="text-red-700 font-medium">
                                                            <strong>Alasan Penolakan HRD:</strong> {rejectionInfo}
                                                        </p>
                                                        <p className="text-[11px] text-gray-700 bg-white/70 p-2 rounded border border-red-200">
                                                            Jadwal yang Anda ajukan telah ditolak. Silakan ikuti jadwal wawancara semula yang tertera di bawah dan menunggu tindakan atau instruksi HRD selanjutnya.
                                                        </p>
                                                    </div>
                                                )}

                                                {/* Sub-box: UNDANGAN WAWANCARA or Note ! */}
                                                <div className="card-base-sm">
                                                    <div className="flex items-center justify-between mb-2">
                                                        <h4 className="text-xs font-bold text-gray-800 uppercase tracking-wider">
                                                            {latestInterview.status_wawancara === 'Selesai' ? 'Note !' : 'UNDANGAN WAWANCARA'}
                                                        </h4>
                                                        {latestInterview.status_wawancara === 'Selesai' && (
                                                            <span className="text-[10px] font-bold uppercase bg-green-100 text-green-800 border border-green-300 px-2 py-0.5 rounded">
                                                                ✓ Selesai
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="text-xs text-gray-600 leading-relaxed">
                                                        {stageInfo.boxDesc}
                                                    </p>
                                                </div>

                                                {/* 2-column info cards */}
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="STATUS WAWANCARA"
                                                        value={latestInterview.status_wawancara}
                                                        valueClassName={latestInterview.status_wawancara === 'Selesai' ? 'text-green-700 font-bold uppercase' : 'font-bold uppercase text-black'}
                                                    />
                                                    <InfoCard
                                                        label="TANGGAL WAWANCARA"
                                                        value={formatIndoDate(latestInterview.tanggal_wawancara)}
                                                    />
                                                    <InfoCard
                                                        label="WAKTU"
                                                        value={formatInterviewTime(latestInterview.tanggal_wawancara)}
                                                    />
                                                    <InfoCard
                                                        label="FORMAT"
                                                        value={latestInterview.format_wawancara === 'Online'
                                                            ? 'ONLINE ( ZOOM )'
                                                            : `OFFLINE (${latestInterview.lokasi || 'KANTOR PUSAT'})`}
                                                        valueClassName="uppercase font-bold text-black"
                                                    />
                                                    <InfoCard
                                                        label="PEWAWANCARA"
                                                        value={latestInterview.interviewer || '—'}
                                                        valueClassName="font-bold text-black"
                                                    />
                                                </div>

                                                {/* Link Meeting / Lokasi */}
                                                <InfoCard label="LINK MEETING">
                                                    {latestInterview.format_wawancara === 'Online' ? (
                                                        latestInterview.link_meeting ? (
                                                            <a
                                                                href={latestInterview.link_meeting}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="text-xs font-bold text-blue-600 hover:underline tracking-wide"
                                                            >
                                                                [ {latestInterview.link_meeting} ]
                                                            </a>
                                                        ) : (
                                                            <span className="text-xs font-bold text-black">[ LINK MEETING ]</span>
                                                        )
                                                    ) : (
                                                        <span className="text-xs font-bold text-black">{latestInterview.lokasi || 'Kantor Pusat'}</span>
                                                    )}
                                                </InfoCard>

                                                {/* 4 Metadata Cards inside Stage 2 (Image 2 & 3) */}
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="TANGGAL DIKIRIM"
                                                        value={formatIndoDate(activeApp?.tanggal_lamaran)}
                                                    />
                                                    <InfoCard
                                                        label="NOMOR REFERENSI"
                                                        value={formatRefNo(activeApp?.id_lamaran)}
                                                    />
                                                    <InfoCard
                                                        label="DEPARTMENT"
                                                        value={activeApp?.lowongan?.departemen || 'IT Department'}
                                                    />
                                                    <InfoCard
                                                        label="TIPE LOWONGAN"
                                                        value={activeApp?.lowongan?.tipe_pekerjaan || 'Full-Time'}
                                                    />
                                                </div>

                                                {/* Bottom action buttons for Terjadwal: [ JADWAL ULANG ] and [ TERIMA ] (Image 3) */}
                                                {latestInterview.status_wawancara === 'Terjadwal' && (
                                                    <div className="grid grid-cols-2 gap-3 pt-1">
                                                        {isRescheduleLimitReached ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => alert('Batas maksimal pengajuan jadwal ulang telah tercapai (3 kali). Anda tidak dapat mengajukan lagi.')}
                                                                className="btn-secondary w-full text-xs !py-3 tracking-widest font-bold opacity-75 cursor-not-allowed"
                                                                title="Batas maksimal 3 kali pengajuan telah tercapai"
                                                            >
                                                                BATAS JADWAL ULANG HABIS (3/3)
                                                            </button>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                onClick={handleOpenReschedule}
                                                                className="btn-primary w-full text-xs !py-3 tracking-widest font-bold"
                                                            >
                                                                JADWAL ULANG {currentRescheduleCount > 0 ? `(${currentRescheduleCount}/3)` : ''}
                                                            </button>
                                                        )}
                                                        <button
                                                            type="button"
                                                            onClick={() => handleAcceptInterview(latestInterview.id_wawancara)}
                                                            className="btn-primary w-full text-xs !py-3 tracking-widest font-bold"
                                                        >
                                                            {isInterviewAccepted ? 'TERKONFIRMASI ✓' : 'TERIMA'}
                                                        </button>
                                                    </div>
                                                )}
                                            </>
                                        ) : (
                                            /* Interview Not Yet Scheduled */
                                            <div className="space-y-3">
                                                <div className="card-base-sm">
                                                    <h4 className="text-xs font-bold text-gray-800 uppercase tracking-wider mb-2">
                                                        INFORMASI TAHAP WAWANCARA
                                                    </h4>
                                                    <p className="text-xs text-gray-600 leading-relaxed">
                                                        {stageInfo.boxDesc}
                                                    </p>
                                                </div>
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="STATUS TAHAPAN"
                                                        value={currentStageIndex > 2 ? "SELESAI (LOLOS)" : "DALAM PENJADWALAN"}
                                                        valueClassName={currentStageIndex > 2 ? "text-green-700 font-bold" : "text-black"}
                                                    />
                                                    <InfoCard
                                                        label="PEWAWANCARA"
                                                        value="Menunggu Penjadwalan"
                                                    />
                                                </div>
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="TANGGAL DIKIRIM"
                                                        value={formatIndoDate(activeApp?.tanggal_lamaran)}
                                                    />
                                                    <InfoCard
                                                        label="NOMOR REFERENSI"
                                                        value={formatRefNo(activeApp?.id_lamaran)}
                                                    />
                                                    <InfoCard
                                                        label="DEPARTMENT"
                                                        value={activeApp?.lowongan?.departemen || 'IT Department'}
                                                    />
                                                    <InfoCard
                                                        label="TIPE LOWONGAN"
                                                        value={activeApp?.lowongan?.tipe_pekerjaan || 'Full-Time'}
                                                    />
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* ── TAHAP PENAWARAN (OFFERING) ── */}
                                {viewedStageKey === 'penawaran' && (
                                    <div className="space-y-3">
                                        {latestOffer ? (
                                            <>
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="POSISI KERJA"
                                                        value={latestOffer.posisi_kerja || activeApp?.lowongan?.judul_lowongan || activeApp?.lowongan?.posisi}
                                                    />
                                                    <InfoCard
                                                        label="NOMINAL GAJI DITAWARKAN"
                                                        value={`Rp ${Number(latestOffer.nominal_gaji).toLocaleString('id-ID')} / Bulan`}
                                                    />
                                                    <InfoCard
                                                        label="LOKASI KERJA"
                                                        value={latestOffer.lokasi_kerja || activeApp?.lowongan?.lokasi}
                                                    />
                                                    <InfoCard
                                                        label="STATUS PENAWARAN"
                                                        value={latestOffer.status_penawaran}
                                                        valueClassName="uppercase font-bold"
                                                    />
                                                </div>

                                                {latestOffer.tanggal_penawaran && (
                                                    <InfoCard
                                                        label="TANGGAL PENERBITAN PENAWARAN"
                                                        value={formatIndoDate(latestOffer.tanggal_penawaran)}
                                                    />
                                                )}

                                                {latestOffer.status_penawaran === 'Menunggu' ? (
                                                    <div className="grid grid-cols-2 gap-3 pt-2">
                                                        <button
                                                            type="button"
                                                            onClick={() => handleRejectOffer(latestOffer.id_penawaran)}
                                                            className="btn-secondary w-full"
                                                        >
                                                            TOLAK PENAWARAN
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleAcceptOffer(latestOffer.id_penawaran)}
                                                            className="btn-primary w-full"
                                                        >
                                                            TERIMA PENAWARAN
                                                        </button>
                                                    </div>
                                                ) : latestOffer.status_penawaran === 'Diterima' ? (
                                                    <div className="p-3 bg-green-50 border border-green-200 rounded text-xs text-green-800 font-semibold flex items-center gap-2">
                                                        <span>✓</span>
                                                        <span>Anda telah resmi menerima tawaran kerja ini. Berkas penawaran telah disetujui untuk proses administrasi onboarding.</span>
                                                    </div>
                                                ) : (
                                                    <div className="p-3 bg-red-50 border border-red-200 rounded text-xs text-red-800 font-semibold flex items-center gap-2">
                                                        <span>✕</span>
                                                        <span>Penawaran kerja ini telah ditolak.</span>
                                                    </div>
                                                )}
                                            </>
                                        ) : (
                                            <div className="space-y-3">
                                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <InfoCard
                                                        label="POSISI KERJA"
                                                        value={activeApp?.lowongan?.judul_lowongan || activeApp?.lowongan?.posisi}
                                                    />
                                                    <InfoCard
                                                        label="STATUS PENAWARAN"
                                                        value={currentStageIndex > 3 ? "DITERIMA & DISETUJUI" : "DALAM PENYIAPAN"}
                                                        valueClassName={currentStageIndex > 3 ? "text-green-700 font-bold" : "text-gray-800"}
                                                    />
                                                    <InfoCard
                                                        label="DEPARTEMEN"
                                                        value={activeApp?.lowongan?.departemen}
                                                    />
                                                    <InfoCard
                                                        label="LOKASI KERJA"
                                                        value={activeApp?.lowongan?.lokasi}
                                                    />
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {/* ── TAHAP DOKUMEN TAMBAHAN ── */}
                                {viewedStageKey === 'dokumen' && (
                                    <div className="space-y-3">
                                        {suratSebelumSk && (
                                            <div className="pelamar-sk-card border-blue-300 bg-blue-50/40">
                                                <div className="pelamar-sk-header">
                                                    <div className="flex items-center gap-3">
                                                        <div className="pelamar-sk-icon-box bg-blue-700 text-white">
                                                            PDF
                                                        </div>
                                                        <div>
                                                            <h5 className="pelamar-sk-title">
                                                                {suratSebelumSk.file_dokumen || 'Surat_Sebelum_SK.pdf'}
                                                            </h5>
                                                            <p className="pelamar-sk-subtitle">
                                                                Surat Sebelum SK (Surat Balasan / Pengantar dari HRD) • Diunggah {formatIndoDate(suratSebelumSk.tanggal_upload)}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <StatusBadge variant="solid">
                                                        SURAT HRD
                                                    </StatusBadge>
                                                </div>
                                                <div className="pelamar-sk-actions">
                                                    <a
                                                        href={`/pelamar/applications/${activeApp?.id_lamaran}/surat-sebelum-sk`}
                                                        download={suratSebelumSk.file_dokumen || 'Surat_Sebelum_SK.pdf'}
                                                        className="btn-sk-download"
                                                    >
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                            <polyline points="7 10 12 15 17 10"></polyline>
                                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                                        </svg>
                                                        UNDUH SURAT (PDF)
                                                    </a>
                                                </div>
                                            </div>
                                        )}
                                    <div className="card-base-sm space-y-3">
                                        <div className="flex justify-between items-center">
                                            <span className="text-xs font-bold text-black uppercase tracking-wider">
                                                Dokumen Pendukung Yang Diunggah
                                            </span>
                                            <button
                                                type="button"
                                                onClick={handleOpenUploadModal}
                                                disabled={availableDocCategories.length === 0}
                                                className="btn-primary-sm"
                                                title={availableDocCategories.length === 0 ? 'Semua kategori dokumen sudah diunggah' : 'Unggah dokumen tambahan'}
                                            >
                                                + Unggah Dokumen
                                            </button>
                                        </div>
                                        {activeApp?.dokumen && activeApp.dokumen.length > 0 ? (
                                            <div className="space-y-1.5">
                                                {activeApp.dokumen.map(doc => (
                                                    <div key={doc.id_dokumen} className="flex justify-between items-center gap-2 text-xs p-2.5 bg-gray-50 border border-gray-200 rounded">
                                                        <div className="flex items-center gap-2 min-w-0">
                                                            <span className="font-bold text-red-600 bg-red-100 px-1.5 py-0.5 rounded text-[10px] shrink-0">FILE</span>
                                                            <span className="font-semibold text-gray-800 truncate">{doc.jenis_dokumen}: {doc.file_dokumen}</span>
                                                        </div>
                                                        <div className="flex items-center gap-2 shrink-0">
                                                            <span className="text-gray-500 text-[10px]">{formatIndoDate(doc.tanggal_upload)}</span>
                                                            {!isProtectedDocument(doc.jenis_dokumen) && (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => handleDeleteDoc(doc)}
                                                                    className="doc-delete-btn"
                                                                    title="Hapus dokumen tambahan"
                                                                >
                                                                    Hapus
                                                                </button>
                                                            )}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        ) : (
                                            <p className="text-xs text-gray-500 italic">Belum ada dokumen tambahan yang diunggah.</p>
                                        )}
                                    </div>
                                    </div>
                                )}

                                {/* ── TAHAP SURAT KEPUTUSAN (SK) ── */}
                                {viewedStageKey === 'sk' && (() => {
                                    const uploadedSK = activeApp?.dokumen?.find(d => {
                                        const j = (d.jenis_dokumen || '').trim().toLowerCase();
                                        return j === 'sk' || j.includes('surat keputusan') || /\bsk\b/.test(j);
                                    });

                                    return (
                                    <>
                                        {!isRejected ? (
                                            <div className="pelamar-sk-card">
                                                <div className="pelamar-sk-header">
                                                    <div className="flex items-center gap-3">
                                                        <div className="pelamar-sk-icon-box">
                                                            PDF
                                                        </div>
                                                        <div>
                                                            <h5 className="pelamar-sk-title">
                                                                {uploadedSK
                                                                    ? uploadedSK.file_dokumen
                                                                    : `Surat_Keputusan_Penerimaan_${String(activeApp?.id_lamaran || '').padStart(4, '0')}.pdf`}
                                                            </h5>
                                                            <p className="pelamar-sk-subtitle">
                                                                {uploadedSK
                                                                    ? 'Dokumen Resmi Keputusan Penerimaan Kerja • Terverifikasi HRD'
                                                                    : 'Dokumen Resmi Keputusan Penerimaan Kerja • Diterbitkan Sistem'}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <StatusBadge variant="success">
                                                        RESMI DITERBITKAN
                                                    </StatusBadge>
                                                </div>

                                                <p className="pelamar-sk-desc">
                                                    {uploadedSK
                                                        ? 'Sistem telah menerima dan memproses Surat Keputusan (SK) dari tim HRD. Anda dapat mengunduh berkas ini sebagai bukti kelulusan seleksi dan arsip resmi untuk keperluan administrasi onboard.'
                                                        : 'Anda telah dinyatakan resmi diterima. Anda dapat langsung mengunduh berkas Surat Keputusan (SK) penerimaan kerja dalam format PDF di bawah ini sebagai bukti kelulusan seleksi dan arsip administrasi.'}
                                                </p>

                                                <div className="pelamar-sk-actions flex flex-wrap gap-2">
                                                    <a
                                                        href={`/pelamar/applications/${activeApp?.id_lamaran}/surat-keputusan`}
                                                        download={uploadedSK?.file_dokumen || `Surat_Keputusan_Penerimaan_${String(activeApp?.id_lamaran || '').padStart(4, '0')}.pdf`}
                                                        className="btn-sk-download"
                                                    >
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                            <polyline points="7 10 12 15 17 10"></polyline>
                                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                                        </svg>
                                                        UNDUH SURAT KEPUTUSAN (PDF)
                                                    </a>
                                                    {suratSebelumSk && (
                                                        <a
                                                            href={`/pelamar/applications/${activeApp?.id_lamaran}/surat-sebelum-sk`}
                                                            download={suratSebelumSk.file_dokumen || 'Surat_Sebelum_SK.pdf'}
                                                            className="btn-secondary text-xs !py-2.5 !px-4 inline-flex items-center gap-2 font-bold uppercase tracking-wider"
                                                        >
                                                            UNDUH SURAT SEBELUM SK (PDF)
                                                        </a>
                                                    )}
                                                </div>
                                            </div>
                                        ) : (
                                            <div className="p-4 bg-red-50 border border-red-200 rounded-lg text-xs text-red-800 space-y-2">
                                                <div className="font-bold uppercase tracking-wider text-sm">Hasil Akhir: Tidak Lolos Seleksi</div>
                                                <p className="leading-relaxed">
                                                    Kami mengucapkan terima kasih atas dedikasi dan waktu yang Anda luangkan dalam mengikuti tahapan seleksi di Cybers Blitz Nusantara. Data profil Anda tetap tersimpan dalam talent pool kami untuk kesempatan karir di masa mendatang.
                                                </p>
                                            </div>
                                        )}
                                    </>
                                    );
                                })()}

                                {/* ── TAHAPAN BELUM DIBUKA (FUTURE STAGE) ── */}
                                {viewedStageIndex > currentStageIndex && !isRejected && (
                                    <div className="card-base-sm bg-gray-50 border-dashed border-gray-400 p-6 text-center space-y-3">
                                        <div className="w-10 h-10 mx-auto rounded-full bg-gray-200 flex items-center justify-center text-gray-500">
                                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <h5 className="text-xs font-bold text-gray-800 uppercase tracking-wider">
                                                Tahap {stepperSteps[viewedStageIndex]} Belum Dibuka
                                            </h5>
                                            <p className="text-xs text-gray-500 max-w-md mx-auto mt-1">
                                                Lamaran Anda saat ini masih berada di tahap <strong>{stepperSteps[currentStageIndex]}</strong>. Anda dapat melihat dan mengakses rincian tahap ini setelah tahapan sebelumnya selesai dan dinyatakan lolos.
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => setSelectedStageIndex(currentStageIndex)}
                                            className="btn-primary-sm"
                                        >
                                            Kembali ke Tahap Saat Ini ({stepperSteps[currentStageIndex]})
                                        </button>
                                    </div>
                                )}

                                {/* ── SUB-BOX C: THE 4-GRID COMMON METADATA (FOR STAGES OTHER THAN WAWANCARA) ── */}
                                {viewedStageKey !== 'wawancara' && (
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                        <InfoCard
                                            label="TANGGAL DIKIRIM"
                                            value={formatIndoDate(activeApp?.tanggal_lamaran)}
                                        />
                                        <InfoCard
                                            label="NOMOR REFERENSI"
                                            value={formatRefNo(activeApp?.id_lamaran)}
                                        />
                                        <InfoCard
                                            label="DEPARTMENT"
                                            value={activeApp?.lowongan?.departemen || 'IT Department'}
                                        />
                                        <InfoCard
                                            label="TIPE LOWONGAN"
                                            value={activeApp?.lowongan?.tipe_pekerjaan || 'Full-Time'}
                                        />
                                    </div>
                                )}

                            </div>
                        </div>
                        </>
                        )}
                    </div>

                </div>

            </div>



            {/* ══ MODAL UPLOAD DOKUMEN TAMBAHAN ══ */}
            <PelamarModal
                isOpen={uploadModal.open}
                onClose={() => setUploadModal({ open: false, lamaranId: null, docType: 'KTP', file: null })}
                title="Unggah Dokumen Tambahan"
            >
                <form onSubmit={handleUploadDoc} className="space-y-4">
                    {(errors.jenis_dokumen || errors.file_dokumen) && (
                        <div className="p-2.5 bg-red-50 border border-red-300 text-red-700 text-xs font-semibold rounded">
                            {errors.jenis_dokumen || errors.file_dokumen}
                        </div>
                    )}
                    <div>
                        <label className="form-label-base">
                            Jenis Dokumen
                        </label>
                        <select
                            value={uploadModal.docType}
                            onChange={(e) => setUploadModal({ ...uploadModal, docType: e.target.value })}
                            className="form-select-base"
                        >
                            {docCategories.map((cat) => {
                                const isAlreadyUploaded = uploadedDocCategories.has(cat.value);
                                return (
                                    <option
                                        key={cat.value}
                                        value={cat.value}
                                        disabled={isAlreadyUploaded}
                                    >
                                        {cat.label}{isAlreadyUploaded ? ' (Sudah diunggah)' : ''}
                                    </option>
                                );
                            })}
                        </select>
                        <p className="text-[11px] text-gray-500 mt-1">
                            Kategori yang sudah diunggah tidak dapat dipilih ulang sebelum dokumen sebelumnya dihapus.
                        </p>
                    </div>

                    <div>
                        <label className="form-label-base">
                            Pilih File (PDF / Gambar, Maks 5MB)
                        </label>
                        <input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            onChange={(e) => setUploadModal({ ...uploadModal, file: e.target.files[0] })}
                            className="form-input-base"
                            required
                        />
                    </div>

                    <div className="flex justify-end gap-2 pt-2 border-t border-gray-200">
                        <button
                            type="button"
                            onClick={() => setUploadModal({ open: false, lamaranId: null, docType: 'KTP', file: null })}
                            className="btn-secondary-sm"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            className="btn-primary-sm"
                        >
                            Unggah File
                        </button>
                    </div>
                </form>
            </PelamarModal>

            {/* ══ MODAL TOLAK / NEGOSIASI PENAWARAN (IR24 / TC35) ══ */}
            <PelamarModal
                isOpen={rejectOfferModal.open}
                onClose={() => setRejectOfferModal({ open: false, id_penawaran: null, alasan: '' })}
                title="Tolak Penawaran / Negosiasi"
                maxWidth="max-w-md"
            >
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.post(
                            `/pelamar/offers/${rejectOfferModal.id_penawaran}/reject`,
                            { alasan: rejectOfferModal.alasan },
                            {
                                onSuccess: () => {
                                    setRejectOfferModal({ open: false, id_penawaran: null, alasan: '' });
                                    alert('Negoisasi telah terkirim!');
                                },
                            }
                        );
                    }}
                    className="space-y-4"
                >
                    <div>
                        <label className="text-xs font-bold text-gray-700 block mb-1">
                            Alasan Penolakan / Negosiasi:
                        </label>
                        <textarea
                            rows="4"
                            className="w-full text-xs border border-gray-300 rounded p-2 focus:ring-1 focus:ring-black"
                            placeholder="Tuliskan alasan penolakan atau usulan penyesuaian gaji/benefit yang Anda harapkan..."
                            value={rejectOfferModal.alasan}
                            onChange={(e) =>
                                setRejectOfferModal({ ...rejectOfferModal, alasan: e.target.value })
                            }
                            required
                        />
                    </div>
                    <div className="flex justify-end gap-2 pt-2 border-t border-gray-200">
                        <button
                            type="button"
                            onClick={() =>
                                setRejectOfferModal({ open: false, id_penawaran: null, alasan: '' })
                            }
                            className="btn-secondary-sm"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            className="btn-primary-sm"
                        >
                            Kirim
                        </button>
                    </div>
                </form>
            </PelamarModal>
        </PelamarLayout>
    );
}
