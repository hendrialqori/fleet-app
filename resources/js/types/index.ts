import { LucideIcon } from 'lucide-react';
import type { NotificationFeed } from './notification';

// Dikirim App\Http\Middleware\HandleInertiaRequests; keduanya null untuk tamu
export interface Auth {
    user: AuthUser | null;
    // Daftar permission user, contoh ["driver:create", "driver:read"]
    permissions: string[] | null;
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    // Kunci publik VAPID untuk notifikasi browser; null bila Web Push belum diatur atau tamu
    push: { public_key: string | null };
    // Menu lonceng; null untuk tamu
    notifications: NotificationFeed | null;
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}
