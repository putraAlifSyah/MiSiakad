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

export default function Index({ ujian, mataKuliah, ruang, filters }) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } =
        useForm({
            mata_kuliah_id: mataKuliah[0]?.id ?? '',
            ruang_id: '',
            tipe: 'uts',
            tanggal: '',
            jam_mulai: '08:00',
            jam_selesai: '10:00',
            semester: 'ganjil',
            tahun: new Date().getFullYear(),
        });

    const openCreate = () => {
        setEditing(null);
        reset();
        clearErrors();
        setOpen(true);
    };

    const openEdit = (u) => {
        setEditing(u);
        setData({
            mata_kuliah_id: u.mata_kuliah_id,
            ruang_id: u.ruang_id ?? '',
            tipe: u.tipe,
            tanggal: u.tanggal,
            jam_mulai: u.jam_mulai.substring(0, 5),
            jam_selesai: u.jam_selesai.substring(0, 5),
            semester: u.semester,
            tahun: u.tahun,
        });
        clearErrors();
        setOpen(true);
    };

    const submit = (e) => {
        e.preventDefault();
        const opts = { onSuccess: () => setOpen(false) };
        if (editing) {
            put(route('akademik.jadwal-ujian.update', editing.id), opts);
        } else {
            post(route('akademik.jadwal-ujian.store'), opts);
        }
    };

    const destroy = (u) => {
        if (confirm('Hapus jadwal ujian ini?')) {
            router.delete(route('akademik.jadwal-ujian.destroy', u.id), {
                preserveScroll: true,
            });
        }
    };

    const hhmm = (t) => (t ? t.substring(0, 5) : '');

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Jadwal Ujian (UTS/UAS)
                </h2>
            }
        >
            <Head title="Jadwal Ujian" />

            <div className="py-8">
                <div className="mx-auto max-w-6xl space-y-4 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="flex items-center justify-between border-b border-gray-100 p-4">
                            <h3 className="font-semibold text-gray-700">
                                Daftar Jadwal Ujian
                            </h3>
                            <PrimaryButton onClick={openCreate}>
                                + Jadwal Ujian
                            </PrimaryButton>
                        </div>

                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                                <tr>
                                    <th className="px-4 py-3">Tipe</th>
                                    <th className="px-4 py-3">Tanggal</th>
                                    <th className="px-4 py-3">Jam</th>
                                    <th className="px-4 py-3">Mata Kuliah</th>
                                    <th className="px-4 py-3">Ruang</th>
                                    <th className="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {ujian.data.map((u) => (
                                    <tr key={u.id}>
                                        <td className="px-4 py-3 uppercase text-gray-700">
                                            {u.tipe}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {u.tanggal}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-gray-600">
                                            {hhmm(u.jam_mulai)}-
                                            {hhmm(u.jam_selesai)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-gray-900">
                                                {u.mata_kuliah?.nama}
                                            </div>
                                            <div className="font-mono text-xs text-gray-500">
                                                {u.mata_kuliah?.kode}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {u.ruang?.nama ?? '-'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                onClick={() => openEdit(u)}
                                                className="mr-3 text-indigo-600 hover:underline"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                onClick={() => destroy(u)}
                                                className="text-red-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {ujian.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-gray-500"
                                        >
                                            Belum ada jadwal ujian.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        <Pagination links={ujian.links} />
                    </div>
                </div>
            </div>

            <Modal show={open} onClose={() => setOpen(false)} maxWidth="lg">
                <form onSubmit={submit} className="space-y-4 p-6">
                    <h2 className="text-lg font-semibold text-gray-800">
                        {editing ? 'Edit Jadwal Ujian' : 'Jadwal Ujian Baru'}
                    </h2>
                    {errors.jam_mulai && (
                        <div className="rounded-md bg-red-50 p-3 text-sm text-red-700">
                            {errors.jam_mulai}
                        </div>
                    )}

                    <div>
                        <InputLabel
                            htmlFor="mata_kuliah_id"
                            value="Mata Kuliah"
                        />
                        <select
                            id="mata_kuliah_id"
                            value={data.mata_kuliah_id}
                            onChange={(e) =>
                                setData('mata_kuliah_id', e.target.value)
                            }
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            {mataKuliah.map((mk) => (
                                <option key={mk.id} value={mk.id}>
                                    {mk.kode} — {mk.nama}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.mata_kuliah_id}
                            className="mt-1"
                        />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel htmlFor="tipe" value="Tipe" />
                            <select
                                id="tipe"
                                value={data.tipe}
                                onChange={(e) => setData('tipe', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="uts">UTS</option>
                                <option value="uas">UAS</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel htmlFor="ruang_id" value="Ruang" />
                            <select
                                id="ruang_id"
                                value={data.ruang_id}
                                onChange={(e) =>
                                    setData('ruang_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">- Belum ditentukan -</option>
                                {ruang.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.nama}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="grid grid-cols-3 gap-4">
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
                        <div>
                            <InputLabel htmlFor="jam_mulai" value="Jam Mulai" />
                            <TextInput
                                id="jam_mulai"
                                type="time"
                                className="mt-1 block w-full"
                                value={data.jam_mulai}
                                onChange={(e) =>
                                    setData('jam_mulai', e.target.value)
                                }
                                required
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="jam_selesai"
                                value="Jam Selesai"
                            />
                            <TextInput
                                id="jam_selesai"
                                type="time"
                                className="mt-1 block w-full"
                                value={data.jam_selesai}
                                onChange={(e) =>
                                    setData('jam_selesai', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.jam_selesai}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-4">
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
                                className="mt-1 block w-full"
                                value={data.tahun}
                                onChange={(e) =>
                                    setData('tahun', e.target.value)
                                }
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
