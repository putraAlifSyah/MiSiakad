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

export default function Jadwal({ jadwal, pertemuan, rekap, minKehadiran }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        pertemuan_ke: pertemuan.length + 1,
        tanggal: '',
        materi: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('dosen.presensi.pertemuan.store', jadwal.id), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    const destroy = (p) => {
        if (confirm(`Hapus pertemuan ke-${p.pertemuan_ke}?`)) {
            router.delete(route('dosen.presensi.pertemuan.destroy', p.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Presensi — {jadwal.nama} ({jadwal.kelas})
                </h2>
            }
        >
            <Head title="Presensi Kelas" />

            <div className="py-8">
                <div className="mx-auto max-w-5xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <Link
                        href={route('dosen.presensi.index')}
                        className="text-sm text-indigo-600 hover:underline"
                    >
                        ← Kembali
                    </Link>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Pertemuan
                            </h3>
                            <PrimaryButton onClick={() => setOpen(true)}>
                                + Pertemuan
                            </PrimaryButton>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Ke-</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                    <th className="px-4 py-3">Materi</th>
                                    <th className="px-4 py-3">Hadir</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {pertemuan.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-4 py-3 text-gray-700">
                                            {p.pertemuan_ke}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.tanggal}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.materi ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {p.hadir_count}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Link
                                                href={route(
                                                    'dosen.presensi.pertemuan.show',
                                                    p.id,
                                                )}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Input / QR
                                            </Link>
                                            <button
                                                onClick={() => destroy(p)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {pertemuan.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada pertemuan.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Rekap Kehadiran (min. {minKehadiran}%)
                            </h3>
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Hadir</th>
                                    <th className="px-4 py-3">Persentase</th>
                                    <th className="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {rekap.map((r) => (
                                    <tr key={r.nim}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {r.nim}
                                        </td>
                                        <td className="px-4 py-3 font-medium text-gray-900">
                                            {r.nama}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {r.hadir}/{r.total}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {r.persen}%
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    'rounded-full px-2 py-1 text-xs font-medium ' +
                                                    (r.memenuhi
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-red-100 text-red-700')
                                                }
                                            >
                                                {r.memenuhi
                                                    ? 'Memenuhi'
                                                    : 'Di bawah ' +
                                                      minKehadiran +
                                                      '%'}
                                            </span>
                                        </td>
                                    </tr>
                                ))}
                                {rekap.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada peserta (KRS disetujui).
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
                        Pertemuan Baru
                    </h2>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel
                                htmlFor="pertemuan_ke"
                                value="Pertemuan ke-"
                            />
                            <TextInput
                                id="pertemuan_ke"
                                type="number"
                                min="1"
                                className="mt-1 block w-full"
                                value={data.pertemuan_ke}
                                onChange={(e) =>
                                    setData('pertemuan_ke', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.pertemuan_ke}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel htmlFor="tanggal" value="Tanggal" />
                            <TextInput
                                id="tanggal"
                                type="date"
                                className="mt-1 block w-full"
                                value={data.tanggal}
                                onChange={(e) =>
                                    setData('tanggal', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.tanggal}
                                className="mt-1"
                            />
                        </div>
                    </div>
                    <div>
                        <InputLabel htmlFor="materi" value="Materi (opsional)" />
                        <TextInput
                            id="materi"
                            className="mt-1 block w-full"
                            value={data.materi}
                            onChange={(e) => setData('materi', e.target.value)}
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
                            Simpan
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
