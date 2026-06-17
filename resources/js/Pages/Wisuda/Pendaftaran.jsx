import FlashMessage from '@/Components/FlashMessage';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

const STATUS_STYLES = {
    diajukan: 'bg-yellow-100 text-yellow-700',
    diverifikasi: 'bg-green-100 text-green-700',
    ditolak: 'bg-red-100 text-red-700',
};

export default function Pendaftaran({ wisuda, pendaftaran }) {
    const verifikasi = (p) => {
        if (confirm(`Verifikasi ${p.nama}? Kelulusan & ijazah akan dibuat.`)) {
            router.put(
                route('wisuda.verifikasi', p.id),
                {},
                { preserveScroll: true },
            );
        }
    };

    const tolak = (p) => {
        if (confirm(`Tolak pendaftaran ${p.nama}?`)) {
            router.put(route('wisuda.tolak', p.id), {}, { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Pendaftaran — {wisuda.periode}
                </h2>
            }
        >
            <Head title="Pendaftaran Wisuda" />

            <div className="py-8">
                <div className="mx-auto max-w-6xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />
                    <Link
                        href={route('wisuda.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        ← Kembali
                    </Link>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Syarat</th>
                                    <th className="px-4 py-3">Dokumen</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {pendaftaran.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {p.nim}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {p.nama}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <div
                                                className={
                                                    p.syarat.sks_ok
                                                        ? 'text-green-600'
                                                        : 'text-red-600'
                                                }
                                            >
                                                SKS {p.syarat.sks}/
                                                {p.syarat.min_sks}
                                            </div>
                                            <div
                                                className={
                                                    p.syarat.ipk_ok
                                                        ? 'text-green-600'
                                                        : 'text-red-600'
                                                }
                                            >
                                                IPK {Number(p.syarat.ipk).toFixed(2)}
                                            </div>
                                            <div
                                                className={
                                                    p.syarat.bebas_keuangan
                                                        ? 'text-green-600'
                                                        : 'text-red-600'
                                                }
                                            >
                                                {p.syarat.bebas_keuangan
                                                    ? 'Bebas keuangan'
                                                    : 'Ada tunggakan'}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {(p.dokumen || []).map((d, i) => (
                                                <a
                                                    key={i}
                                                    href={`/storage/${d.path}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="block text-indigo-600 hover:underline"
                                                >
                                                    {d.nama}
                                                </a>
                                            ))}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[p.status] ||
                                                        'bg-gray-100')
                                                }
                                            >
                                                {p.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {p.status === 'diajukan' && (
                                                <>
                                                    <button
                                                        onClick={() =>
                                                            verifikasi(p)
                                                        }
                                                        disabled={
                                                            !p.syarat.eligible
                                                        }
                                                        className={
                                                            'mr-3 ' +
                                                            (p.syarat.eligible
                                                                ? 'text-green-600 hover:underline'
                                                                : 'cursor-not-allowed text-gray-400')
                                                        }
                                                    >
                                                        Verifikasi
                                                    </button>
                                                    <button
                                                        onClick={() => tolak(p)}
                                                        className="text-red-600 hover:underline"
                                                    >
                                                        Tolak
                                                    </button>
                                                </>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {pendaftaran.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada pendaftar.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
