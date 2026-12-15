import { Link, router } from "@inertiajs/react";
import { Popover, PopoverButton, PopoverPanel } from "@headlessui/react";
import { HiOutlineBell, HiOutlineCheckCircle } from "react-icons/hi2";
import { navigateNotification } from "@/Utils/notificationHelpers";
import NotificationItem from "@/Components/Admin/Notifications/NotificationItem";

export default function TopBarNotifications({ notifications = [] }) {
    const unreadCount = notifications.filter(
        (item) => !item.is_read && !item.read_at
    ).length;

    const handleMarkAllAsRead = () => {
        router.put(
            route("admin.notifications.read-all"),
            {},
            {
                preserveScroll: true,
                showProgress: false,
            }
        );
    };

    const handleDismissFromPopup = (e, notificationId) => {
        e.stopPropagation();
        router.put(
            route("admin.notifications.popup-dismiss", notificationId),
            {},
            { preserveScroll: true }
        );
    };

    const handleClearPopup = () => {
        router.put(
            route("admin.notifications.popup-clear"),
            {},
            {
                preserveScroll: true,
                showProgress: false,
            }
        );
    };

    return (
        <Popover className="flex items-center sm:relative">
            {({ close }) => (
                <>
                    <PopoverButton
                        aria-label={
                            unreadCount > 0
                                ? `Notifications (${unreadCount} unread)`
                                : "Notifications"
                        }
                        title="Notifications"
                        className="admin-topbar-bell relative transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                    >
                        <HiOutlineBell
                            className={`w-4 h-4 transition-colors ${
                                unreadCount > 0
                                    ? "text-[var(--orange-text)]"
                                    : ""
                            }`}
                        />
                        {unreadCount > 0 && (
                            <span className="admin-notif-badge absolute min-w-[16px] h-4 px-1 rounded-full text-[10px] font-bold flex items-center justify-center leading-none">
                                {unreadCount > 9 ? "9+" : unreadCount}
                            </span>
                        )}
                    </PopoverButton>

                    <PopoverPanel
                        transition
                        className="admin-notif-panel absolute left-4 right-4 top-full mt-1.5 mx-auto max-w-md sm:left-auto sm:right-0 sm:mt-2 sm:mx-0 sm:max-w-none sm:w-96 rounded-xl border shadow-2xl overflow-hidden z-50 transition duration-150 ease-out data-[closed]:opacity-0 data-[closed]:scale-95"
                    >
                        <div className="px-4 py-3 border-b border-[var(--border)] flex items-center justify-between gap-2">
                            <span className="text-xs font-semibold text-[var(--text)]">
                                Notifications
                            </span>

                            <div className="flex items-center gap-3">
                                {unreadCount > 0 && (
                                    <button
                                        type="button"
                                        onClick={handleMarkAllAsRead}
                                        className="admin-notif-mark-read inline-flex items-center gap-1 py-1 text-[11px] font-medium transition-colors cursor-pointer"
                                    >
                                        <HiOutlineCheckCircle className="w-3.5 h-3.5" />
                                        Mark all read
                                    </button>
                                )}
                                {notifications.length > 0 && (
                                    <button
                                        type="button"
                                        onClick={handleClearPopup}
                                        className="py-1 text-[11px] font-medium text-[var(--text-muted)] hover:text-[var(--text)] transition-colors cursor-pointer"
                                    >
                                        Clear
                                    </button>
                                )}
                            </div>
                        </div>

                        {notifications.length === 0 ? (
                            <p className="text-xs text-[var(--text-muted)] py-8 text-center">
                                No new notifications.
                            </p>
                        ) : (
                            <div className="max-h-80 overflow-y-auto divide-y divide-[var(--border)]">
                                {notifications.map((item) => (
                                    <NotificationItem
                                        key={item.id}
                                        item={item}
                                        variant="compact"
                                        onSelect={(notif) =>
                                            navigateNotification(notif, close)
                                        }
                                        onAction={handleDismissFromPopup}
                                    />
                                ))}
                            </div>
                        )}

                        <div className="admin-notif-footer px-4 py-2.5 border-t text-center">
                            <Link
                                href={route("admin.notifications.index")}
                                onClick={close}
                                className="text-[11px] font-medium text-[var(--text-muted)] hover:text-[var(--text)] transition-colors"
                            >
                                View all notifications
                            </Link>
                        </div>
                    </PopoverPanel>
                </>
            )}
        </Popover>
    );
}
