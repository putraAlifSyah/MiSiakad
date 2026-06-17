import FlashMessage from '@/Components/FlashMessage';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Index({ jadwal }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Presensi — Kelas yang Diampu
                </h2>
            }
        >
            <Head title="Presensi" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">Kelas</th>
                                    <th className="px-4 py-3">Semester</th>
                                    <th className="px-4 py-3">Pertemuan</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {jadwal.map((j) => (
                                    <tr key={j.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {j.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {j.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.kelas}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-gray-600">
                                            {j.semester} {j.tahun}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.pertemuan_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'dosen.presensi.jadwal',
                                                    j.id,
                                                )}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                Kelola Presensi
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {jadwal.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada kelas yang diampu.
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
