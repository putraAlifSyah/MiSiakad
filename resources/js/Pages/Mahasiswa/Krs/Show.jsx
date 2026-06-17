import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function Show({ krs, available, totalSks, maxSks, editable }) {
    const { errors } = usePage().props;

    const addMk = (jadwalId) => {
        router.post(
            route('krs.detail.add', krs.id),
            { jadwal_id: jadwalId },
            { preserveScroll: true },
        );
    };

    const removeMk = (detailId) => {
        router.delete(route('krs.detail.remove', [krs.id, detailId]), {
            preserveScroll: true,
        });
    };

    const submit = () => {
        if (confirm('Ajukan KRS ke dosen wali? Tidak bisa diubah setelah diajukan.')) {
            router.post(route('krs.submit', krs.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    KRS {krs.semester} {krs.tahun}
                </h2>
            }
        >
            <Head title="Detail KRS" />

            <div className="py-8">
                <div className="mx-auto max-w-6xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <Link
                            href={route('krs.index')}
                            className="text-sm text-indigo-600 hover:underline"
                        >
                            ← Kembali ke daftar KRS
                        </Link>
                        <div className="text-sm text-gray-600">
                            Status:{' '}
                            <span className="font-semibold capitalize">
                                {krs.status}
                            </span>{' '}
                            · Dosen wali: {krs.dosen_wali ?? '-'}
                        </div>
                    </div>

                    {krs.status === 'ditolak' && krs.catatan && (
                        <div className="rounded-md bg-red-50 p-4 text-sm text-red-700">
                            <strong>Catatan dosen wali:</strong> {krs.catatan}
                        </div>
                    )}

                    {errors.jadwal_id && (
                        <div className="rounded-md bg-red-50 p-4 text-sm text-red-700">
                            {errors.jadwal_id}
                        </div>
                    )}

                    {/* MK yang sudah diambil */}
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Mata Kuliah Diambil
                            </h3>
                            <div className="text-sm">
                                Total:{' '}
                                <span
                                    className={
                                        'font-bold ' +
                                        (totalSks > maxSks
                                            ? 'text-red-600'
                                            : 'text-gray-800')
                                    }
                                >
                                    {totalSks}
                                </span>{' '}
                                / {maxSks} SKS
                            </div>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">SKS</th>
                                    <th className="px-4 py-3">Kelas</th>
                                    <th className="px-4 py-3">Dosen</th>
                                    {editable && (
                                        <th className="px-4 py-3 text-right">
                                            Aksi
                                        </th>
                                    )}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {krs.detail.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {d.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {d.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.sks}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.kelas}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.dosen ?? '-'}
                                        </td>
                                        {editable && (
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    onClick={() =>
                                                        removeMk(d.id)
                                                    }
                                                    className="text-red-600 hover:underline"
                                                >
                                                    Hapus
                                                </button>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                                {krs.detail.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={editable ? 6 : 5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada mata kuliah.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        {editable && (
                            <div className="flex justify-end border-t border-gray-100 p-4">
                                <PrimaryButton onClick={submit}>
                                    Ajukan KRS
                                </PrimaryButton>
                            </div>
                        )}
                    </div>

                    {/* Jadwal tersedia */}
                    {editable && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="border-b border-gray-100 p-4">
                                <h3 className="font-semibold text-gray-700">
                                    Jadwal Tersedia
                                </h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                    <tr>
                                        <th className="px-4 py-3">Kode</th>
                                        <th className="px-4 py-3">Mata Kuliah</th>
                                        <th className="px-4 py-3">SKS</th>
                                        <th className="px-4 py-3">Kelas</th>
                                        <th className="px-4 py-3">Dosen</th>
                                        <th className="px-4 py-3">Kuota</th>
                                        <th className="px-4 py-3 text-right">
                                            Aksi
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {available.map((j) => (
                                        <tr key={j.id}>
                                            <td className="px-4 py-3 font-mono text-gray-700">
                                                {j.kode}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-gray-900">
                                                {j.nama}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {j.sks}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {j.kelas}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {j.dosen ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {j.terisi}/{j.kuota}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    onClick={() => addMk(j.id)}
                                                    disabled={j.penuh}
                                                    className={
                                                        j.penuh
                                                            ? 'cursor-not-allowed text-gray-400'
                                                            : 'text-indigo-600 hover:underline'
                                                    }
                                                >
                                                    {j.penuh
                                                        ? 'Penuh'
                                                        : 'Ambil'}
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                    {available.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={7}
                                                className="px-4 py-6 text-center text-gray-500"
                                            >
                                                Tidak ada jadwal tersedia untuk
                                                semester ini.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
