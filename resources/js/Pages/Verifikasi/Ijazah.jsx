import { Head, Link } from '@inertiajs/react';

export default function Ijazah({ valid, data }) {
    return (
        <>
            <Head title="Verifikasi Ijazah" />
            <div className="flex min-h-screen items-center justify-center bg-gray-100 p-4">
                <div className="w-full max-w-md rounded-lg bg-white p-8 text-center shadow">
                    <h1 className="text-lg font-semibold text-gray-800">
                        Verifikasi Ijazah
                    </h1>
                    <p className="mb-6 text-xs text-gray-500">
                        Sistem Informasi Akademik (SIA)
                    </p>

                    {valid ? (
                        <>
                            <div className="text-5xl">✅</div>
                            <p className="mt-2 font-semibold text-green-700">
                                Ijazah Terverifikasi Asli
                            </p>
                            <div className="mt-4 space-y-1 rounded-md bg-gray-50 p-4 text-left text-sm">
                                <div>
                                    <span className="text-gray-500">
                                        No. Ijazah:
                                    </span>{' '}
                                    {data.no_ijazah}
                                </div>
                                <div>
                                    <span className="text-gray-500">Nama:</span>{' '}
                                    {data.nama}
                                </div>
                                <div>
                                    <span className="text-gray-500">NIM:</span>{' '}
                                    {data.nim}
                                </div>
                                <div>
                                    <span className="text-gray-500">
                                        Prodi:
                                    </span>{' '}
                                    {data.prodi}
                                </div>
                                <div>
                                    <span className="text-gray-500">IPK:</span>{' '}
                                    {Number(data.ipk).toFixed(2)} ·{' '}
                                    {data.predikat}
                                </div>
                                <div>
                                    <span className="text-gray-500">
                                        Lulus:
                                    </span>{' '}
                                    {data.tanggal_lulus}
                                </div>
                            </div>
                        </>
                    ) : (
                        <>
                            <div className="text-5xl">❌</div>
                            <p className="mt-2 font-semibold text-red-700">
                                Ijazah Tidak Ditemukan
                            </p>
                            <p className="mt-1 text-sm text-gray-600">
                                Nomor ijazah tidak valid atau tidak terdaftar.
                            </p>
                        </>
                    )}

                    <div className="mt-6">
                        <Link
                            href="/"
                            className="text-sm text-indigo-600 hover:underline"
                        >
                            ← Beranda
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}
