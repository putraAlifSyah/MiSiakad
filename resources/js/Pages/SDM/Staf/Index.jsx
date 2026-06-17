import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ staf, filters }) {
    const [search, setSearch] = useState(filters.search || '');
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({ nama: '', email: '', nip: '', unit: '', jabatan: '' });

    const openCreate = () => {
        setEditing(null);
        reset();
        clearErrors();
        setOpen(true);
    };

    const openEdit = (s) => {
        setEditing(s);
        setData({
            nama: s.nama,
            email: s.email ?? '',
            nip: s.nip,
            unit: s.unit ?? '',
            jabatan: s.jabatan ?? '',
        });
        clearErrors();
        setOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => setOpen(false) };
        if (editing) {
            put(route('sdm.staf.update', editing.id), opts);
        } else {
            post(route('sdm.staf.store'), opts);
        }
    };

    const filterSubmit = (e) => {
        e.preventDefault();
        router.get(
            route('sdm.staf.index'),
            { search },
            { preserveState: true, replace: true },
        );
    };

    const destroy = (s) => {
        if (confirm(`Hapus staf ${s.nama}?`)) {
            router.delete(route('sdm.staf.destroy', s.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Manajemen Staf
                </h2>
            }
        >
            <Head title="Staf" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <form onSubmit={filterSubmit} className="flex gap-2">
                                <TextInput
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari nama / NIP..."
                                    className="w-full sm:w-56"
                                />
                                <PrimaryButton type="submit">Cari</PrimaryButton>
                            </form>
                            <div className="flex gap-2">
                                <a href={route('sdm.staf.export.csv')}>
                                    <PrimaryButton type="button">
                                        Export CSV
                                    </PrimaryButton>
                                </a>
                                <PrimaryButton onClick={openCreate}>
                                    + Staf Baru
                                </PrimaryButton>
                            </div>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIP</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Unit</th>
                                    <th className="px-4 py-3">Jabatan</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {staf.data.map((s) => (
                                    <tr key={s.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {s.nip}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {s.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.unit ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.jabatan ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => openEdit(s)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => destroy(s)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {staf.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada data.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={staf.links} />
                    </div>
                </div>
            </div>

            <Modal show={open} onClose={() => setOpen(false)}>
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        {editing ? 'Edit Staf' : 'Staf Baru'}
                    </h2>
                    {!editing && (
                        <p className="rounded-md bg-blue-50 p-2 text-xs text-blue-700">
                            Akun dibuat otomatis. Password awal: password.
                        </p>
                    )}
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
                            <InputLabel htmlFor="email" value="Email" />
                            <TextInput
                                id="email"
                                type="email"
                                className="mt-1 block w-full"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.email}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="nip" value="NIP" />
                            <TextInput
                                id="nip"
                                className="mt-1 block w-full"
                                value={data.nip}
                                onChange={(e) => setData('nip', e.target.value)}
                                required
                            />
                            <InputError message={errors.nip} className="mt-1" />
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="unit" value="Unit (opsional)" />
                            <TextInput
                                id="unit"
                                className="mt-1 block w-full"
                                value={data.unit}
                                onChange={(e) => setData('unit', e.target.value)}
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="jabatan"
                                value="Jabatan (opsional)"
                            />
                            <TextInput
                                id="jabatan"
                                className="mt-1 block w-full"
                                value={data.jabatan}
                                onChange={(e) =>
                                    setData('jabatan', e.target.value)
                                }
                            />
                        </div>
                    </div>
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
