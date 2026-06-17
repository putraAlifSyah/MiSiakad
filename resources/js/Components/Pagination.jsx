import { Link } from '@inertiajs/react';

export default function Pagination({ links }) {
    if (!links || links.length <= 3) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-1 border-t border-gray-100 p-4">
            {links.map((link, i) => (
                <Link
                    key={i}
                    href={link.url || '#'}
                    className={
                        'rounded px-3 py-1 text-sm ' +
                        (link.active
                            ? 'bg-indigo-600 text-white'
                            : 'text-gray-600 hover:bg-gray-100') +
                        (!link.url ? ' pointer-events-none opacity-50' : '')
                    }
                    dangerouslySetInnerHTML={{ __html: link.label }}
                />
            ))}
        </div>
    );
}
