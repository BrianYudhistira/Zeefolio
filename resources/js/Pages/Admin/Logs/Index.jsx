import { useEffect, useState } from "react";
import { Head, router } from "@inertiajs/react";
import AdminLayout from "@/Layouts/AdminLayout";
import LogsStatsGrid from "@/Components/Admin/Logs/LogsStatsGrid";
import LogsFilterBar from "@/Components/Admin/Logs/LogsFilterBar";
import LogsTable from "@/Components/Admin/Logs/LogsTable";
import { useDebouncedCallback } from "@/Hooks/useDebouncedCallback";

export default function LogsIndex({
    logs = {},
    modules = [],
    stats = {},
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || "");
    const [moduleFilter, setModuleFilter] = useState(filters.module || "all");
    const [typeFilter, setTypeFilter] = useState(filters.type || "all");

    useEffect(() => {
        setSearch(filters.search || "");
        setModuleFilter(filters.module || "all");
        setTypeFilter(filters.type || "all");
    }, [filters.search, filters.module, filters.type]);

    const applyFilters = (nextParams = {}) => {
        const query = {
            search: nextParams.search !== undefined ? nextParams.search : search,
            module:
                nextParams.module !== undefined
                    ? nextParams.module
                    : moduleFilter,
            type: nextParams.type !== undefined ? nextParams.type : typeFilter,
        };

        Object.keys(query).forEach((key) => {
            if (!query[key] || query[key] === "all") {
                delete query[key];
            }
        });

        router.get(route("admin.logs.index"), query, {
            only: ["logs", "filters"],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const { run: debouncedApplySearch, cancel: cancelSearchDebounce } =
        useDebouncedCallback((value) => {
            applyFilters({ search: value });
        }, 300);

    const handleSearchChange = (value) => {
        setSearch(value);
        if (value === "") {
            cancelSearchDebounce();
            applyFilters({ search: "" });
            return;
        }
        debouncedApplySearch(value);
    };

    const handleModuleChange = (val) => {
        cancelSearchDebounce();
        setModuleFilter(val);
        applyFilters({ module: val });
    };

    const handleTypeChange = (val) => {
        cancelSearchDebounce();
        setTypeFilter(val);
        applyFilters({ type: val });
    };

    const handleStatFilterClick = (targetType) => {
        cancelSearchDebounce();
        const nextType =
            targetType === "all"
                ? "all"
                : typeFilter === targetType
                  ? "all"
                  : targetType;
        if (nextType === typeFilter) return;
        setTypeFilter(nextType);
        applyFilters({ type: nextType });
    };

    return (
        <>
            <Head title="Activity Logs" />

            <div className="space-y-5">
                <LogsStatsGrid
                    stats={stats}
                    typeFilter={typeFilter}
                    onSelectType={handleStatFilterClick}
                />

                <LogsFilterBar
                    search={search}
                    moduleFilter={moduleFilter}
                    typeFilter={typeFilter}
                    modules={modules}
                    onSearchChange={handleSearchChange}
                    onModuleChange={handleModuleChange}
                    onTypeChange={handleTypeChange}
                />

                <LogsTable logs={logs} />
            </div>
        </>
    );
}

LogsIndex.layout = (page) => (
    <AdminLayout title="Activity Logs">{page}</AdminLayout>
);
