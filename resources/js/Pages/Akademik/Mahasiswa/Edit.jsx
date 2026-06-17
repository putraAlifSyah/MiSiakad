import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Edit({ mahasiswa, prodi, statuses }) {
    const { data, setData, post, processing, errors } = useForm({
        _method: 'put',
        nama: mahasiswa.nama,
        email: mahasiswa.email ?? '',
        angkatan: mahasiswa.angkatan,
        prodi_id: mahasiswa.prodi_id,
        status: mahasiswa.status,
        foto: null,
    });

    const submit = (e) => {
        e.preventDefault();
        // POST + _method=put agar upload file (multipart) berfungsi.
        post(route('akademik.mahasiswa.update', mahasiswa.id), {
            forceFormData: true,
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Edit Mahasiswa — {mahasiswa.nim}
                </h2>
            }
        >
            <Head title="Edit Mahasiswa" />

            <div className="py-8">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        {mahasiswa.foto_url && (
                            <img
                                src={mahasiswa.foto_url}
                                alt="Foto mahasiswa"
                                className="h-24 w-24 rounded-lg object-cover"
                            />
                        )}

                        <div>
                            <InputLabel htmlFor="nama" value="Nama Lengkap" />
                            <TextInput
                                id="nama"
                                className="mt-1 block w-full"
                                value={data.nama}
                                onChange={(e) => setData('nama', e.target.value)}
                                required
                            />
                            <InputError message={errors.nama} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="email" value="Email" />
                            <TextInput
                                id="email"
                                type="email"
                                className="mt-1 block w-full"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={errors.email}
                                className="mt-1"
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    htmlFor="angkatan"
                                    value="Angkatan"
                                />
                                <TextInput
                                    id="angkatan"
                                    type="number"
                                    className="mt-1 block w-full"
                                    value={data.angkatan}
                                    onChange={(e) =>
                                        setData('angkatan', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={errors.angkatan}
                                    className="mt-1"
                                />
                            </div>

                            <div>
                                <InputLabel htmlFor="status" value="Status" />
                                <select
                                    id="status"
                                    value={data.status}
                                    onChange={(e) =>
                                        setData('status', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    {statuses.map((s) => (
                                        <option key={s} value={s}>
                                            {s.charAt(0).toUpperCase() +
                                                s.slice(1)}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>

                        <div>
                            <InputLabel
                                htmlFor="prodi_id"
                                value="Program Studi"
                            />
                            <select
                                id="prodi_id"
                                value={data.prodi_id}
                                onChange={(e) =>
                                    setData('prodi_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {prodi.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.nama}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.prodi_id}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <InputLabel
                                htmlFor="foto"
                                value="Ganti Foto (opsional)"
                            />
                            <input
                                id="foto"
                                type="file"
                                accept="image/*"
                                onChange={(e) =>
                                    setData('foto', e.target.files[0])
                                }
                                className="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                            />
                            <InputError message={errors.foto} className="mt-1" />
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>
                                Simpan Perubahan
                            </PrimaryButton>
                            <Link
                                href={route('akademik.mahasiswa.index')}
                                className="text-sm text-gray-600 hover:underline"
                            >
                                Kembali
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
