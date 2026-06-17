import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

const STATUS_STYLES = {
    belum_bayar: 'bg-red-100 text-red-700',
    sebagian: 'bg-yellow-100 text-yellow-700',
    lunas: 'bg-green-100 text-green-700',
};

export default function Index({
    tagihan,
    summary,
    prodi,
    jenisOptions,
    filters,
}) {
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState(filters.search || '');
    const { data, setData, post, processing, errors, reset } = useForm({
        prodi_id: '',
        angkatan: '',
        semester: 'ganjil',
        tahun: new Date().getFullYear(),
        jenis: 'spp',
        jumlah: '',
        due_date: '',
    });

    const generate = (e) => {
        e.preventDefault();
        post(route('keuangan.tagihan.generate'), {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    };

    const filterSubmit = (e) => {
        e.preventDefault();
        router.get(
            route('keuangan.tagihan.index'),
            { search },
            { preserveState: true, replace: true },
        );
    };

    const destroy = (t) => {
        if (confirm('Hapus tagihan ini?')) {
            router.delete(route('keuangan.tagihan.destroy', t.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Keuangan — Tagihan
                </h2>
            }
        >
            <Head title="Tagihan" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div className="rounded-lg bg-white p-4 shadow-sm">
                            <div className="text-xs uppercase text-gray-500">
                                Total Tagihan
                            </div>
                            <div className="mt-1 text-xl font-bold text-gray-800">
                                {rupiah(summary.total_tagihan)}
                            </div>
                        </div>
                        <div className="rounded-lg bg-white p-4 shadow-sm">
                            <div className="text-xs uppercase text-gray-500">
                                Lunas
                            </div>
                            <div className="mt-1 text-xl font-bold text-green-600">
                                {rupiah(summary.total_lunas)}
                            </div>
                        </div>
                        <div className="rounded-lg bg-white p-4 shadow-sm">
                            <div className="text-xs uppercase text-gray-500">
                                Belum Lunas
                            </div>
                            <div className="mt-1 text-xl font-bold text-red-600">
                                {rupiah(summary.belum_lunas)}
                            </div>
                        </div>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <form onSubmit={filterSubmit} className="flex gap-2">
                                <TextInput
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Cari mahasiswa..."
                                    className="w-full sm:w-56"
                                />
                                <PrimaryButton type="submit">Cari</PrimaryButton>
                            </form>
                            <PrimaryButton onClick={() => setOpen(true)}>
                                + Generate Tagihan
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">NIM</th>
                                    <th className="px-4 py-3">Nama</th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Periode</th>
                                    <th className="px-4 py-3">Jumlah</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {tagihan.data.map((t) => (
                                    <tr key={t.id}>
                                        <td className="px-4 py-3 font-mono text-gray-700">
                                            {t.mahasiswa?.nim}
                                        </td>
                                        <td className="px-4 py-3 text-gray-900">
                                            {t.mahasiswa?.nama}
                                        </td>
                                        <td className="px-4 py-3 uppercase text-gray-600">
                                            {t.jenis}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-gray-600">
                                            {t.semester} {t.tahun}
                                        </td>
                                        <td className="px-4 py-3 text-gray-700">
                                            {rupiah(t.jumlah)}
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
                                            {t.status === 'belum_bayar' && (
                                                <button
                                                    onClick={() => destroy(t)}
                                                    className="text-red-600 hover:underline"
                                                >
                                                    Hapus
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {tagihan.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada tagihan.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={tagihan.links} />
                    </div>
                </div>
            </div>

            <Modal show={open} onClose={() => setOpen(false)} maxWidth="lg">
                <form onSubmit={generate} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        Generate Tagihan Massal
                    </h2>
                    <p className="text-xs text-gray-500">
                        Tagihan dibuat untuk semua mahasiswa aktif sesuai filter.
                        Mahasiswa yang sudah punya tagihan jenis & periode sama
                        dilewati.
                    </p>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel
                                htmlFor="prodi_id"
                                value="Prodi (kosong = semua)"
                            />
                            <select
                                id="prodi_id"
                                value={data.prodi_id}
                                onChange={(e) =>
                                    setData('prodi_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Semua Prodi</option>
                                {prodi.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nama}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="angkatan"
                                value="Angkatan (opsional)"
                            />
                            <TextInput
                                id="angkatan"
                                type="number"
                                value={data.angkatan}
                                onChange={(e) =>
                                    setData('angkatan', e.target.value)
                                }
                                className="mt-1 block w-full"
                                placeholder="mis. 2026"
                            />
                        </div>
                    </div>
                    <div className="grid grid-cols-3 gap-4">
                        <div>
                            <InputLabel htmlFor="jenis" value="Jenis" />
                            <select
                                id="jenis"
                                value={data.jenis}
                                onChange={(e) =>
                                    setData('jenis', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {jenisOptions.map((j) => (
                                    <option key={j} value={j}>
                                        {j.toUpperCase()}
                                    </option>
                                ))}
                            </select>
                        </div>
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
                        </div>
                        <div>
                            <InputLabel htmlFor="tahun" value="Tahun" />
                            <TextInput
                                id="tahun"
                                type="number"
                                value={data.tahun}
                                onChange={(e) =>
                                    setData('tahun', e.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="jumlah" value="Jumlah (Rp)" />
                            <TextInput
                                id="jumlah"
                                type="number"
                                value={data.jumlah}
                                onChange={(e) =>
                                    setData('jumlah', e.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError
                                message={errors.jumlah}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="due_date"
                                value="Jatuh Tempo"
                            />
                            <TextInput
                                id="due_date"
                                type="date"
                                value={data.due_date}
                                onChange={(e) =>
                                    setData('due_date', e.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError
                                message={errors.due_date}
                                className="mt-1"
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
                            Generate
                        </PrimaryButton>
                    </div>
                </form>
            </Modal>
        </AuthenticatedLayout>
    );
}
