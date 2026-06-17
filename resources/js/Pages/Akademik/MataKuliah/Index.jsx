import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ mataKuliah, prodi, filters }) {
    const [form, setForm] = useState({
        search: filters.search || '',
        prodi_id: filters.prodi_id || '',
    });

    const submit = (e) => {
        e.preventDefault();
        router.get(route('akademik.mata-kuliah.index'), form, {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (mk) => {
        if (confirm(`Hapus mata kuliah ${mk.nama} (${mk.kode})?`)) {
            router.delete(route('akademik.mata-kuliah.destroy', mk.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Mata Kuliah
                </h2>
            }
        >
            <Head title="Mata Kuliah" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <form onSubmit={submit} className="flex flex-wrap gap-2">
                                <TextInput
                                    value={form.search}
                                    onChange={(e) =>
                                        setForm({ ...form, search: e.target.value })
                                    }
                                    placeholder="Cari nama / kode..."
                                    className="w-full sm:w-56"
                                />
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
                                <PrimaryButton type="submit">Filter</PrimaryButton>
                            </form>
                            <Link href={route('akademik.mata-kuliah.create')}>
                                <PrimaryButton>+ Mata Kuliah</PrimaryButton>
                            </Link>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">SKS</th>
                                    <th className="px-4 py-3">Smt</th>
                                    <th className="px-4 py-3">Prodi</th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Prasyarat</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {mataKuliah.data.map((mk) => (
                                    <tr key={mk.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {mk.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {mk.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.sks}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.semester ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.prodi?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (mk.jenis === 'wajib'
                                                        ? 'bg-indigo-100 text-indigo-700'
                                                        : 'bg-amber-100 text-amber-700')
                                                }
                                            >
                                                {mk.jenis}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {mk.prasyarat_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'akademik.mata-kuliah.edit',
                                                    mk.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                onClick={() => destroy(mk)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {mataKuliah.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada data.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={mataKuliah.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
