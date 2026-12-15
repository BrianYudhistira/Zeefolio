import SearchInput from "@/Components/UI/SearchInput";
import { HiOutlineFunnel } from "react-icons/hi2";

export default function LogsFilterBar({
    search,
    moduleFilter,
    typeFilter,
    modules = [],
    onSearchChange,
    onModuleChange,
    onTypeChange,
}) {
    return (
        <div className="admin-card rounded-xl border p-4 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
            <div className="flex-1">
                <SearchInput
                    value={search}
                    onChange={onSearchChange}
                    placeholder="Search activity, user, location, or section..."
                />
            </div>

            <div className="flex items-center gap-2.5">
                <div className="relative flex-1 sm:flex-initial">
                    <HiOutlineFunnel className="w-3.5 h-3.5 text-[var(--indigo)] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <select
                        aria-label="Filter by section"
                        value={moduleFilter}
                        onChange={(e) => onModuleChange?.(e.target.value)}
                        className="admin-input w-full sm:w-40 pl-8 pr-7 py-2.5 sm:py-2 rounded-lg border text-xs focus:outline-none"
                    >
                        <option value="all">All Sections</option>
                        {modules.map((mod) => (
                            <option key={mod} value={mod}>
                                {mod}
                            </option>
                        ))}
                    </select>
                </div>

                <select
                    aria-label="Filter by type"
                    value={typeFilter}
                    onChange={(e) => onTypeChange?.(e.target.value)}
                    className="admin-input flex-1 sm:flex-initial sm:w-40 px-3 py-2.5 sm:py-2 rounded-lg border text-xs focus:outline-none"
                >
                    <option value="all">All Types</option>
                    <option value="admin">Admin</option>
                    <option value="info">Normal</option>
                    <option value="warning">Warning</option>
                    <option value="error">Error</option>
                </select>
            </div>
        </div>
    );
}
