export type User = {
    id: number;
    name: string | null;
    phone: string;
};

export type Auth = {
    user: User | null;
};

export type TenantSummary = {
    id: number;
    name: string;
    slug: string;
};
