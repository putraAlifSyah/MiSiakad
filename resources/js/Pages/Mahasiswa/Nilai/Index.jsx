import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Index({ mahasiswa, semesters, ipk, totalSks }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Nilai — KHS & Transkrip
                </h2>
            }
        >
            <Head title="Nilai" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div className="rounded-lg bg-white p-5 shadow-sm">
                            <div className="text-xs uppercase text-gray-500">
                                IPK
                            </div>
                            <div className="mt-1 text-3xl font-bold text-indigo-600">
                                {Number(ipk).toFixed(2)}
                            </div>
                        </div>
                        <div className="rounded-lg bg-white p-5 shadow-sm">
                            <div className="text-xs uppercase text-gray-500">
                                Total SKS Lulus
                            </div>
                            <div className="mt-1 text-3xl font-bold text-gray-800">
                                {totalSks}
                            </div>
                        </div>
                        <div className="flex items-center rounded-lg bg-white p-5 shadow-sm">
                            <a
                                href={route('nilai.transkrip')}
                                className="w-full"
                            >
                                <PrimaryButton
                                    type="button"
                                    className="w-full justify-center"
                                >
                                    Cetak Transkrip
                                </PrimaryButton>
                            </a>
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Riwayat per Semester
                            </h3>
                            <p className="text-xs text-gray-500">
                                {mahasiswa.nim} — {mahasiswa.nama}
                            </p>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Semester</th>
                                    <th className="px-4 py-3">Tahun</th>
                                    <th className="px-4 py-3">IPS</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {semesters.map((s, i) => (
                                    <tr key={i}>
                                        <td className="px-4 py-3 capitalize text-gray-700">
                                            {s.semester}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.tahun}
                                        </td>
                                        <td className="px-4 py-3 font-semibold text-gray-800">
                                            {Number(s.ips).toFixed(2)}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <a
                                                href={route('nilai.khs', [
                                                    s.semester,
                                                    s.tahun,
                                                ])}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                Cetak KHS
                                            </a>
                                        </td>
                                    </tr>
                                ))}
                                {semesters.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada nilai.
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
