import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ dosen, prodi, filters }) {
    const [form, setForm] = useState({
        search: filters.search || '',
        prodi_id: filters.prodi_id || '',
    });

    const submit = (e) => {
        e.preventDefault();
        router.get(route('sdm.dosen.index'), form, {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (d) => {
        if (confirm(`Hapus dosen ${d.nama} (${d.nidn})?`)) {
            router.delete(route('sdm.dosen.destroy', d.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Manajemen Dosen
                </h2>
            }
        >
            <Head title="Dosen" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="font-semibold text-gray-700">
                                    Daftar Dosen
                                </h3>
                                <div className="flex gap-2">
                                    <a
                                        href={route(
                                            'sdm.dosen.export.csv',
                                            form,
                                        )}
                                    >
                                        <PrimaryButton type="button">
                                            Export CSV
                                        </PrimaryButton>
                                    </a>
                                    <a
                                        href={route(
                                            'sdm.dosen.export.pdf',
                                            form,
                                        )}
                                    >
                                        <PrimaryButton type="button">
                                            Export PDF
                                        </PrimaryButton>
                                    </a>
                                    <Link href={route('sdm.dosen.create')}>
                                        <PrimaryButton>
                                            + Dosen Baru
                                        </PrimaryButton>
                                    </Link>
                                </div>
                            </div>

                            <form
                                onSubmit={submit}
                                className="flex flex-wrap gap-2"
                            >
                                <TextInput
                                    value={form.search}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            search: e.target.value,
                                        })
                                    }
                                    placeholder="Cari nama / NIDN..."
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
                                <PrimaryButton type="submit">
                                    Filter
                                </PrimaryButton>
                            </form>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIDN</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Prodi</th>
                                    <th className="px-4 py-3">Jabatan</th>
                                    <th className="px-4 py-3">Golongan</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {dosen.data.map((d) => (
                                    <tr key={d.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {d.nidn}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {d.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.prodi?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.jabatan ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.golongan ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'sdm.dosen.edit',
                                                    d.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                onClick={() => destroy(d)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {dosen.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada data.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={dosen.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
