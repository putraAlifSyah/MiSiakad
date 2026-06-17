import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

const STATUS_STYLES = {
    draft: 'bg-gray-100 text-gray-600',
    diajukan: 'bg-yellow-100 text-yellow-700',
    disetujui: 'bg-green-100 text-green-700',
    ditolak: 'bg-red-100 text-red-700',
};

export default function Index({ krsList, filters }) {
    const filterStatus = (status) => {
        router.get(
            route('dosen.krs.index'),
            { status },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Persetujuan KRS Mahasiswa Bimbingan
                </h2>
            }
        >
            <Head title="Persetujuan KRS" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center gap-2 border-b border-gray-100 p-4">
                            <span className="text-sm text-gray-600">
                                Filter:
                            </span>
                            <select
                                value={filters.status || ''}
                                onChange={(e) => filterStatus(e.target.value)}
                                className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Status</option>
                                <option value="diajukan">Diajukan</option>
                                <option value="disetujui">Disetujui</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Semester</th>
                                    <th className="px-4 py-3">MK</th>
                                    <th className="px-4 py-3">SKS</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {krsList.data.map((k) => (
                                    <tr key={k.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {k.mahasiswa?.nim}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {k.mahasiswa?.nama}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-gray-600">
                                            {k.semester} {k.tahun}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.total_mk}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.total_sks}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[k.status] ||
                                                        'bg-gray-100')
                                                }
                                            >
                                                {k.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'dosen.krs.show',
                                                    k.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                {k.status === 'diajukan'
                                                    ? 'Periksa'
                                                    : 'Lihat'}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {krsList.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada KRS.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={krsList.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
