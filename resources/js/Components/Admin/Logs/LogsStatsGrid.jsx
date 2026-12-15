export default function LogsStatsGrid({
    stats = {},
    typeFilter = "all",
    onSelectType,
}) {
    const items = [
        {
            filterType: "all",
            label: "Total",
            value: stats.total ?? 0,
            accent: "var(--orange)",
        },
        {
            filterType: "admin",
            label: "Admin",
            value: stats.admin ?? 0,
            accent: "var(--indigo)",
        },
        {
            filterType: "info",
            label: "Normal",
            value: stats.info ?? 0,
            accent: "var(--emerald)",
        },
        {
            filterType: "warning",
            label: "Warnings",
            value: stats.warning ?? 0,
            accent: "var(--amber)",
        },
        {
            filterType: "error",
            label: "Errors",
            value: stats.error ?? 0,
            accent: "var(--danger)",
        },
    ];

    return (
        <div className="grid grid-cols-2 sm:grid-cols-5 gap-2.5 sm:gap-3">
            {items.map((stat, idx) => {
                const isActive = typeFilter === stat.filterType;
                return (
                    <button
                        key={stat.label}
                        type="button"
                        onClick={() => onSelectType?.(stat.filterType)}
                        data-active={isActive ? "true" : "false"}
                        aria-pressed={isActive}
                        title={
                            stat.filterType === "all"
                                ? "Show all activity logs"
                                : `Filter by ${stat.label}`
                        }
                        style={{ "--accent": stat.accent }}
                        className={`admin-stat-card rounded-xl border p-3.5 sm:p-4 text-left w-full cursor-pointer active:scale-[0.99] ${
                            idx === 0 ? "col-span-2 sm:col-span-1" : ""
                        }`}
                    >
                        <p className="text-[11px] font-mono uppercase tracking-wider text-[var(--text-muted)] flex items-center gap-1.5">
                            <span
                                className="w-1.5 h-1.5 rounded-full shrink-0"
                                style={{ backgroundColor: stat.accent }}
                            />
                            <span>{stat.label}</span>
                        </p>
                        <p className="text-xl sm:text-2xl font-bold text-[var(--text)] mt-1 tabular-nums">
                            {stat.value}
                        </p>
                    </button>
                );
            })}
        </div>
    );
}
