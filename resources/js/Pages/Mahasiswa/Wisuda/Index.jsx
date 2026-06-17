import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

function SyaratItem({ ok, label }) {
    return (
        <div className="flex items-center gap-2 text-sm">
            <span>{ok ? '✅' : '❌'}</span>
            <span className={ok ? 'text-gray-700' : 'text-red-600'}>
                {label}
            </span>
        </div>
    );
}

export default function Index({ syarat, periode, pendaftaran, kelulusan }) {
    const [target, setTarget] = useState(null);
    const { setData, post, processing, errors, reset } = useForm({ dokumen: [] });

    const openDaftar = (w) => {
        reset();
        setTarget(w);
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('mhs.wisuda.daftar', target.id), {
            forceFormData: true,
            onSuccess: () => setTarget(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Wisuda & Kelulusan
                </h2>
            }
        >
            <Head title="Wisuda" />

            <div className="py-8">
                <div className="mx-auto max-w-3xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    {/* Syarat kelulusan */}
                    <div className="rounded-lg bg-white p-5 shadow-sm">
                        <h3 className="mb-3 font-semibold text-gray-700">
                            Status Syarat Kelulusan
                        </h3>
                        <div className="space-y-2">
                            <SyaratItem
                                ok={syarat.sks_ok}
                                label={`Total SKS lulus: ${syarat.sks} / ${syarat.min_sks}`}
                            />
                            <SyaratItem
                                ok={syarat.ipk_ok}
                                label={`IPK: ${Number(syarat.ipk).toFixed(2)} (min ${Number(syarat.min_ipk).toFixed(2)})`}
                            />
                            <SyaratItem
                                ok={syarat.bebas_keuangan}
                                label={
                                    syarat.bebas_keuangan
                                        ? 'Bebas tunggakan keuangan'
                                        : `Masih ada tunggakan ${rupiah(syarat.tunggakan)}`
                                }
                            />
                        </div>
                        <div
                            className={
                                'mt-4 rounded-md p-3 text-sm font-medium ' +
                                (syarat.eligible
                                    ? 'bg-green-50 text-green-700'
                                    : 'bg-yellow-50 text-yellow-700')
                            }
                        >
                            {syarat.eligible
                                ? 'Anda memenuhi syarat untuk mendaftar wisuda.'
                                : 'Anda belum memenuhi seluruh syarat kelulusan.'}
                        </div>
                    </div>

                    {/* Kelulusan & ijazah */}
                    {kelulusan && (
                        <div className="rounded-lg border border-green-200 bg-green-50 p-5 shadow-sm">
                            <h3 className="font-semibold text-green-800">
                                🎓 Selamat, Anda Telah Lulus!
                            </h3>
                            <p className="mt-1 text-sm text-green-700">
                                No. Ijazah: {kelulusan.no_ijazah} · Predikat{' '}
                                <strong>{kelulusan.predikat}</strong> · Lulus{' '}
                                {kelulusan.tanggal_lulus}
                            </p>
                            <a href={route('mhs.wisuda.ijazah')}>
                                <PrimaryButton type="button" className="mt-3">
                                    Unduh Ijazah (PDF)
                                </PrimaryButton>
                            </a>
                        </div>
                    )}

                    {/* Pendaftaran saya */}
                    {pendaftaran.length > 0 && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="border-b border-gray-100 p-4">
                                <h3 className="font-semibold text-gray-700">
                                    Pendaftaran Saya
                                </h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <tbody className="divide-y divide-gray-100">
                                    {pendaftaran.map((p) => (
                                        <tr key={p.id}>
                                            <td className="px-4 py-3 text-gray-800">
                                                {p.periode}
                                            </td>
                                            <td className="px-4 py-3 text-right capitalize text-gray-600">
                                                {p.status}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {/* Periode tersedia */}
                    {syarat.eligible && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="border-b border-gray-100 p-4">
                                <h3 className="font-semibold text-gray-700">
                                    Periode Wisuda Tersedia
                                </h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <tbody className="divide-y divide-gray-100">
                                    {periode.map((w) => (
                                        <tr key={w.id}>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-gray-900">
                                                    {w.periode}
                                                </div>
                                                <div className="text-xs text-gray-500">
                                                    {w.tanggal} ·{' '}
                                                    {rupiah(w.biaya)}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <button
                                                    onClick={() =>
                                                        openDaftar(w)
                                                    }
                                                    className="text-indigo-600 hover:underline"
                                                >
                                                    Daftar
                                                </button>
                                            </td>
                                        </tr>
                                    ))}
                                    {periode.length === 0 && (
                                        <tr>
                                            <td className="px-4 py-6 text-center text-gray-500">
                                                Belum ada periode wisuda dibuka.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>

            <Modal show={!!target} onClose={() => setTarget(null)}>
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Daftar {target?.periode}
                    </h2>
                    <div>
                        <label className="text-sm text-gray-700">
                            Upload dokumen persyaratan (bisa pilih beberapa file)
                        </label>
                        <input
                            type="file"
                            multiple
                            accept=".pdf,image/*"
                            onChange={(e) =>
                                setData('dokumen', Array.from(e.target.files))
                            }
                            className="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                            required
                        />
                        <InputError
                            message={errors.dokumen}
                            className="mt-1"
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
                            Ajukan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
