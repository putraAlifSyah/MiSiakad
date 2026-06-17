import { usePage } from '@inertiajs/react';

export default function FlashMessage() {
    const { flash } = usePage().props;

    if (!flash?.success && !flash?.error) {
        return null;
    }

    return (
        <>
            {flash.success && (
                <div className="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {flash.success}
                </div>
            )}
            {flash.error && (
                <div className="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    {flash.error}
                </div>
            )}
        </>
    );
}
