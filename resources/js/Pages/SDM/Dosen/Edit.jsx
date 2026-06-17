import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function Edit({ dosen, prodi, jabatanOptions }) {
    const form = useForm({
        nama: dosen.nama,
        email: dosen.email ?? '',
        nidn: dosen.nidn,
        prodi_id: dosen.prodi_id,
        jabatan: dosen.jabatan ?? '',
        golongan: dosen.golongan ?? '',
    });

    const docForm = useForm({ jenis: 'SK', file: null });

    const submit = (e) => {
        e.preventDefault();
        form.put(route('sdm.dosen.update', dosen.id));
    };

    const uploadDoc = (e) => {
        e.preventDefault();
        docForm.post(route('sdm.dosen.dokumen.upload', dosen.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => docForm.reset('file'),
        });
    };

    const deleteDoc = (doc) => {
        if (confirm(`Hapus dokumen ${doc.nama}?`)) {
            router.delete(
                route('sdm.dosen.dokumen.delete', [dosen.id, doc.id]),
                { preserveScroll: true },
            );
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Edit Dosen — {dosen.nidn}
                </h2>
            }
        >
            <Head title="Edit Dosen" />

            <div className="py-8">
                <div className="mx-auto max-w-2xl space-y-6 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        <div>
                            <InputLabel htmlFor="nama" value="Nama Lengkap" />
                            <TextInput
                                id="nama"
                                className="mt-1 block w-full"
                                value={form.data.nama}
                                onChange={(e) =>
                                    form.setData('nama', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={form.errors.nama}
                                className="mt-1"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel htmlFor="email" value="Email" />
                                <TextInput
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    value={form.data.email}
                                    onChange={(e) =>
                                        form.setData('email', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.email}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <InputLabel htmlFor="nidn" value="NIDN" />
                                <TextInput
                                    id="nidn"
                                    className="mt-1 block w-full"
                                    value={form.data.nidn}
                                    onChange={(e) =>
                                        form.setData('nidn', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.nidn}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div>
                            <InputLabel
                                htmlFor="prodi_id"
                                value="Program Studi"
                            />
                            <select
                                id="prodi_id"
                                value={form.data.prodi_id}
                                onChange={(e) =>
                                    form.setData('prodi_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {prodi.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nama}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    htmlFor="jabatan"
                                    value="Jabatan Fungsional"
                                />
                                <select
                                    id="jabatan"
                                    value={form.data.jabatan}
                                    onChange={(e) =>
                                        form.setData('jabatan', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">-</option>
                                    {jabatanOptions.map((j) => (
                                        <option key={j} value={j}>
                                            {j}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="golongan"
                                    value="Golongan"
                                />
                                <TextInput
                                    id="golongan"
                                    className="mt-1 block w-full"
                                    value={form.data.golongan}
                                    onChange={(e) =>
                                        form.setData('golongan', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={form.processing}>
                                Simpan Perubahan
                            </PrimaryButton>
                            <Link
                                href={route('sdm.dosen.index')}
                                className="text-sm text-gray-600 hover:underline"
                            >
                                Kembali
                            </Link>
                        </div>
                    </form>

                    <div className="space-y-4 bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-800">
                            Dokumen (SK, Ijazah, Sertifikat)
                        </h3>

                        <ul className="divide-y divide-gray-100 text-sm">
                            {dosen.dokumen.length === 0 && (
                                <li className="py-2 text-gray-500">
                                    Belum ada dokumen.
                                </li>
                            )}
                            {dosen.dokumen.map((doc) => (
                                <li
                                    key={doc.id}
                                    className="flex items-center justify-between py-2"
                                >
                                    <span>
                                        <span className="mr-2 rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">
                                            {doc.jenis}
                                        </span>
                                        <a
                                            href={doc.url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="text-indigo-600 hover:underline"
                                        >
                                            {doc.nama}
                                        </a>
                                    </span>
                                    <button
                                        onClick={() => deleteDoc(doc)}
                                        className="text-red-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </li>
                            ))}
                        </ul>

                        <form
                            onSubmit={uploadDoc}
                            className="flex flex-wrap items-end gap-3 border-t border-gray-100 pt-4"
                        >
                            <div>
                                <InputLabel htmlFor="jenis" value="Jenis" />
                                <select
                                    id="jenis"
                                    value={docForm.data.jenis}
                                    onChange={(e) =>
                                        docForm.setData('jenis', e.target.value)
                                    }
                                    className="mt-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {['SK', 'Ijazah', 'Sertifikat', 'Lainnya'].map(
                                        (j) => (
                                            <option key={j} value={j}>
                                                {j}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </div>
                            <div className="flex-1">
                                <InputLabel
                                    htmlFor="file"
                                    value="File (PDF/gambar, maks 5MB)"
                                />
                                <input
                                    id="file"
                                    type="file"
                                    accept=".pdf,image/*"
                                    onChange={(e) =>
                                        docForm.setData('file', e.target.files[0])
                                    }
                                    className="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                                <InputError
                                    message={docForm.errors.file}
                                    className="mt-1"
                                />
                            </div>
                            <PrimaryButton disabled={docForm.processing}>
                                Unggah
                            </PrimaryButton>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
