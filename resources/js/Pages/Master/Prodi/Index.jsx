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

const JENJANG = ['D3', 'S1', 'S2', 'S3'];

export default function Index({ prodi, fakultas }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({
            nama: '',
            kode: '',
            fakultas_id: fakultas[0]?.id ?? '',
            jenjang: 'S1',
            akreditasi: '',
        });

    const openCreate = () => {
        setEditing(null);
        reset();
        setData('fakultas_id', fakultas[0]?.id ?? '');
        clearErrors();
        setOpen(true);
    };

    const openEdit = (p) => {
        setEditing(p);
        setData({
            nama: p.nama,
            kode: p.kode,
            fakultas_id: p.fakultas_id,
            jenjang: p.jenjang,
            akreditasi: p.akreditasi ?? '',
        });
        clearErrors();
        setOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => setOpen(false) };
        if (editing) {
            put(route('master.prodi.update', editing.id), opts);
        } else {
            post(route('master.prodi.store'), opts);
        }
    };

    const destroy = (p) => {
        if (confirm(`Hapus prodi ${p.nama}?`)) {
            router.delete(route('master.prodi.destroy', p.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Master Data — Program Studi
                </h2>
            }
        >
            <Head title="Program Studi" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Program Studi
                            </h3>
                            <PrimaryButton
                                onClick={openCreate}
                                disabled={fakultas.length === 0}
                            >
                                + Prodi
                            </PrimaryButton>
                        </div>

                        {fakultas.length === 0 && (
                            <p className="px-4 py-3 text-sm text-amber-700">
                                Tambahkan fakultas terlebih dahulu sebelum
                                membuat prodi.
                            </p>
                        )}

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Fakultas</th>
                                    <th className="px-4 py-3">Jenjang</th>
                                    <th className="px-4 py-3">Akreditasi</th>
                                    <th className="px-4 py-3">Mahasiswa</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {prodi.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {p.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {p.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.fakultas?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.jenjang}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.akreditasi ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.mahasiswa_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => openEdit(p)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => destroy(p)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {prodi.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada prodi.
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
                        {editing ? 'Edit Prodi' : 'Prodi Baru'}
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
                            <InputLabel htmlFor="kode" value="Kode" />
                            <TextInput
                                id="kode"
                                className="mt-1 block w-full"
                                value={data.kode}
                                onChange={(e) => setData('kode', e.target.value)}
                                required
                            />
                            <InputError message={errors.kode} className="mt-1" />
                        </div>
                        <div>
                            <InputLabel htmlFor="jenjang" value="Jenjang" />
                            <select
                                id="jenjang"
                                value={data.jenjang}
                                onChange={(e) =>
                                    setData('jenjang', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {JENJANG.map((j) => (
                                    <option key={j} value={j}>
                                        {j}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel
                                htmlFor="fakultas_id"
                                value="Fakultas"
                            />
                            <select
                                id="fakultas_id"
                                value={data.fakultas_id}
                                onChange={(e) =>
                                    setData('fakultas_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {fakultas.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.nama}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.fakultas_id}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="akreditasi"
                                value="Akreditasi (opsional)"
                            />
                            <TextInput
                                id="akreditasi"
                                className="mt-1 block w-full"
                                value={data.akreditasi}
                                onChange={(e) =>
                                    setData('akreditasi', e.target.value)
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
