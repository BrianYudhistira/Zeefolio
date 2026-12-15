import EmptyState from "@/Components/UI/EmptyState";
import PaginationBar from "@/Components/UI/PaginationBar";
import { formatTimeParts } from "@/Utils/dateHelpers";
import { getLogTypeMeta } from "@/Utils/logHelpers";
import { HiOutlineDocumentText, HiOutlineGlobeAlt } from "react-icons/hi2";

export default function LogsTable({ logs = {} }) {
    const logRows = Array.isArray(logs?.data) ? logs.data : [];
    const paginationLinks = Array.isArray(logs?.links) ? logs.links : [];

    return (
        <div className="admin-card rounded-xl border overflow-hidden">
            <div className="px-5 sm:px-6 py-3.5 border-b border-[var(--border)] flex items-center justify-between gap-2">
                <div className="flex items-center gap-2 min-w-0">
                    <HiOutlineDocumentText className="w-4 h-4 text-[var(--amber)] shrink-0" />
                    <h2 className="text-sm font-semibold text-[var(--text)] truncate">
                        Activity History
                    </h2>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                    {logRows.length > 0 && (
                        <span className="md:hidden text-[10px] font-mono text-[var(--text-muted)] px-1.5 py-0.5 rounded border border-[var(--border)]">
                            Swipe ↔
                        </span>
                    )}
                    <span className="text-[11px] sm:text-xs text-[var(--text-muted)] font-mono tabular-nums">
                        <span className="sm:hidden">
                            {logRows.length > 0
                                ? `${logs.from || 0}–${logs.to || 0} / ${logs.total || 0}`
                                : "0 / 0"}
                        </span>
                        <span className="hidden sm:inline">
                            Showing{" "}
                            {logRows.length > 0
                                ? `${logs.from || 0}–${logs.to || 0}`
                                : "0–0"}{" "}
                            of {logRows.length > 0 ? logs.total || 0 : 0}
                        </span>
                    </span>
                </div>
            </div>

            {logRows.length === 0 ? (
                <div className="p-6">
                    <EmptyState
                        icon={HiOutlineDocumentText}
                        title="No activity found"
                        description="No activity matches your current filters."
                    />
                </div>
            ) : (
                <>
                    <div className="admin-scroll-strip overflow-x-auto pb-1.5">
                        <table className="w-full min-w-[680px] text-left border-collapse">
                            <thead>
                                <tr className="admin-table-head border-b text-[11px] font-mono uppercase">
                                    <th className="py-3 px-4 sm:py-3.5 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                        Time
                                    </th>
                                    <th className="py-3 px-4 sm:py-3.5 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                        User
                                    </th>
                                    <th className="py-3 px-4 sm:py-3.5 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                        Section / Type
                                    </th>
                                    <th className="py-3 px-4 sm:py-3.5 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                        Activity
                                    </th>
                                    <th className="py-3 px-4 sm:py-3.5 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                        Location & IP
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[var(--border)] text-xs">
                                {logRows.map((log) => {
                                    const typeMeta = getLogTypeMeta(log.type);
                                    const TypeIcon = typeMeta.icon;
                                    const timeParts = formatTimeParts(
                                        log.created_at
                                    );

                                    return (
                                        <tr
                                            key={log.id}
                                            className="hover:bg-[color-mix(in_srgb,var(--surface-elevated)_45%,transparent)] transition-colors align-top"
                                        >
                                            <td
                                                className="py-3.5 px-4 sm:py-4 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 font-mono tabular-nums whitespace-nowrap"
                                                title={
                                                    timeParts
                                                        ? `${timeParts.date}, ${timeParts.time}`
                                                        : undefined
                                                }
                                            >
                                                {timeParts ? (
                                                    <div>
                                                        <div className="text-[11px] font-medium text-[var(--text)]">
                                                            {timeParts.date}
                                                        </div>
                                                        <div className="text-[11px] text-[var(--text-muted)] mt-0.5">
                                                            {timeParts.time}
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <span className="text-[11px] text-[var(--text-muted)]">
                                                        -
                                                    </span>
                                                )}
                                            </td>

                                            <td className="py-3.5 px-4 sm:py-4 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                                <div className="flex items-center gap-2">
                                                    <span className="px-1.5 py-0.5 rounded bg-[var(--surface-elevated)] border border-[var(--border-strong)] font-mono text-[10px] text-[var(--text)] tabular-nums">
                                                        ID: {log.user_id ?? "-"}
                                                    </span>
                                                    <div className="min-w-0">
                                                        <p className="font-medium text-[var(--text)] truncate">
                                                            {log.user?.name ||
                                                                (log.user_id
                                                                    ? `Deleted User #${log.user_id}`
                                                                    : "Guest / System")}
                                                        </p>
                                                        {log.user?.email && (
                                                            <p className="text-[11px] text-[var(--text-muted)] truncate">
                                                                {log.user.email}
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="py-3.5 px-4 sm:py-4 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap">
                                                <div className="flex items-center gap-1.5">
                                                    <span className="px-2 py-0.5 rounded-md bg-[var(--surface-elevated)] border border-[var(--border-strong)] text-[var(--text)] font-medium text-[11px]">
                                                        {log.module || "System"}
                                                    </span>
                                                    <span
                                                        className={`inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-mono uppercase ${typeMeta.badge}`}
                                                    >
                                                        <TypeIcon className="w-3 h-3" />
                                                        {typeMeta.label}
                                                    </span>
                                                </div>
                                            </td>

                                            <td className="py-3.5 px-4 sm:py-4 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 text-[var(--text)] min-w-[220px] max-w-md">
                                                <p className="leading-relaxed break-words">
                                                    {log.message}
                                                </p>
                                                {log.user_agent && (
                                                    <p
                                                        className="text-[10px] text-[var(--text-muted)] truncate max-w-xs mt-0.5"
                                                        title={log.user_agent}
                                                    >
                                                        {log.user_agent}
                                                    </p>
                                                )}
                                            </td>

                                            <td className="py-3.5 px-4 sm:py-4 sm:px-5 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6 whitespace-nowrap text-[var(--text-muted)] font-mono text-[11px] tabular-nums">
                                                <div>
                                                    {log.ip_address || "-"}
                                                </div>
                                                <div className="text-[10px] text-[var(--text-muted)] flex items-center gap-1 mt-0.5 font-sans">
                                                    <HiOutlineGlobeAlt className="w-3 h-3" />
                                                    <span>
                                                        {log.location ||
                                                            "Unknown"}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    <PaginationBar links={paginationLinks} />
                </>
            )}
        </div>
    );
}
