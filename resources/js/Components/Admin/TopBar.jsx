import { HiBars3 } from "react-icons/hi2";
import TopBarThemeToggle from "@/Components/Admin/TopBar/TopBarThemeToggle";
import TopBarNotifications from "@/Components/Admin/TopBar/TopBarNotifications";
import TopBarUserMenu from "@/Components/Admin/TopBar/TopBarUserMenu";

export default function TopBar({
    title = "Dashboard",
    notifications = [],
    user = null,
    theme = "dark",
    onToggleTheme = null,
    onLogout = null,
    onOpenSidebar,
}) {
    return (
        <header className="admin-topbar mt-2 md:mt-0 sticky top-0 z-20 h-14 backdrop-blur-md border-b px-4 sm:px-6 lg:px-8 flex items-center">
            <div className="admin-topbar-inner w-full flex items-center justify-between gap-3 sm:gap-4">
                <div className="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                    <button
                        type="button"
                        onClick={onOpenSidebar}
                        className="admin-topbar-btn lg:hidden w-9 h-9 inline-flex items-center justify-center rounded-lg border transition-colors shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                        aria-label="Open Sidebar"
                    >
                        <HiBars3 className="w-5 h-5" />
                    </button>

                    <h1 className="admin-topbar-title text-sm sm:text-base font-semibold truncate">
                        {title}
                    </h1>
                </div>

                <div className="flex items-center gap-2 shrink-0">
                    <TopBarThemeToggle
                        theme={theme}
                        onToggleTheme={onToggleTheme}
                    />
                    <TopBarNotifications notifications={notifications} />
                    <TopBarUserMenu user={user} onLogout={onLogout} />
                </div>
            </div>
        </header>
    );
}
