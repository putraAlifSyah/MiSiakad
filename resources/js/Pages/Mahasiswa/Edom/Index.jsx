import FlashMessage from '@/Components/FlashMessage';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Index({ kelas, aspek }) {
    const aspekKeys = Object.keys(aspek);
    const [target, setTarget] = useState(null);
    const { data, setData, post, processing, reset } = useForm({
        jawaban: {},
        komentar: '',
    });

    const open = (k) => {
        reset();
        setData({
            jawaban: Object.fromEntries(aspekKeys.map((a) => [a, 5])),
            komentar: '',
        });
        setTarget(k);
    };

    const setSkor = (key, val) => {
        setData('jawaban', { ...data.jawaban, [key]: Number(val) });
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('edom.store', target.id), {
            onSuccess: () => setTarget(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Evaluasi Dosen (EDOM)
                </h2>
            }
        >
            <Head title="EDOM" />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">Dosen</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {kelas.map((k) => (
                                    <tr key={k.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {k.kode}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {k.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {k.dosen ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {k.sudah_isi ? (
                                                <span className="text-green-600">
                                                    ✓ Sudah dinilai
                                                </span>
                                            ) : (
                                                <button
                                                    onClick={() => open(k)}
                                                    className="text-indigo-600 hover:underline"
                                                >
                                                    Isi Evaluasi
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {kelas.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={4}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada kelas (KRS disetujui).
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <Modal show={!!target} onClose={() => setTarget(null)} maxWidth="lg">
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Evaluasi: {target?.nama}
                    </h2>
                    <p className="text-xs text-gray-500">
                        Skala 1 (sangat kurang) – 5 (sangat baik)
                    </p>
                    <div className="space-y-3">
                        {aspekKeys.map((key) => (
                            <div
                                key={key}
                                className="flex items-center justify-between gap-3"
                            >
                                <span className="text-sm text-gray-700">
                                    {aspek[key]}
                                </span>
                                <div className="flex gap-1">
                                    {[1, 2, 3, 4, 5].map((n) => (
                                        <button
                                            key={n}
                                            type="button"
                                            onClick={() => setSkor(key, n)}
                                            className={
                                                'h-8 w-8 rounded-full text-sm font-medium ' +
                                                (data.jawaban[key] === n
                                                    ? 'bg-indigo-600 text-white'
                                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200')
                                            }
                                        >
                                            {n}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                    <div>
                        <label className="text-sm text-gray-700">
                            Komentar (opsional)
                        </label>
                        <textarea
                            value={data.komentar}
                            onChange={(e) => setData('komentar', e.target.value)}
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
                            Kirim Evaluasi
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
