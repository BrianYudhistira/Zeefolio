import {
    HiOutlineKey,
    HiOutlinePencilSquare,
    HiOutlinePlus,
    HiOutlineShieldCheck,
    HiOutlineTrash,
    HiOutlineUsers,
} from "react-icons/hi2";
import { getRoleConfig } from "@/Utils/roleHelpers";

export default function RoleListPanel({
    roles = [],
    permissionsCount = 0,
    selectedRole,
    onSelectRole,
    onOpenCreateRole,
    onOpenEditRole,
    onDeleteRole,
}) {
    return (
        <div className="lg:col-span-4 admin-card rounded-xl border overflow-hidden">
            <div className="p-4 border-b border-[var(--border)] flex items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                    <HiOutlineShieldCheck className="w-4 h-4 text-[var(--amber)]" />
                    <h3 className="text-xs sm:text-sm font-semibold text-[var(--text)]">
                        Roles ({roles.length})
                    </h3>
                </div>
                <button
                    type="button"
                    onClick={onOpenCreateRole}
                    className="admin-btn-primary admin-btn-sm hidden sm:inline-flex items-center justify-center transition-colors cursor-pointer shrink-0"
                >
                    <HiOutlinePlus className="w-3.5 h-3.5 shrink-0" />
                    <span>New Role</span>
                </button>
            </div>

            <div className="divide-y divide-[var(--border)]">
                {roles.map((role) => {
                    const isSelected = selectedRole?.id === role.id;
                    const roleCfg = getRoleConfig(role.name, roles);

                    return (
                        <div
                            key={role.id}
                            className={`p-3.5 sm:p-4 transition-colors ${
                                isSelected
                                    ? "bg-[var(--surface-elevated)]"
                                    : "hover:bg-[color-mix(in_srgb,var(--surface-elevated)_45%,transparent)]"
                            }`}
                        >
                            <div className="flex items-start justify-between gap-2">
                                <button
                                    type="button"
                                    onClick={() => onSelectRole?.(role)}
                                    aria-current={
                                        isSelected ? "true" : undefined
                                    }
                                    className="flex-1 min-w-0 text-left cursor-pointer rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                                >
                                    <div className="space-y-1 min-w-0">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <span
                                                className={`px-2 py-0.5 rounded border text-[11px] font-medium ${roleCfg.badgeClass}`}
                                            >
                                                {roleCfg.label}
                                            </span>
                                            <span className="text-[11px] font-mono text-[var(--text-muted)]">
                                                {role.name}
                                            </span>
                                            {role.is_system ? (
                                                <span className="px-1.5 py-0.5 rounded bg-[var(--bg)] border border-[var(--border)] text-[10px] text-[var(--text-muted)]">
                                                    System
                                                </span>
                                            ) : (
                                                <span className="px-1.5 py-0.5 rounded bg-purple-500/10 border border-purple-500/20 text-[10px] text-purple-300">
                                                    Custom
                                                </span>
                                            )}
                                        </div>
                                        {role.description && (
                                            <p className="text-xs text-[var(--text-muted)] line-clamp-2">
                                                {role.description}
                                            </p>
                                        )}
                                    </div>

                                    <div className="mt-2.5 flex items-center gap-3 text-[11px] text-[var(--text-muted)]">
                                        <span className="inline-flex items-center gap-1">
                                            <HiOutlineUsers className="w-3.5 h-3.5" />
                                            <span>
                                                {role.users_count}{" "}
                                                {role.users_count === 1
                                                    ? "user"
                                                    : "users"}
                                            </span>
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <HiOutlineKey className="w-3.5 h-3.5" />
                                            <span>
                                                {role.name === "superadmin"
                                                    ? `All (${permissionsCount})`
                                                    : role.permissions
                                                          ?.length || 0}{" "}
                                                permissions
                                            </span>
                                        </span>
                                    </div>
                                </button>

                                <div className="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        onClick={() => onOpenEditRole?.(role)}
                                        aria-label={`Edit role ${roleCfg.label}`}
                                        title="Edit role"
                                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] transition-colors cursor-pointer"
                                    >
                                        <HiOutlinePencilSquare className="w-4 h-4" />
                                    </button>
                                    {!role.is_system && (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onDeleteRole?.(role)
                                            }
                                            aria-label={`Delete custom role ${roleCfg.label}`}
                                            title="Delete custom role"
                                            className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--danger)] hover:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)] transition-colors cursor-pointer"
                                        >
                                            <HiOutlineTrash className="w-4 h-4" />
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
