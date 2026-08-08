export type AdminHubItem = {
    title: string;
    href: string;
    icon: string;
    enabled?: boolean;
};

export type AdminHubSection = {
    title: string;
    items: AdminHubItem[];
};
