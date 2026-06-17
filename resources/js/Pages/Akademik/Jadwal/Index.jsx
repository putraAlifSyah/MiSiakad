import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ jadwal, hari, dosen, ruang, filters }) {
    const [form, setForm] = useState({
        semester: filters.semester || '',
        tahun: filters.tahun || '',
        dosen_id: filters.dosen_id || '',
        ruang_id: filters.ruang_id || '',
    });

    const submit = (e) => {
        e.preventDefault();
        router.get(route('akademik.jadwal.index'), form, {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (j) => {
        if (confirm('Hapus jadwal ini?')) {
            router.delete(route('akademik.jadwal.destroy', j.id), {
                preserveScroll: true,
            });
        }
    };

    const hhmm = (t) => (t ? t.substring(0, 5) : '');

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Jadwal Kuliah
                </h2>
            }
        >
            <Head title="Jadwal Kuliah" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="font-semibold text-gray-700">
                                    Daftar Jadwal
                                </h3>
                                <div className="flex gap-2">
                                    <a
                                        href={route(
                                            'akademik.jadwal.export.pdf',
                                            form,
                                        )}
                                    >
                                        <PrimaryButton type="button">
                                            Export PDF
                                        </PrimaryButton>
                                    </a>
                                    <Link href={route('akademik.jadwal.create')}>
                                        <PrimaryButton>
                                            + Jadwal Baru
                                        </PrimaryButton>
                                    </Link>
                                </div>
                            </div>

                            <form onSubmit={submit} className="flex flex-wrap gap-2">
                                <select
                                    value={form.semester}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            semester: e.target.value,
                                        })
                                    }
                                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Semua Semester</option>
                                    <option value="ganjil">Ganjil</option>
                                    <option value="genap">Genap</option>
                                </select>
                                <input
                                    type="number"
                                    value={form.tahun}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            tahun: e.target.value,
                                        })
                                    }
                                    placeholder="Tahun"
                                    className="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <select
                                    value={form.dosen_id}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            dosen_id: e.target.value,
                                        })
                                    }
                                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Semua Dosen</option>
                                    {dosen.map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {d.nama}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={form.ruang_id}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            ruang_id: e.target.value,
                                        })
                                    }
                                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Semua Ruang</option>
                                    {ruang.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.nama}
                                        </option>
                                    ))}
                                </select>
                                <PrimaryButton type="submit">Filter</PrimaryButton>
                            </form>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Hari</th>
                                    <th className="px-4 py-3">Jam</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">Kelas</th>
                                    <th className="px-4 py-3">Dosen</th>
                                    <th className="px-4 py-3">Ruang</th>
                                    <th className="px-4 py-3">Smt/Thn</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {jadwal.data.map((j) => (
                                    <tr key={j.id}>
                                        <td className="px-4 py-3 text-gray-600">
                                            {hari[j.hari]}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-gray-600">
                                            {hhmm(j.jam_mulai)}-
                                            {hhmm(j.jam_selesai)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-gray-900">
                                                {j.mata_kuliah?.nama}
                                            </div>
                                            <div className="font-mono text-xs text-gray-500">
                                                {j.mata_kuliah?.kode} ·{' '}
                                                {j.mata_kuliah?.sks} SKS
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.kelas}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.dosen?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.ruang?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {j.semester} {j.tahun}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'akademik.jadwal.edit',
                                                    j.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                onClick={() => destroy(j)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {jadwal.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada jadwal.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={jadwal.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
