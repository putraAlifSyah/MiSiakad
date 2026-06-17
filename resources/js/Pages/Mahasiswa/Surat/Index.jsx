import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';

const JENIS_LABEL = {
    aktif_kuliah: 'Surat Aktif Kuliah',
    rekomendasi: 'Surat Rekomendasi',
    lainnya: 'Lainnya',
};

const STATUS_STYLES = {
    diajukan: 'bg-yellow-100 text-yellow-700',
    diproses: 'bg-blue-100 text-blue-700',
    selesai: 'bg-green-100 text-green-700',
    ditolak: 'bg-red-100 text-red-700',
};

export default function Index({ surat, jenisOptions }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        jenis: 'aktif_kuliah',
        keperluan: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('surat.store'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Pengajuan Surat Online
                </h2>
            }
        >
            <Head title="Surat Online" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="flex justify-end">
                        <PrimaryButton onClick={() => setOpen(true)}>
                            + Ajukan Surat
                        </PrimaryButton>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Keperluan</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">File</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {surat.map((s) => (
                                    <tr key={s.id}>
                                        <td className="px-4 py-3 text-gray-700">
                                            {JENIS_LABEL[s.jenis] ?? s.jenis}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.keperluan}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.tanggal}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[s.status] ||
                                                        'bg-gray-100')
                                                }
                                            >
                                                {s.status}
                                            </span>
                                            {s.catatan && (
                                                <div className="mt-1 text-xs text-gray-400">
                                                    {s.catatan}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {s.file_url ? (
                                                <a
                                                    href={s.file_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="text-green-600 hover:underline"
                                                >
                                                    Unduh
                                                </a>
                                            ) : (
                                                <span className="text-gray-400">
                                                    -
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {surat.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada pengajuan surat.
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
                        Ajukan Surat
                    </h2>
                    <div>
                        <InputLabel htmlFor="jenis" value="Jenis Surat" />
                        <select
                            id="jenis"
                            value={data.jenis}
                            onChange={(e) => setData('jenis', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {jenisOptions.map((j) => (
                                <option key={j} value={j}>
                                    {JENIS_LABEL[j] ?? j}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <InputLabel htmlFor="keperluan" value="Keperluan" />
                        <textarea
                            id="keperluan"
                            value={data.keperluan}
                            onChange={(e) =>
                                setData('keperluan', e.target.value)
                            }
                            rows={3}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        />
                        <InputError
                            message={errors.keperluan}
                            className="mt-1"
                        />
                    </div>
                    <div className="flex justify-end gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton disabled={processing}>
                            Ajukan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
