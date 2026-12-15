import { useEffect, useState } from "react";
import { Head, router } from "@inertiajs/react";
import AdminLayout from "@/Layouts/AdminLayout";
import EmptyState from "@/Components/UI/EmptyState";
import PaginationBar from "@/Components/UI/PaginationBar";
import ConfirmDeleteModal from "@/Components/UI/ConfirmDeleteModal";
import PillTabs from "@/Components/UI/PillTabs";
import NotificationItem from "@/Components/Admin/Notifications/NotificationItem";
import { navigateNotification } from "@/Utils/notificationHelpers";
import { ADMIN_EVENTS } from "@/Utils/adminEvents";
import { useConfirmDelete } from "@/Hooks/useConfirmDelete";
import { useDebouncedCallback } from "@/Hooks/useDebouncedCallback";
import { HiOutlineTrash } from "react-icons/hi2";

const FILTER_TABS = [
    { value: "all", label: "All" },
    { value: "unread", label: "Unread" },
    { value: "read", label: "Read" },
];

export default function NotificationsIndex({
    notificationsList = {},
    stats = {},
    filter = "all",
}) {
    const [deletingId, setDeletingId] = useState(null);
    const {
        target: clearTarget,
        deleting: clearingAll,
        requestDelete: openClearModal,
        cancelDelete: closeClearModal,
        confirmDelete: runClearAll,
    } = useConfirmDelete();

    const { run: debouncedReload } = useDebouncedCallback(() => {
        router.reload({
            only: ["notificationsList", "stats"],
            preserveState: true,
            preserveScroll: true,
            showProgress: false,
        });
    }, 400);

    const rows = Array.isArray(notificationsList?.data)
        ? notificationsList.data
        : [];
    const paginationLinks = Array.isArray(notificationsList?.links)
        ? notificationsList.links
        : [];

    useEffect(() => {
        window.addEventListener(ADMIN_EVENTS.SSE_NOTIFICATION, debouncedReload);
        return () => {
            window.removeEventListener(
                ADMIN_EVENTS.SSE_NOTIFICATION,
                debouncedReload
            );
        };
    }, [debouncedReload]);

    const handleFilterChange = (nextFilter) => {
        const query = nextFilter === "all" ? {} : { filter: nextFilter };
        router.get(route("admin.notifications.index"), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleDeleteOne = (e, id) => {
        e.stopPropagation();
        if (deletingId === id) return;
        setDeletingId(id);
        router.delete(route("admin.notifications.destroy", id), {
            preserveScroll: true,
            onFinish: () => setDeletingId(null),
        });
    };

    return (
        <>
            <Head title="Notifications" />

            <div className="space-y-5">
                {/* Filter Tabs & Safe Toolbar Action */}
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <PillTabs
                        ariaLabel="Notification filter"
                        tabs={FILTER_TABS}
                        value={filter}
                        onChange={handleFilterChange}
                        className="grid grid-cols-3 sm:inline-flex rounded-lg w-full sm:w-auto"
                        buttonClassName="px-3.5 py-2 sm:py-1.5 rounded-md justify-center"
                    />

                    {(stats.total ?? 0) > 0 && (
                        <div className="flex items-center justify-between sm:justify-end gap-2">
                            <span className="sm:hidden text-xs text-[var(--text-muted)]">
                                {stats.total}{" "}
                                {stats.total === 1
                                    ? "notification"
                                    : "notifications"}
                            </span>
                            <button
                                type="button"
                                onClick={() => openClearModal(true)}
                                disabled={clearingAll}
                                className="admin-btn-danger admin-btn-sm inline-flex items-center justify-center font-medium transition-colors cursor-pointer shrink-0 disabled:opacity-50"
                            >
                                <HiOutlineTrash className="w-3.5 h-3.5 shrink-0" />
                                <span>Delete All</span>
                            </button>
                        </div>
                    )}
                </div>

                {/* Notifications List */}
                {rows.length === 0 ? (
                    <div className="admin-card rounded-xl border p-6">
                        <EmptyState message="You have no notifications in this view." />
                    </div>
                ) : (
                    <div className="space-y-3">
                        <div className="space-y-2.5">
                            {rows.map((item) => (
                                <NotificationItem
                                    key={item.id}
                                    item={item}
                                    variant="card"
                                    disabled={deletingId === item.id}
                                    onSelect={(notif) =>
                                        navigateNotification(notif)
                                    }
                                    onAction={handleDeleteOne}
                                />
                            ))}
                        </div>

                        <PaginationBar links={paginationLinks} standalone />
                    </div>
                )}
            </div>

            <ConfirmDeleteModal
                open={Boolean(clearTarget)}
                title="Delete All Notifications"
                description="Are you sure you want to delete all notifications? This action cannot be undone."
                confirmLabel="Delete All"
                processing={clearingAll}
                onClose={closeClearModal}
                onConfirm={() => runClearAll(route("admin.notifications.clear"))}
            />
        </>
    );
}

NotificationsIndex.layout = (page) => (
    <AdminLayout title="Notifications">{page}</AdminLayout>
);
