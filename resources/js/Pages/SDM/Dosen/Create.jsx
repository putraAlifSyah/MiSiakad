import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Create({ prodi, jabatanOptions }) {
    const { data, setData, post, processing, errors } = useForm({
        nama: '',
        email: '',
        nidn: '',
        prodi_id: prodi[0]?.id ?? '',
        jabatan: '',
        golongan: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('sdm.dosen.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Dosen Baru
                </h2>
            }
        >
            <Head title="Dosen Baru" />

            <div className="py-8">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        <p className="rounded-md bg-blue-50 p-3 text-sm text-blue-700">
                            Akun dosen dibuat otomatis. Password awal:{' '}
                            <strong>password</strong>.
                        </p>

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

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                            <div>
                                <InputLabel htmlFor="nidn" value="NIDN" />
                                <TextInput
                                    id="nidn"
                                    className="mt-1 block w-full"
                                    value={data.nidn}
                                    onChange={(e) =>
                                        setData('nidn', e.target.value)
                                    }
                                    required
                                />
                                <InputError
                                    message={errors.nidn}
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

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel
                                    htmlFor="jabatan"
                                    value="Jabatan Fungsional"
                                />
                                <select
                                    id="jabatan"
                                    value={data.jabatan}
                                    onChange={(e) =>
                                        setData('jabatan', e.target.value)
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
                                <InputError
                                    message={errors.jabatan}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <InputLabel
                                    htmlFor="golongan"
                                    value="Golongan (opsional)"
                                />
                                <TextInput
                                    id="golongan"
                                    className="mt-1 block w-full"
                                    value={data.golongan}
                                    onChange={(e) =>
                                        setData('golongan', e.target.value)
                                    }
                                    placeholder="mis. III/b"
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={processing}>
                                Simpan
                            </PrimaryButton>
                            <Link
                                href={route('sdm.dosen.index')}
                                className="text-sm text-gray-600 hover:underline"
                            >
                                Batal
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
