import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';

export default function Edit({ user, roles }) {
    const { flash } = usePage().props;

    const form = useForm({
        name: user.name,
        email: user.email,
        role_id: user.role_id ?? '',
        is_active: !!user.is_active,
    });

    const pwForm = useForm({
        password: '',
        password_confirmation: '',
    });

    const submit = (e) => {
        e.preventDefault();
        form.put(route('admin.users.update', user.id));
    };

    const submitPassword = (e) => {
        e.preventDefault();
        pwForm.put(route('admin.users.reset-password', user.id), {
            onSuccess: () => pwForm.reset(),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Edit Pengguna
                </h2>
            }
        >
            <Head title="Edit Pengguna" />

            <div className="py-8">
                <div className="mx-auto max-w-2xl space-y-6 sm:px-6 lg:px-8">
                    {flash?.success && (
                        <div className="rounded-md bg-green-50 p-4 text-sm text-green-700">
                            {flash.success}
                        </div>
                    )}

                    <form
                        onSubmit={submit}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        <div>
                            <InputLabel htmlFor="name" value="Nama" />
                            <TextInput
                                id="name"
                                className="mt-1 block w-full"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={form.errors.name}
                                className="mt-1"
                            />
                        </div>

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
                            <InputLabel htmlFor="role_id" value="Role" />
                            <select
                                id="role_id"
                                value={form.data.role_id}
                                onChange={(e) =>
                                    form.setData('role_id', e.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {roles.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={form.errors.role_id}
                                className="mt-1"
                            />
                        </div>

                        <label className="flex items-center gap-2">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) =>
                                    form.setData('is_active', e.target.checked)
                                }
                                className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            <span className="text-sm text-gray-700">
                                Akun aktif
                            </span>
                        </label>

                        <div className="flex items-center gap-3">
                            <PrimaryButton disabled={form.processing}>
                                Simpan Perubahan
                            </PrimaryButton>
                            <Link
                                href={route('admin.users.index')}
                                className="text-sm text-gray-600 hover:underline"
                            >
                                Kembali
                            </Link>
                        </div>
                    </form>

                    <form
                        onSubmit={submitPassword}
                        className="space-y-5 bg-white p-6 shadow-sm sm:rounded-lg"
                    >
                        <h3 className="text-base font-semibold text-gray-800">
                            Reset Password
                        </h3>
                        <div>
                            <InputLabel
                                htmlFor="password"
                                value="Password Baru"
                            />
                            <TextInput
                                id="password"
                                type="password"
                                className="mt-1 block w-full"
                                value={pwForm.data.password}
                                onChange={(e) =>
                                    pwForm.setData('password', e.target.value)
                                }
                                required
                            />
                            <InputError
                                message={pwForm.errors.password}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <InputLabel
                                htmlFor="password_confirmation"
                                value="Konfirmasi Password"
                            />
                            <TextInput
                                id="password_confirmation"
                                type="password"
                                className="mt-1 block w-full"
                                value={pwForm.data.password_confirmation}
                                onChange={(e) =>
                                    pwForm.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                        </div>
                        <SecondaryButton
                            type="submit"
                            disabled={pwForm.processing}
                        >
                            Reset Password
                        </SecondaryButton>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
