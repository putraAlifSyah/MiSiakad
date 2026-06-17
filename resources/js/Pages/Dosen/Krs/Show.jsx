import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Show({ krs }) {
    const [rejectOpen, setRejectOpen] = useState(false);
    const { data, setData, put, processing, errors } = useForm({ catatan: '' });

    const approve = () => {
        if (confirm('Setujui KRS ini?')) {
            router.put(route('dosen.krs.approve', krs.id));
        }
    };

    const reject = (e) => {
        e.preventDefault();
        put(route('dosen.krs.reject', krs.id), {
            onSuccess: () => setRejectOpen(false),
        });
    };

    const canAct = krs.status === 'diajukan';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Periksa KRS — {krs.mahasiswa?.nama}
                </h2>
            }
        >
            <Head title="Periksa KRS" />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <Link
                        href={route('dosen.krs.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        ← Kembali
                    </Link>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4 text-sm text-gray-600">
                            <div>
                                <strong className="text-gray-800">
                                    {krs.mahasiswa?.nim}
                                </strong>{' '}
                                — {krs.mahasiswa?.nama}
                            </div>
                            <div className="capitalize">
                                Semester {krs.semester} {krs.tahun} · Status:{' '}
                                <span className="font-semibold">
                                    {krs.status}
                                </span>{' '}
                                · Total {krs.total_sks} SKS
                            </div>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">SKS</th>
                                    <th className="px-4 py-3">Kelas</th>
                                    <th className="px-4 py-3">Dosen</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {krs.detail.map((d, i) => (
                                    <tr key={i}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {d.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {d.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.sks}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.kelas}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {d.dosen ?? '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        {canAct && (
                            <div className="flex justify-end gap-3 border-t border-gray-100 p-4">
                                <DangerButton
                                    onClick={() => setRejectOpen(true)}
                                >
                                    Tolak / Revisi
                                </DangerButton>
                                <PrimaryButton onClick={approve}>
                                    Setujui
                                </PrimaryButton>
                            </div>
                        )}

                        {krs.status === 'ditolak' && krs.catatan && (
                            <div className="border-t border-gray-100 bg-red-50 p-4 text-sm text-red-700">
                                <strong>Catatan:</strong> {krs.catatan}
                            </div>
                        )}
                    </div>
                </div>
            </div>

            <Modal show={rejectOpen} onClose={() => setRejectOpen(false)}>
                <form onSubmit={reject} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Tolak KRS
                    </h2>
                    <div>
                        <InputLabel
                            htmlFor="catatan"
                            value="Catatan / alasan revisi"
                        />
                        <textarea
                            id="catatan"
                            value={data.catatan}
                            onChange={(e) => setData('catatan', e.target.value)}
                            rows={3}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        />
                        <InputError message={errors.catatan} className="mt-1" />
                    </div>
                    <div className="flex justify-end gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setRejectOpen(false)}
                        >
                            Batal
                        </SecondaryButton>
                        <DangerButton disabled={processing}>
                            Kirim
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
