import {
    NOTIFICATION_TONE_STYLES,
    getNotificationTone,
} from "@/Utils/notificationHelpers";
import { formatDateTime, formatShortTime } from "@/Utils/dateHelpers";
import {
    HiOutlinePlusCircle,
    HiOutlineTrash,
    HiXMark,
} from "react-icons/hi2";

export default function NotificationItem({
    item,
    variant = "compact",
    disabled = false,
    onSelect,
    onAction,
}) {
    const isRead = Boolean(item.is_read || item.read_at);
    const tone = getNotificationTone(item.message);
    const Icon = tone === "delete" ? HiOutlineTrash : HiOutlinePlusCircle;
    const isCard = variant === "card";

    const containerClass = isCard
        ? "admin-card admin-item-card admin-notif-item rounded-xl border px-4 sm:px-5 py-3.5 flex items-start gap-2.5"
        : "admin-notif-item px-4 py-3 flex items-start gap-2.5";

    const timestampText = isCard
        ? formatDateTime(item.created_at)
        : formatShortTime(item.created_at);

    return (
        <div
            data-unread={!isRead ? "true" : "false"}
            className={containerClass}
        >
            <button
                type="button"
                onClick={() => onSelect?.(item)}
                className={`flex items-start ${
                    isCard ? "gap-3 rounded-md" : "gap-2.5 rounded"
                } min-w-0 flex-1 text-left cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]`}
            >
                <Icon
                    aria-hidden="true"
                    className={`w-4 h-4 mt-0.5 shrink-0 ${NOTIFICATION_TONE_STYLES[tone]}`}
                />

                <div className="min-w-0 flex-1">
                    <div
                        className={`flex items-center ${
                            isCard ? "gap-2" : "gap-1.5"
                        }`}
                    >
                        {!isRead && (
                            <>
                                <span
                                    aria-hidden="true"
                                    className="w-1.5 h-1.5 rounded-full bg-[var(--orange)] shrink-0"
                                />
                                {isCard && (
                                    <span className="sr-only">
                                        Unread notification:
                                    </span>
                                )}
                            </>
                        )}
                        <p
                            className={`${
                                isCard ? "text-xs sm:text-sm" : "text-xs"
                            } leading-snug ${
                                isRead
                                    ? "text-[var(--text-muted)]"
                                    : "text-[var(--text)] font-medium"
                            }`}
                        >
                            {item.message}
                        </p>
                    </div>

                    <div
                        className={`flex items-center ${
                            isCard
                                ? "flex-wrap gap-2 mt-1.5"
                                : "gap-1.5 mt-1 truncate"
                        } text-[11px] text-[var(--text-muted)]`}
                    >
                        {item.module && (
                            <span className="admin-notif-module-pill px-1.5 py-0.5 rounded text-[10px] font-medium">
                                {item.module}
                            </span>
                        )}
                        <span className={isCard ? undefined : "truncate"}>
                            {item.user?.name || "System"}
                        </span>
                        <span>•</span>
                        <span className={isCard ? "font-mono" : undefined}>
                            {timestampText}
                        </span>
                    </div>
                </div>
            </button>

            {onAction && (
                <button
                    type="button"
                    disabled={disabled}
                    onClick={(e) => onAction(e, item.id)}
                    aria-label={
                        isCard
                            ? "Delete notification"
                            : "Hide notification from popup"
                    }
                    title={isCard ? "Delete notification" : "Hide from popup"}
                    className={
                        isCard
                            ? "admin-icon-btn inline-flex items-center justify-center shrink-0 text-[var(--text-muted)] hover:text-[var(--danger)] hover:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)] transition-colors cursor-pointer disabled:opacity-45"
                            : "p-1.5 rounded text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[color-mix(in_srgb,var(--text)_8%,transparent)] transition-colors shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                    }
                >
                    {isCard ? (
                        <HiOutlineTrash className="w-4 h-4" />
                    ) : (
                        <HiXMark className="w-3.5 h-3.5" />
                    )}
                </button>
            )}
        </div>
    );
}
