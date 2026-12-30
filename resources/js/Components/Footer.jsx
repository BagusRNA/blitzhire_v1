import React from 'react';
import { Link } from '@inertiajs/react';

export default function Footer() {
    return (
        <footer className="footer-container">
            <div className="footer-inner">
                <div className="footer-brand-box">
                    <div className="inline-flex items-center justify-center rounded bg-black border border-gray-700 p-1.5 flex-shrink-0">
                        <img
                            src="/images/logo-cbn-icon-gitlab-dark.png"
                            alt="Cybers Blitz Nusantara"
                            className="h-7 w-auto object-contain"
                        />
                    </div>
                    <div className="footer-meta-row">
                        <span>Cybers Blitz Nusantara</span>
                        <span className="footer-dot">●</span>
                        <span>2026</span>
                    </div>
                </div>
                <div>
                    <Link href="#" className="footer-link">
                        CONTACT US
                    </Link>
                </div>
            </div>
        </footer>
    );
}
