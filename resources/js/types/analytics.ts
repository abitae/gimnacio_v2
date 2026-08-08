export type ReportColumn = {
    key: string;
    label: string;
};

export type ReportFilters = {
    from: string | null;
    to: string | null;
};

export type ReportListItem = {
    key: string;
    title: string;
    href: string;
};

export type AnalyticsReportProps = {
    reportKey: string;
    title: string;
    summary: Record<string, string | number>;
    rows: Array<Record<string, string | number>>;
    columns: ReportColumn[];
    filters: ReportFilters;
    exportUrl: string;
};
