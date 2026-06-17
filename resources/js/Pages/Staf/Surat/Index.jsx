import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const STATUS_STYLES = {
    diajukan: 'bg-yellow-100 text-yellow-700',
    diproses: 'bg-blue-100 text-blue-700',
    selesai: 'bg-green-100 text-green-700',
    ditolak: 'bg-red-100 text-red-700',
};

export default function Index({ surat, filters }) {
    const [target, setTarget] = useState(null);
    const { data, setData, post, processing, errors, reset } = useForm({
        status: 'selesai',
        catatan: '',
        file: null,
    });

    const openProses = (s) => {
        reset();
        setData('status', s.status === 'diajukan' ? 'diproses' : 'selesai');
        setTarget(s);
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('surat.proses', target.id), {
            forceFormData: true,
            onSuccess: () => setTarget(null),
        });
    };

    const filterStatus = (status) => {
        router.get(
            route('surat.kelola'),
            { status },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Surat Masuk
                </h2>
            }
        >
            <Head title="Surat Masuk" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="flex items-center gap-2 rounded-lg bg-white p-4 shadow-sm">
                        <span className="text-sm text-gray-600">Filter:</span>
                        <select
                            value={filters.status || ''}
                            onChange={(e) => filterStatus(e.target.value)}
                            className="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua</option>
                            <option value="diajukan">Diajukan</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Keperluan</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {surat.data.map((s) => (
                                    <tr key={s.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {s.nim}
                                        </td>
                                        <td className="px-4 py-3 text-gray-900">
                                            {s.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.jenis}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {s.keperluan}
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
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => openProses(s)}
                                                className="text-indigo-600 hover:underline"
                                            >
                                                Proses
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {surat.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada surat.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <Pagination links={surat.links} />
                    </div>
                </div>
            </div>

            <Modal show={!!target} onClose={() => setTarget(null)}>
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Proses Surat
                    </h2>
                    <div>
                        <InputLabel htmlFor="status" value="Status" />
                        <select
                            id="status"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel
                            htmlFor="file"
                            value="File surat (PDF, opsional)"
                        />
                        <input
                            id="file"
                            type="file"
                            accept=".pdf"
                            onChange={(e) => setData('file', e.target.files[0])}
                            className="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        <InputError message={errors.file} className="mt-1" />
                    </div>
                    <div>
                        <InputLabel
                            htmlFor="catatan"
                            value="Catatan (opsional)"
                        />
                        <textarea
                            id="catatan"
                            value={data.catatan}
                            onChange={(e) => setData('catatan', e.target.value)}
                            rows={2}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                    </div>
                    <div className="flex justify-end gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setTarget(null)}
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
