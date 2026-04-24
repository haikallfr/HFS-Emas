export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    role: 'super_admin' | 'operator' | 'owner' | 'director' | 'finance' | 'site_admin' | 'supervisor';
    site_id?: number | null;
    device_fingerprint?: string | null;
}

export interface ModuleItem {
    slug: string;
    label: string;
    summary: string;
    status: 'active' | 'planned' | 'hidden';
    menu: boolean;
    route_name?: string | null;
    icon:
        | 'grid'
        | 'layers'
        | 'activity'
        | 'archive'
        | 'shield'
        | 'bar-chart'
        | 'folder'
        | 'settings';
    planned_features?: string[];
}

export interface AppContext {
    name: string;
    short_name: string;
    tagline: string;
    location: string;
    modules: ModuleItem[];
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User | null;
    };
    flash: {
        status?: string | null;
        error?: string | null;
    };
    app: AppContext;
};
