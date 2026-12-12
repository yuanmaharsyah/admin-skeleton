import { AdminLayout } from '@admin-core/layouts/AdminLayout';
import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { logout } from '@/routes';
import { index as downloads } from '@/routes/account/downloads';
import { edit as editPassword } from '@/routes/account/password';
import { edit as editProfile } from '@/routes/account/profile';

/** The core shell with this project's routes for the user links. */
export default function ProjectAdminLayout({
    children,
}: {
    children: ReactNode;
}) {
    const { open_work } = usePage().props;

    return (
        <AdminLayout
            work={open_work}
            links={{
                profile: editProfile(),
                changePassword: editPassword(),
                logout: logout(),
                downloads: downloads(),
            }}
        >
            {children}
        </AdminLayout>
    );
}
