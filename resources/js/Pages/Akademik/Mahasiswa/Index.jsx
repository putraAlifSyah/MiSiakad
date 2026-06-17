import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const STATUS_STYLES = {
    aktif: 'bg-green-100 text-green-700',
    cuti: 'bg-yellow-100 text-yellow-700',
    nonaktif: 'bg-gray-100 text-gray-600',
    do: 'bg-red-100 text-red-700',
    lulus: 'bg-blue-100 text-blue-700',
};

export default function Index({ mahasiswa, prodi, statuses, filters }) {
    const [form, setForm] = useState({
        search: filters.search || '',
        prodi_id: filters.prodi_id || '',
        status: filters.status || '',
        angkatan: filters.angkatan || '',
    });

    const submit = (e) => {
        e.preventDefault();
        router.get(route('akademik.mahasiswa.index'), form, {
            preserveState: true,
            replace: true,
        });
    };

    const destroy = (m) => {
        if (confirm(`Hapus mahasiswa ${m.nama} (${m.nim})?`)) {
            router.delete(route('akademik.mahasiswa.destroy', m.id), {
                preserveScroll: true,
            });
        }
    };

    const exportUrl = (type) =>
        route(`akademik.mahasiswa.export.${type}`, form);

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Manajemen Mahasiswa
                </h2>
            }
        >
            <Head title="Mahasiswa" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h3 className="font-semibold text-gray-700">
                                    Daftar Mahasiswa
                                </h3>
                                <div className="flex gap-2">
                                    <a href={exportUrl('csv')}>
                                        <PrimaryButton type="button">
                                            Export CSV
                                        </PrimaryButton>
                                    </a>
                                    <a href={exportUrl('pdf')}>
                                        <PrimaryButton type="button">
                                            Export PDF
                                        </PrimaryButton>
                                    </a>
                                    <Link
                                        href={route(
                                            'akademik.mahasiswa.create',
                                        )}
                                    >
                                        <PrimaryButton>
                                            + Mahasiswa Baru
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
                                    placeholder="Cari nama / NIM..."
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
                                <select
                                    value={form.status}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            status: e.target.value,
                                        })
                                    }
                                    className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Semua Status</option>
                                    {statuses.map((s) => (
                                        <option key={s} value={s}>
                                            {s.charAt(0).toUpperCase() +
                                                s.slice(1)}
                                        </option>
                                    ))}
                                </select>
                                <TextInput
                                    type="number"
                                    value={form.angkatan}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            angkatan: e.target.value,
                                        })
                                    }
                                    placeholder="Angkatan"
                                    className="w-28"
                                />
                                <PrimaryButton type="submit">
                                    Filter
                                </PrimaryButton>
                            </form>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Angkatan</th>
                                    <th className="px-4 py-3">Prodi</th>
                                    <th className="px-4 py-3">Dosen Wali</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {mahasiswa.data.map((m) => (
                                    <tr key={m.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {m.nim}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {m.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {m.angkatan}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {m.prodi?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {m.dosen_wali?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[m.status] ||
                                                        'bg-gray-100 text-gray-600')
                                                }
                                            >
                                                {m.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'akademik.mahasiswa.edit',
                                                    m.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </Link>
                                            <button
                                                onClick={() => destroy(m)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {mahasiswa.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada data.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={mahasiswa.links} />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
