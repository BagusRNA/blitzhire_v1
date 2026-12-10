import React, { useEffect, useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import Header from '@/Components/Header';
import Footer from '@/Components/Footer';

export default function LandingPage({ stats = {}, recentJobs = [] }) {
    const { flash } = usePage().props;
    const [liveStats, setLiveStats] = useState(stats);

    useEffect(() => {
        setLiveStats(stats);
    }, [stats]);

    useEffect(() => {
        let active = true;

        const refreshStats = async () => {
            try {
                const res = await fetch('/landing-stats', {
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const fresh = await res.json();
                if (active && fresh && typeof fresh === 'object') {
                    setLiveStats(fresh);
                }
            } catch {
                // Ignore transient network errors during background refresh
            }
        };

        refreshStats();

        const handleVisibility = () => {
            if (document.visibilityState === 'visible') {
                refreshStats();
            }
        };

        window.addEventListener('focus', refreshStats);
        window.addEventListener('pageshow', refreshStats);
        document.addEventListener('visibilitychange', handleVisibility);

        const intervalId = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                refreshStats();
            }
        }, 5000);

        return () => {
            active = false;
            window.removeEventListener('focus', refreshStats);
            window.removeEventListener('pageshow', refreshStats);
            document.removeEventListener('visibilitychange', handleVisibility);
            window.clearInterval(intervalId);
        };
    }, []);

    return (
        <div className="landing-wrapper">
            <Head title="Careers — Cybers Blitz Nusantara" />

            {/* Header / Navbar (TETAP SESUAI ASLINYA) */}
            <Header />

            <main className="landing-main">
                {/* Flash Error Banner (TC28 / TC48 Access Denial) */}
                {flash?.error && (
                    <div className="max-w-6xl mx-auto my-4 px-4">
                        <div className="bg-red-50 border border-red-300 text-red-800 px-4 py-3 rounded-md flex items-center justify-between text-sm font-semibold shadow-xs">
                            <div className="flex items-center gap-2">
                                <svg className="w-5 h-5 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fillRule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clipRule="evenodd" />
                                </svg>
                                <span>{flash.error}</span>
                            </div>
                        </div>
                    </div>
                )}
                {/* 1. Hero Section */}
                <section className="landing-hero-section">
                    <div className="landing-hero-grid">
                        {/* Hero Left Content */}
                        <div className="landing-hero-left">
                            <span className="landing-eyebrow">
                                CYBERS BLITZ NUSANTARA — CAREERS
                            </span>

                            <h1 className="landing-hero-title">
                                Bangun Karir Anda<br />
                                Bersama Kami
                            </h1>

                            <p className="landing-hero-desc">
                                Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.
                            </p>

                            {/* Hero Action Buttons */}
                            <div className="landing-btn-group">
                                <Link
                                    href="/jobs"
                                    className="landing-btn-primary"
                                >
                                    <span>LIHAT LOWONGAN</span>
                                    <span className="landing-btn-arrow">&rarr;</span>
                                </Link>

                                <Link
                                    href="/login"
                                    className="landing-btn-outline"
                                >
                                    SIGN IN / REGISTER
                                </Link>
                            </div>

                            {/* Hero Stats */}
                            <div className="landing-stats-row">
                                <div className="landing-stat-item">
                                    <div className="landing-stat-divider"></div>
                                    <div>
                                        <div className="landing-stat-val">
                                            {Number(liveStats.jobs ?? 0).toLocaleString('id-ID')}
                                        </div>
                                        <div className="landing-stat-lbl">
                                            OPEN POSITIONS
                                        </div>
                                    </div>
                                </div>

                                <div className="landing-stat-item">
                                    <div className="landing-stat-divider"></div>
                                    <div>
                                        <div className="landing-stat-val">
                                            {Number(liveStats.hired ?? 0).toLocaleString('id-ID')}
                                        </div>
                                        <div className="landing-stat-lbl">
                                            APPLICANTS PLACED
                                        </div>
                                    </div>
                                </div>

                                <div className="landing-stat-item">
                                    <div className="landing-stat-divider"></div>
                                    <div>
                                        <div className="landing-stat-val">
                                            {liveStats.offer_acceptance_rate ?? 0}%
                                        </div>
                                        <div className="landing-stat-lbl">
                                            OFFER ACCEPTANCE RATE
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Hero Right Image */}
                        <div className="landing-hero-right">
                            <div className="landing-hero-img-box">
                                <img
                                    src="/images/hero-team.jpg"
                                    alt="Cybers Blitz Nusantara Careers - Team Collaboration"
                                    className="landing-hero-img"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                {/* 2. Cara Kerja / Proses Rekrutmen Kami */}
                <section className="landing-process-section">
                    <div className="landing-section-header">
                        <span className="landing-section-eyebrow">
                            CARA KERJA
                        </span>
                        <h2 className="landing-section-title">
                            Proses Rekrutmen Kami
                        </h2>
                        <div className="landing-title-underline"></div>
                    </div>

                    <div className="landing-process-grid">
                        {/* Card 1 */}
                        <div className="landing-process-card">
                            <div>
                                <div className="landing-process-badge">
                                    1
                                </div>
                                <h3 className="landing-process-card-title">
                                    Daftar Online
                                </h3>
                                <p className="landing-process-card-desc">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.
                                </p>
                            </div>
                        </div>

                        {/* Card 2 */}
                        <div className="landing-process-card">
                            <div>
                                <div className="landing-process-badge">
                                    2
                                </div>
                                <h3 className="landing-process-card-title">
                                    Screening Pintar
                                </h3>
                                <p className="landing-process-card-desc">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.
                                </p>
                            </div>
                        </div>

                        {/* Card 3 */}
                        <div className="landing-process-card">
                            <div>
                                <div className="landing-process-badge">
                                    3
                                </div>
                                <h3 className="landing-process-card-title">
                                    Wawancara
                                </h3>
                                <p className="landing-process-card-desc">
                                    Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {/* 3. Call to Action / Explore Section */}
                <section className="landing-roles-section">
                    <div className="landing-roles-topbar">
                        <div>
                            <h2 className="landing-roles-title">
                                Siap menjelajahi posisi yang tersedia?
                            </h2>
                            <p className="landing-roles-desc">
                                Kami memiliki posisi full-time dan magang (PKL) yang tersedia di berbagai bidang, termasuk Engineering, Design, Product, dan lainnya.
                            </p>
                        </div>

                        <Link
                            href="/jobs"
                            className="landing-roles-btn"
                        >
                            <span>LIHAT LOWONGAN KERJA</span>
                            <span className="landing-btn-arrow">&rarr;</span>
                        </Link>
                    </div>

                    <div className="landing-roles-grid">
                        {/* Card: Full-Time Roles */}
                        <Link
                            href="/jobs?type=Full-Time"
                            className="landing-role-card"
                        >
                            <div className="landing-role-icon-box landing-role-icon-box--solid">
                                <div className="landing-role-icon-inner-solid"></div>
                            </div>
                            <div className="landing-role-body">
                                <div className="landing-role-header">
                                    <h3 className="landing-role-name">
                                        Full-Time Roles
                                    </h3>
                                    <span className="landing-role-badge-solid">
                                        {liveStats.fulltime ?? 0} TERSEDIA
                                    </span>
                                </div>
                                <p className="landing-role-info">
                                    Posisi tetap dengan tunjangan lengkap, program orientasi, dan jalur pengembangan karier.
                                </p>
                            </div>
                        </Link>

                        {/* Card: Internship/PKL Roles */}
                        <Link
                            href="/jobs?type=Internship/PKL"
                            className="landing-role-card"
                        >
                            <div className="landing-role-icon-box landing-role-icon-box--outline">
                                <div className="landing-role-icon-inner-outline"></div>
                            </div>
                            <div className="landing-role-body">
                                <div className="landing-role-header">
                                    <h3 className="landing-role-name">
                                        Internship/PKL Roles
                                    </h3>
                                    <span className="landing-role-badge-outline">
                                        {liveStats.internship ?? 0} TERSEDIA
                                    </span>
                                </div>
                                <p className="landing-role-info">
                                    Program terstruktur berdurasi 3–6 bulan bagi mahasiswa. Dokumen akademik diperlukan.
                                </p>
                            </div>
                        </Link>
                    </div>
                </section>
            </main>

            {/* Footer (TETAP SESUAI ASLINYA) */}
            <Footer />
        </div>
    );
}
