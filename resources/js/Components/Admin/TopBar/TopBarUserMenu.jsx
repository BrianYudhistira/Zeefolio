import { Link } from "@inertiajs/react";
import { Menu, MenuButton, MenuItem, MenuItems } from "@headlessui/react";
import {
    HiOutlineArrowLeftOnRectangle,
    HiOutlineChevronDown,
    HiOutlineShieldCheck,
    HiOutlineUserCircle,
} from "react-icons/hi2";
import { getRoleConfig } from "@/Utils/roleHelpers";

export default function TopBarUserMenu({ user, onLogout }) {
    if (!user) return null;

    const primaryRole = user?.role_names?.[0] || user?.role;
    const roleMeta = getRoleConfig(primaryRole);

    return (
        <Menu as="div" className="relative flex items-center">
            {({ open }) => (
                <>
                    <MenuButton
                        data-open={open ? "true" : undefined}
                        aria-label={`Account menu (${user.name})`}
                        title={user.name}
                        className="admin-topbar-user-btn inline-flex items-center justify-center sm:justify-start gap-2 h-9 w-9 sm:h-8 sm:w-auto p-0 sm:pl-1 sm:pr-2 rounded-full transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                    >
                        {user.photo_url ? (
                            <img
                                src={user.photo_url}
                                alt={user.name}
                                className="w-6 h-6 rounded-full object-cover border border-[var(--border-strong)] shrink-0"
                            />
                        ) : (
                            <span className="w-6 h-6 rounded-full bg-[var(--surface-elevated)] border border-[var(--border-strong)] flex items-center justify-center shrink-0">
                                <HiOutlineUserCircle className="w-4 h-4 text-[var(--text-muted)]" />
                            </span>
                        )}
                        <span className="hidden md:inline text-xs font-medium text-[var(--text)] max-w-[110px] truncate">
                            {user.name}
                        </span>
                        <HiOutlineChevronDown
                            className={`hidden sm:block w-3.5 h-3.5 text-[var(--text-muted)] transition-transform ${
                                open ? "rotate-180" : ""
                            }`}
                        />
                    </MenuButton>

                    <MenuItems
                        transition
                        className="admin-topbar-user-panel absolute right-0 top-full mt-2 w-64 rounded-xl shadow-2xl overflow-hidden z-50 focus:outline-none transition duration-150 ease-out data-[closed]:opacity-0 data-[closed]:scale-95"
                    >
                        <div className="px-3.5 py-3 border-b border-[var(--border)]">
                            <div className="flex items-center justify-between gap-2">
                                <p className="text-xs font-semibold text-[var(--text)] truncate">
                                    {user.name}
                                </p>
                                {roleMeta && (
                                    <span
                                        title={roleMeta.label}
                                        data-role={primaryRole}
                                        className={`admin-role-badge inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium border shrink-0 ${roleMeta.badgeClass}`}
                                    >
                                        <HiOutlineShieldCheck className="w-3 h-3" />
                                        <span>{roleMeta.label}</span>
                                    </span>
                                )}
                            </div>
                            <p className="text-[11px] text-[var(--text-muted)] truncate mt-0.5">
                                {user.email}
                            </p>
                        </div>

                        <div className="py-1">
                            <MenuItem>
                                <Link
                                    href={route("admin.account.index")}
                                    className={`admin-topbar-user-item flex items-center gap-2.5 px-3.5 py-2 text-xs transition-colors data-[focus]:bg-[color-mix(in_srgb,var(--text)_5%,transparent)] ${
                                        route().current("admin.account.*")
                                            ? "font-medium text-[var(--text)]"
                                            : "text-[var(--text-muted)]"
                                    }`}
                                >
                                    <HiOutlineUserCircle className="w-4 h-4 shrink-0" />
                                    <span>Account Settings</span>
                                </Link>
                            </MenuItem>
                            <div className="my-1 border-t border-[var(--border)]" />
                            <MenuItem>
                                <button
                                    type="button"
                                    onClick={() => onLogout?.()}
                                    className="admin-topbar-user-logout w-full flex items-center gap-2.5 px-3.5 py-2 text-xs transition-colors cursor-pointer text-left data-[focus]:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)]"
                                >
                                    <HiOutlineArrowLeftOnRectangle className="w-4 h-4 shrink-0" />
                                    <span>Logout</span>
                                </button>
                            </MenuItem>
                        </div>
                    </MenuItems>
                </>
            )}
        </Menu>
    );
}
