import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useState } from 'react';

const STATUS_STYLES = {
    hadir: 'bg-green-50 text-green-700',
    izin: 'bg-blue-50 text-blue-700',
    sakit: 'bg-amber-50 text-amber-700',
    alpha: 'bg-red-50 text-red-700',
};

export default function Pertemuan({
    pertemuan,
    jadwal,
    scanUrl,
    peserta,
    statusOptions,
}) {
    const [qrDataUrl, setQrDataUrl] = useState(null);
    const { data, setData, post, processing } = useForm({
        presensi: peserta.map((p) => ({
            mahasiswa_id: p.mahasiswa_id,
            status: p.status,
        })),
    });

    useEffect(() => {
        if (pertemuan.qr_valid) {
            QRCode.toDataURL(scanUrl, { width: 220, margin: 1 })
                .then(setQrDataUrl)
                .catch(() => setQrDataUrl(null));
        }
    }, [scanUrl, pertemuan.qr_valid]);

    const setStatus = (idx, status) => {
        const next = [...data.presensi];
        next[idx] = { ...next[idx], status };
        setData('presensi', next);
    };

    const setAll = (status) => {
        setData(
            'presensi',
            data.presensi.map((p) => ({ ...p, status })),
        );
    };

    const save = (e) => {
        e.preventDefault();
        post(route('dosen.presensi.pertemuan.save', pertemuan.id), {
            preserveScroll: true,
        });
    };

    const regenerateQr = () => {
        router.post(
            route('dosen.presensi.pertemuan.qr', pertemuan.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Presensi Pertemuan ke-{pertemuan.pertemuan_ke}
                </h2>
            }
        >
            <Head title="Input Presensi" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <Link
                        href={route('dosen.presensi.jadwal', jadwal.id)}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        ← Kembali
                    </Link>

                    <div className="grid gap-4 md:grid-cols-3">
                        {/* QR */}
                        <div className="rounded-lg bg-white p-4 text-center shadow-sm">
                            <h3 className="mb-2 font-semibold text-gray-700">
                                QR Presensi
                            </h3>
                            {pertemuan.qr_valid && qrDataUrl ? (
                                <>
                                    <img
                                        src={qrDataUrl}
                                        alt="QR Presensi"
                                        className="mx-auto"
                                    />
                                    <p className="mt-2 text-xs text-gray-500">
                                        Mahasiswa scan untuk hadir mandiri (aktif
                                        3 jam).
                                    </p>
                                </>
                            ) : (
                                <p className="py-8 text-sm text-gray-500">
                                    QR tidak aktif / kedaluwarsa.
                                </p>
                            )}
                            <SecondaryButton
                                type="button"
                                onClick={regenerateQr}
                                className="mt-3"
                            >
                                Perbarui QR
                            </SecondaryButton>
                        </div>

                        {/* Info + manual */}
                        <form
                            onSubmit={save}
                            className="space-y-3 md:col-span-2"
                        >
                            <div className="rounded-lg bg-white p-4 shadow-sm">
                                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div className="text-sm text-gray-600">
                                        {jadwal.kode} — {jadwal.nama} ·{' '}
                                        {pertemuan.tanggal}
                                    </div>
                                    <div className="flex gap-2 text-xs">
                                        <button
                                            type="button"
                                            onClick={() => setAll('hadir')}
                                            className="rounded bg-green-50 px-2 py-1 text-green-700 hover:bg-green-100"
                                        >
                                            Semua Hadir
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => setAll('alpha')}
                                            className="rounded bg-red-50 px-2 py-1 text-red-700 hover:bg-red-100"
                                        >
                                            Reset Alpha
                                        </button>
                                    </div>
                                </div>

                                <div className="max-h-96 overflow-y-auto">
                                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                            <tr>
                                                <th className="px-3 py-2">
                                                    NIM
                                                </th>
                                                <th className="px-3 py-2">
                                                    Nama
                                                </th>
                                                <th className="px-3 py-2">
                                                    Status
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-100">
                                            {peserta.map((p, idx) => (
                                                <tr key={p.mahasiswa_id}>
                                                    <td className="px-3 py-2 font-mono text-gray-700">
                                                        {p.nim}
                                                    </td>
                                                    <td className="px-3 py-2 text-gray-900">
                                                        {p.nama}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        <select
                                                            value={
                                                                data.presensi[
                                                                    idx
                                                                ].status
                                                            }
                                                            onChange={(e) =>
                                                                setStatus(
                                                                    idx,
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            className={
                                                                'rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 ' +
                                                                (STATUS_STYLES[
                                                                    data
                                                                        .presensi[
                                                                        idx
                                                                    ].status
                                                                ] || '')
                                                            }
                                                        >
                                                            {statusOptions.map(
                                                                (s) => (
                                                                    <option
                                                                        key={s}
                                                                        value={s}
                                                                    >
                                                                        {s}
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                    </td>
                                                </tr>
                                            ))}
                                            {peserta.length === 0 && (
                                                <tr>
                                                    <td
                                                        colSpan={3}
                                                        className="px-3 py-6 text-center text-gray-500"
                                                    >
                                                        Belum ada peserta (KRS
                                                        disetujui).
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>

                                {peserta.length > 0 && (
                                    <div className="mt-3 flex justify-end">
                                        <PrimaryButton disabled={processing}>
                                            Simpan Presensi
                                        </PrimaryButton>
                                    </div>
                                )}
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
