import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ ruang }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({ nama: '', kapasitas: 40, gedung: '' });

    const openCreate = () => {
        setEditing(null);
        reset();
        clearErrors();
        setOpen(true);
    };

    const openEdit = (r) => {
        setEditing(r);
        setData({ nama: r.nama, kapasitas: r.kapasitas, gedung: r.gedung ?? '' });
        clearErrors();
        setOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => setOpen(false) };
        if (editing) {
            put(route('master.ruang.update', editing.id), opts);
        } else {
            post(route('master.ruang.store'), opts);
        }
    };

    const destroy = (r) => {
        if (confirm(`Hapus ruang ${r.nama}?`)) {
            router.delete(route('master.ruang.destroy', r.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Master Data — Ruang
                </h2>
            }
        >
            <Head title="Ruang" />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Ruang
                            </h3>
                            <PrimaryButton onClick={openCreate}>
                                + Ruang
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Kapasitas</th>
                                    <th className="px-4 py-3">Gedung</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {ruang.map((r) => (
                                    <tr key={r.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {r.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {r.kapasitas}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {r.gedung ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => openEdit(r)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => destroy(r)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {ruang.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada ruang.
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
                        {editing ? 'Edit Ruang' : 'Ruang Baru'}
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
                            <InputLabel htmlFor="kapasitas" value="Kapasitas" />
                            <TextInput
                                id="kapasitas"
                                type="number"
                                min="0"
                                className="mt-1 block w-full"
                                value={data.kapasitas}
                                onChange={(e) =>
                                    setData('kapasitas', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.kapasitas}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="gedung"
                                value="Gedung (opsional)"
                            />
                            <TextInput
                                id="gedung"
                                className="mt-1 block w-full"
                                value={data.gedung}
                                onChange={(e) =>
                                    setData('gedung', e.target.value)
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
