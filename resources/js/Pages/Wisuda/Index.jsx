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

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

export default function Index({ wisuda }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        periode: '',
        tanggal: '',
        kuota: 100,
        biaya: 0,
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('wisuda.store'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    const destroy = (w) => {
        if (confirm(`Hapus periode ${w.periode}?`)) {
            router.delete(route('wisuda.destroy', w.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Wisuda — Periode & Pendaftaran
                </h2>
            }
        >
            <Head title="Wisuda" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Periode Wisuda
                            </h3>
                            <PrimaryButton onClick={() => setOpen(true)}>
                                + Periode
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Periode</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                    <th className="px-4 py-3">Kuota</th>
                                    <th className="px-4 py-3">Biaya</th>
                                    <th className="px-4 py-3">Pendaftar</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {wisuda.map((w) => (
                                    <tr key={w.id}>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {w.periode}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {w.tanggal ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {w.kuota}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {rupiah(w.biaya)}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {w.pendaftaran_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'wisuda.pendaftaran',
                                                    w.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Pendaftaran
                                            </Link>
                                            <button
                                                onClick={() => destroy(w)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {wisuda.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada periode wisuda.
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
                        Periode Wisuda Baru
                    </h2>
                    <div>
                        <InputLabel htmlFor="periode" value="Nama Periode" />
                        <TextInput
                            id="periode"
                            value={data.periode}
                            onChange={(e) => setData('periode', e.target.value)}
                            className="mt-1 block w-full"
                            placeholder="mis. Wisuda Periode I 2026"
                            required
                        />
                        <InputError message={errors.periode} className="mt-1" />
                    </div>
                    <div className="grid grid-cols-3 gap-4">
                        <div>
                            <InputLabel htmlFor="tanggal" value="Tanggal" />
                            <TextInput
                                id="tanggal"
                                type="date"
                                value={data.tanggal}
                                onChange={(e) =>
                                    setData('tanggal', e.target.value)
                                }
                                className="mt-1 block w-full"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="kuota" value="Kuota" />
                            <TextInput
                                id="kuota"
                                type="number"
                                value={data.kuota}
                                onChange={(e) =>
                                    setData('kuota', e.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="biaya" value="Biaya (Rp)" />
                            <TextInput
                                id="biaya"
                                type="number"
                                value={data.biaya}
                                onChange={(e) =>
                                    setData('biaya', e.target.value)
                                }
                                className="mt-1 block w-full"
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
                            Simpan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
