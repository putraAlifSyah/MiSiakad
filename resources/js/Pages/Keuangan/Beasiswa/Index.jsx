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

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

export default function Index({ beasiswa, mahasiswa }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        mahasiswa_id: mahasiswa[0]?.id ?? '',
        nama: '',
        jumlah: '',
        semester: '',
        tahun: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('keuangan.beasiswa.store'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    const destroy = (b) => {
        if (confirm(`Hapus beasiswa ${b.nama}?`)) {
            router.delete(route('keuangan.beasiswa.destroy', b.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Keuangan — Beasiswa
                </h2>
            }
        >
            <Head title="Beasiswa" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Beasiswa
                            </h3>
                            <PrimaryButton onClick={() => setOpen(true)}>
                                + Beasiswa
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Mahasiswa</th>
                                    <th className="px-4 py-3">Beasiswa</th>
                                    <th className="px-4 py-3">Jumlah</th>
                                    <th className="px-4 py-3">Periode</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {beasiswa.data.map((b) => (
                                    <tr key={b.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {b.mahasiswa?.nim}
                                        </td>
                                        <td className="px-4 py-3 text-gray-900">
                                            {b.mahasiswa?.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {b.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {rupiah(b.jumlah)}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-gray-600">
                                            {b.semester
                                                ? `${b.semester} ${b.tahun ?? ''}`
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => destroy(b)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {beasiswa.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada beasiswa.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={beasiswa.links} />
                    </div>
                </div>
            </div>

            <Modal show={open} onClose={() => setOpen(false)}>
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Beasiswa Baru
                    </h2>
                    <div>
                        <InputLabel htmlFor="mahasiswa_id" value="Mahasiswa" />
                        <select
                            id="mahasiswa_id"
                            value={data.mahasiswa_id}
                            onChange={(e) =>
                                setData('mahasiswa_id', e.target.value)
                            }
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {mahasiswa.map((m) => (
                                <option key={m.id} value={m.id}>
                                    {m.nim} — {m.nama}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.mahasiswa_id}
                            className="mt-1"
                        />
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel
                                htmlFor="nama"
                                value="Nama Beasiswa"
                            />
                            <TextInput
                                id="nama"
                                value={data.nama}
                                onChange={(e) => setData('nama', e.target.value)}
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError
                                message={errors.nama}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="jumlah" value="Jumlah (Rp)" />
                            <TextInput
                                id="jumlah"
                                type="number"
                                value={data.jumlah}
                                onChange={(e) =>
                                    setData('jumlah', e.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError
                                message={errors.jumlah}
                                className="mt-1"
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
