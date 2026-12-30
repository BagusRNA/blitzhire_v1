import React, { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';

export default function HRDLogin({ status }) {
    const [showSuccessModal, setShowSuccessModal] = useState(Boolean(status));
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        kata_sandi: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('hrd.auth.login'));
    };

    return (
        <div className="auth-page-dark">
            <Head title="HRD Login - BlitzHire" />
            
            <div className="w-full max-w-md">
                {/* Header */}
                <div className="text-center mb-8">
                    <Link href="/" className="inline-flex items-center justify-center gap-3 text-3xl font-black text-white bg-black rounded-lg px-4 py-2 tracking-tight uppercase">
                        <img
                            src="/images/logo-cbn-icon-gitlab-dark.png"
                            alt="Cybers Blitz Nusantara"
                            className="h-9 w-auto object-contain"
                        />
                        <span>BlitzHire</span>
                    </Link>
                    <p className="mt-2 text-gray-500 font-bold text-xs uppercase tracking-wider">HR Portal — Admin Access</p>
                </div>

                {/* Card */}
                <div className="auth-card-dark">
                    <h2 className="text-xl font-bold text-black mb-1 uppercase tracking-tight">Welcome back</h2>
                    <p className="text-gray-500 text-xs mb-6">Sign in to manage your recruitment pipeline.</p>

                    {status && <div className="mb-4 p-3 bg-gray-100 border border-gray-800 text-black rounded text-xs font-bold">{status}</div>}

                    <form onSubmit={submit} className="space-y-4" noValidate>
                        <div>
                            <label className="auth-label-dark">Email Address</label>
                            <input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={e => setData('email', e.target.value)}
                                placeholder="hrd@blitzhire.com"
                                className="auth-input-dark"
                            />
                            {errors.email && <p className="form-error-base text-red-600 font-bold text-xs mt-1">{errors.email}</p>}
                        </div>

                        <div>
                            <div className="flex justify-between items-center mb-1">
                                <label className="auth-label-dark mb-0">Password</label>
                                <Link href={route('password.request', { role: 'hrd', fresh: 1 })} className="text-xs text-black font-bold hover:underline">
                                    Lupa Sandi?
                                </Link>
                            </div>
                            <input
                                id="kata_sandi"
                                type="password"
                                value={data.kata_sandi}
                                onChange={e => setData('kata_sandi', e.target.value)}
                                placeholder="••••••••"
                                className="auth-input-dark"
                            />
                            {errors.kata_sandi && <p className="form-error-base text-red-600 font-bold text-xs mt-1">{errors.kata_sandi}</p>}
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="auth-btn-dark"
                        >
                            {processing ? 'Signing in...' : 'Sign In as HRD'}
                        </button>
                    </form>
                </div>

                <p className="text-center text-gray-500 text-xs mt-6">
                    Are you a candidate?{' '}
                    <Link href={route('pelamar.auth.showLogin')} className="text-black font-bold hover:underline transition">
                        Login here
                    </Link>
                </p>
            </div>

            {showSuccessModal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
                    <div className="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 text-center border border-gray-100">
                        <div className="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4 shadow-inner">
                            <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h3 className="text-lg font-bold text-gray-900 mb-2">{status}</h3>
                        <p className="text-sm text-gray-600 mb-6 leading-relaxed">
                            Silakan masuk menggunakan email dan kata sandi Anda.
                        </p>
                        <button
                            type="button"
                            onClick={() => setShowSuccessModal(false)}
                            className="w-full py-2.5 px-4 bg-black hover:bg-gray-800 text-white font-bold rounded-xl transition shadow-md focus:outline-none"
                        >
                            OK
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
