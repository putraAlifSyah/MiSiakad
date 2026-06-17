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

const STATUS_STYLES = {
    draft: 'bg-gray-100 text-gray-600',
    diajukan: 'bg-yellow-100 text-yellow-700',
    disetujui: 'bg-green-100 text-green-700',
    ditolak: 'bg-red-100 text-red-700',
};

export default function Index({ mahasiswa, krsList }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        semester: 'ganjil',
        tahun: new Date().getFullYear(),
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('krs.store'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    const destroy = (k) => {
        if (confirm(`Hapus KRS ${k.semester} ${k.tahun}?`)) {
            router.delete(route('krs.destroy', k.id), { preserveScroll: true });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Kartu Rencana Studi (KRS)
                </h2>
            }
        >
            <Head title="KRS" />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <div>
                                <h3 className="font-semibold text-gray-700">
                                    {mahasiswa.nama}
                                </h3>
                                <p className="font-mono text-xs text-gray-500">
                                    {mahasiswa.nim}
                                </p>
                            </div>
                            <PrimaryButton onClick={() => setOpen(true)}>
                                + Buat KRS
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Semester</th>
                                    <th className="px-4 py-3">Tahun</th>
                                    <th className="px-4 py-3">Jml MK</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {krsList.map((k) => (
                                    <tr key={k.id}>
                                        <td className="px-4 py-3 capitalize text-gray-700">
                                            {k.semester}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.tahun}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.detail_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[k.status] ||
                                                        'bg-gray-100')
                                                }
                                            >
                                                {k.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route('krs.show', k.id)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                {k.status === 'draft' ||
                                                k.status === 'ditolak'
                                                    ? 'Isi/Edit'
                                                    : 'Lihat'}
                                            </Link>
                                            {k.status === 'disetujui' && (
                                                <a
                                                    href={route(
                                                        'krs.print',
                                                        k.id,
                                                    )}
                                                    className="mr-3 text-green-600 hover:underline"
                                                >
                                                    Cetak
                                                </a>
                                            )}
                                            {k.status !== 'disetujui' && (
                                                <button
                                                    onClick={() => destroy(k)}
                                                    className="text-red-600 hover:underline"
                                                >
                                                    Hapus
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {krsList.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada KRS. Klik "Buat KRS".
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
                        Buat KRS Baru
                    </h2>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="semester" value="Semester" />
                            <select
                                id="semester"
                                value={data.semester}
                                onChange={(e) =>
                                    setData('semester', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="ganjil">Ganjil</option>
                                <option value="genap">Genap</option>
                            </select>
                            <InputError
                                message={errors.semester}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="tahun" value="Tahun" />
                            <TextInput
                                id="tahun"
                                type="number"
                                className="mt-1 block w-full"
                                value={data.tahun}
                                onChange={(e) =>
                                    setData('tahun', e.target.value)
                                }
                                required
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
                            Buat
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
