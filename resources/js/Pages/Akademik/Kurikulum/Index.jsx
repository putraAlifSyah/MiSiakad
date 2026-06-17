import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ kurikulum, prodi }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({
            nama: '',
            prodi_id: prodi[0]?.id ?? '',
            tahun_berlaku: new Date().getFullYear(),
            aktif: true,
        });

    const openCreate = () => {
        setEditing(null);
        reset();
        setData('prodi_id', prodi[0]?.id ?? '');
        clearErrors();
        setOpen(true);
    };

    const openEdit = (k) => {
        setEditing(k);
        setData({
            nama: k.nama,
            prodi_id: k.prodi_id,
            tahun_berlaku: k.tahun_berlaku,
            aktif: !!k.aktif,
        });
        clearErrors();
        setOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => setOpen(false) };
        if (editing) {
            put(route('akademik.kurikulum.update', editing.id), opts);
        } else {
            post(route('akademik.kurikulum.store'), opts);
        }
    };

    const destroy = (k) => {
        if (confirm(`Hapus kurikulum ${k.nama}?`)) {
            router.delete(route('akademik.kurikulum.destroy', k.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Kurikulum
                </h2>
            }
        >
            <Head title="Kurikulum" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Kurikulum
                            </h3>
                            <PrimaryButton
                                onClick={openCreate}
                                disabled={prodi.length === 0}
                            >
                                + Kurikulum
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Prodi</th>
                                    <th className="px-4 py-3">Tahun</th>
                                    <th className="px-4 py-3">Jml MK</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {kurikulum.map((k) => (
                                    <tr key={k.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {k.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.prodi?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.tahun_berlaku}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.mata_kuliah_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (k.aktif
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-gray-100 text-gray-600')
                                                }
                                            >
                                                {k.aktif
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'akademik.kurikulum.show',
                                                    k.id,
                                                )}
                                                className="mr-3 text-green-600 hover:underline"
                                            >
                                                Kelola MK
                                            </Link>
                                            <button
                                                onClick={() => openEdit(k)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => destroy(k)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {kurikulum.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada kurikulum.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <Modal show={open} onClose={() => setOpen(false)}>
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        {editing ? 'Edit Kurikulum' : 'Kurikulum Baru'}
                    </h2>
                    <div>
                        <InputLabel htmlFor="nama" value="Nama" />
                        <TextInput
                            id="nama"
                            className="mt-1 block w-full"
                            value={data.nama}
                            onChange={(e) => setData('nama', e.target.value)}
                            required
                        />
                        <InputError message={errors.nama} className="mt-1" />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="prodi_id" value="Prodi" />
                            <select
                                id="prodi_id"
                                value={data.prodi_id}
                                onChange={(e) =>
                                    setData('prodi_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {prodi.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nama}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.prodi_id}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="tahun_berlaku"
                                value="Tahun Berlaku"
                            />
                            <TextInput
                                id="tahun_berlaku"
                                type="number"
                                className="mt-1 block w-full"
                                value={data.tahun_berlaku}
                                onChange={(e) =>
                                    setData('tahun_berlaku', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.tahun_berlaku}
                                className="mt-1"
                            />
                        </div>
                    </div>
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={data.aktif}
                            onChange={(e) => setData('aktif', e.target.checked)}
                            className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <span className="text-sm text-gray-700">
                            Kurikulum aktif
                        </span>
                    </label>
                    <div className="flex justify-end gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton disabled={processing}>
                            Simpan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
