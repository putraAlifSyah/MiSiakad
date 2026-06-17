import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Scan({ token, valid, sudahHadir, info, alasan }) {
    const { post, processing } = useForm({});

    const submit = (e) => {
        e.preventDefault();
        post(route('presensi.scan.submit', token));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Presensi Mandiri
                </h2>
            }
        >
            <Head title="Presensi" />

            <div className="py-8">
                <div className="mx-auto max-w-lg space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="rounded-lg bg-white p-6 text-center shadow-sm">
                        {sudahHadir ? (
                            <div className="space-y-2">
                                <div className="text-4xl">✅</div>
                                <p className="font-semibold text-green-700">
                                    Anda sudah tercatat hadir.
                                </p>
                            </div>
                        ) : valid ? (
                            <form onSubmit={submit} className="space-y-4">
                                <div className="text-4xl">📋</div>
                                <div>
                                    <p className="font-semibold text-gray-800">
                                        {info.kode} — {info.mk}
                                    </p>
                                    <p className="text-sm text-gray-500">
                                        Pertemuan ke-{info.pertemuan_ke} ·{' '}
                                        {info.tanggal}
                                    </p>
                                </div>
                                <p className="text-sm text-gray-600">
                                    Konfirmasi kehadiran Anda untuk pertemuan ini.
                                </p>
                                <PrimaryButton
                                    disabled={processing}
                                    className="w-full justify-center"
                                >
                                    Konfirmasi Hadir
                                </PrimaryButton>
                            </form>
                        ) : (
                            <div className="space-y-2">
                                <div className="text-4xl">⚠️</div>
                                <p className="font-semibold text-red-700">
                                    Presensi tidak dapat diproses
                                </p>
                                <p className="text-sm text-gray-600">
                                    {alasan ?? 'QR tidak valid.'}
                                </p>
                            </div>
                        )}

                        <div className="mt-6">
                            <Link
                                href={route('krs.index')}
                                className="text-sm text-indigo-600 hover:underline"
                            >
                                ← Ke beranda
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
