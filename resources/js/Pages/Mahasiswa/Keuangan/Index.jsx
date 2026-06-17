import FlashMessage from '@/Components/FlashMessage';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

const STATUS_STYLES = {
    belum_bayar: 'bg-red-100 text-red-700',
    sebagian: 'bg-yellow-100 text-yellow-700',
    lunas: 'bg-green-100 text-green-700',
};

export default function Index({ tagihan, riwayat, totalTunggakan }) {
    const [payTarget, setPayTarget] = useState(null);
    const { data, setData, post, processing, reset } = useForm({ metode: 'va' });

    const openPay = (t) => {
        reset();
        setPayTarget(t);
    };

    const pay = (e) => {
        e.preventDefault();
        post(route('keuangan.pay', payTarget.id), {
            preserveScroll: true,
            onSuccess: () => setPayTarget(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Keuangan Saya
                </h2>
            }
        >
            <Head title="Keuangan" />

            <div className="py-8">
                <div className="mx-auto max-w-4xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="rounded-lg bg-white p-5 shadow-sm">
                        <div className="text-xs uppercase text-gray-500">
                            Total Tunggakan
                        </div>
                        <div
                            className={
                                'mt-1 text-3xl font-bold ' +
                                (totalTunggakan > 0
                                    ? 'text-red-600'
                                    : 'text-green-600')
                            }
                        >
                            {rupiah(totalTunggakan)}
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Tagihan
                            </h3>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Periode</th>
                                    <th className="px-4 py-3">Jumlah</th>
                                    <th className="px-4 py-3">Denda</th>
                                    <th className="px-4 py-3">Total</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {tagihan.map((t) => (
                                    <tr key={t.id}>
                                        <td className="px-4 py-3 uppercase text-gray-700">
                                            {t.jenis}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-gray-600">
                                            {t.semester} {t.tahun}
                                            {t.terlambat && (
                                                <span className="ml-2 text-xs text-red-600">
                                                    (lewat tempo)
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {rupiah(t.jumlah)}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {t.denda > 0
                                                ? rupiah(t.denda)
                                                : '-'}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {rupiah(t.total)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (STATUS_STYLES[t.status] ||
                                                        'bg-gray-100')
                                                }
                                            >
                                                {t.status}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {t.status !== 'lunas' && (
                                                <button
                                                    onClick={() => openPay(t)}
                                                    className="text-indigo-600 hover:underline"
                                                >
                                                    Bayar
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {tagihan.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Tidak ada tagihan.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Riwayat Pembayaran
                            </h3>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">No. Transaksi</th>
                                    <th className="px-4 py-3">Tagihan</th>
                                    <th className="px-4 py-3">Jumlah</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                    <th className="px-4 py-3 text-right">Bukti</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {riwayat.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-4 py-3 font-mono text-xs text-gray-700">
                                            {p.transaction_id}
                                        </td>
                                        <td className="px-4 py-3 uppercase text-gray-600">
                                            {p.tagihan}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {rupiah(p.jumlah)}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.paid_at}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <a
                                                href={route(
                                                    'keuangan.bukti',
                                                    p.id,
                                                )}
                                                className="text-green-600 hover:underline"
                                            >
                                                Unduh
                                            </a>
                                        </td>
                                    </tr>
                                ))}
                                {riwayat.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada pembayaran.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <Modal show={!!payTarget} onClose={() => setPayTarget(null)}>
                <form onSubmit={pay} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Bayar Tagihan
                    </h2>
                    {payTarget && (
                        <div className="rounded-md bg-gray-50 p-3 text-sm text-gray-700">
                            {payTarget.jenis.toUpperCase()} {payTarget.semester}{' '}
                            {payTarget.tahun} — Total{' '}
                            <strong>{rupiah(payTarget.total)}</strong>
                            {payTarget.denda > 0 && (
                                <span className="text-red-600">
                                    {' '}
                                    (termasuk denda {rupiah(payTarget.denda)})
                                </span>
                            )}
                        </div>
                    )}
                    <div>
                        <label className="text-sm text-gray-700">
                            Metode Pembayaran
                        </label>
                        <select
                            value={data.metode}
                            onChange={(e) => setData('metode', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="va">Virtual Account</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="ewallet">E-Wallet</option>
                        </select>
                    </div>
                    <p className="text-xs text-gray-500">
                        Mode simulasi sandbox: pembayaran langsung dikonfirmasi.
                    </p>
                    <div className="flex justify-end gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setPayTarget(null)}
                        >
                            Batal
                        </SecondaryButton>
                        <PrimaryButton disabled={processing}>
                            Bayar Sekarang
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
