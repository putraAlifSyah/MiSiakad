import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

function Bar({ label, value, max, color }) {
    const pct = max > 0 ? Math.round((value / max) * 100) : 0;
    return (
        <div className="flex items-center gap-3">
            <div className="w-10 text-right text-sm font-medium text-gray-700">
                {label}
            </div>
            <div className="h-5 flex-1 overflow-hidden rounded bg-gray-100">
                <div
                    className={'h-full ' + color}
                    style={{ width: pct + '%' }}
                />
            </div>
            <div className="w-10 text-sm text-gray-600">{value}</div>
        </div>
    );
}

export default function Index({
    distribusiNilai,
    distribusiStatus,
    perProdi,
    prodi,
    filters,
    totalNilai,
}) {
    const [form, setForm] = useState({
        prodi_id: filters.prodi_id || '',
        angkatan: filters.angkatan || '',
    });

    const apply = (e) => {
        e.preventDefault();
        router.get(route('laporan.index'), form, {
            preserveState: true,
            replace: true,
        });
    };

    const maxNilai = Math.max(1, ...distribusiNilai.map((d) => d.jumlah));
    const maxStatus = Math.max(1, ...distribusiStatus.map((d) => d.jumlah));

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Laporan & Statistik Akademik
                </h2>
            }
        >
            <Head title="Laporan" />

            <div className="py-8">
                <div className="mx-auto max-w-6xl space-y-4 sm:px-6 lg:px-8">
                    <div className="flex flex-wrap items-end justify-between gap-3 rounded-lg bg-white p-4 shadow-sm">
                        <form onSubmit={apply} className="flex flex-wrap gap-2">
                            <select
                                value={form.prodi_id}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        prodi_id: e.target.value,
                                    })
                                }
                                className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Prodi</option>
                                {prodi.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nama}
                                    </option>
                                ))}
                            </select>
                            <input
                                type="number"
                                value={form.angkatan}
                                onChange={(e) =>
                                    setForm({
                                        ...form,
                                        angkatan: e.target.value,
                                    })
                                }
                                placeholder="Angkatan"
                                className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <PrimaryButton type="submit">Terapkan</PrimaryButton>
                        </form>
                        <a href={route('laporan.pddikti', form)}>
                            <PrimaryButton type="button">
                                Export PDDIKTI (CSV)
                            </PrimaryButton>
                        </a>
                    </div>

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div className="rounded-lg bg-white p-5 shadow-sm">
                            <h3 className="mb-4 font-semibold text-gray-700">
                                Distribusi Nilai ({totalNilai} nilai)
                            </h3>
                            <div className="space-y-2">
                                {distribusiNilai.map((d) => (
                                    <Bar
                                        key={d.huruf}
                                        label={d.huruf}
                                        value={d.jumlah}
                                        max={maxNilai}
                                        color="bg-indigo-500"
                                    />
                                ))}
                            </div>
                        </div>

                        <div className="rounded-lg bg-white p-5 shadow-sm">
                            <h3 className="mb-4 font-semibold text-gray-700">
                                Status Mahasiswa
                            </h3>
                            <div className="space-y-2">
                                {distribusiStatus.map((d) => (
                                    <Bar
                                        key={d.status}
                                        label={d.status.substring(0, 4)}
                                        value={d.jumlah}
                                        max={maxStatus}
                                        color="bg-emerald-500"
                                    />
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Rekap per Program Studi
                            </h3>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Prodi</th>
                                    <th className="px-4 py-3">Total</th>
                                    <th className="px-4 py-3">Lulus</th>
                                    <th className="px-4 py-3">DO</th>
                                    <th className="px-4 py-3">Rata IPK</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {perProdi.map((p, i) => (
                                    <tr key={i}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {p.prodi}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.total}
                                        </td>
                                        <td className="px-4 py-3 text-green-600">
                                            {p.lulus}
                                        </td>
                                        <td className="px-4 py-3 text-red-600">
                                            {p.do}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {Number(p.rata_ipk).toFixed(2)}
                                        </td>
                                    </tr>
                                ))}
                                {perProdi.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada data.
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
