export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    role: 'super_admin' | 'operator';
    device_fingerprint?: string | null;
}

export interface ModuleItem {
    slug: string;
    label: string;
    summary: string;
    status: 'active' | 'planned' | 'hidden';
    menu: boolean;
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
    };
    app: AppContext;
};
