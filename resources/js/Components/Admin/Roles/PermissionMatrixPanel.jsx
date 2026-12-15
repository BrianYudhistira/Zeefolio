import { forwardRef } from "react";
import { HiOutlineCheck, HiOutlineLockClosed } from "react-icons/hi2";
import { getRoleConfig } from "@/Utils/roleHelpers";
import { groupPermissions } from "@/Utils/permissionHelpers";

const PermissionMatrixPanel = forwardRef(function PermissionMatrixPanel(
    {
        roles = [],
        permissions = [],
        selectedRole,
        selectedPerms = [],
        isSuperAdminRole = false,
        hasUnsavedChanges = false,
        savingMatrix = false,
        onTogglePermission,
        onToggleGroup,
        onSelectAll,
        onClearAll,
        onSaveMatrix,
    },
    ref
) {
    const groupedPermissions = groupPermissions(permissions);

    return (
        <div
            ref={ref}
            className="lg:col-span-8 scroll-mt-20 admin-card rounded-xl border overflow-hidden"
        >
            {!selectedRole ? (
                <div className="p-12 text-center text-xs text-[var(--text-muted)]">
                    Select a role to configure its permissions.
                </div>
            ) : (
                <>
                    <div className="p-4 sm:p-5 border-b border-[var(--border)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div className="flex items-center gap-2">
                                <h3 className="text-sm font-semibold text-[var(--text)] capitalize">
                                    Permissions for{" "}
                                    {
                                        getRoleConfig(selectedRole.name, roles)
                                            .label
                                    }
                                </h3>
                                <span className="px-2 py-0.5 rounded bg-[var(--bg)] border border-[var(--border)] text-[11px] font-mono text-[var(--text-muted)] tabular-nums">
                                    {isSuperAdminRole
                                        ? `${permissions.length} / ${permissions.length}`
                                        : `${selectedPerms.length} / ${permissions.length}`}{" "}
                                    assigned
                                </span>
                            </div>
                            <p className="text-xs text-[var(--text-muted)] mt-0.5">
                                {isSuperAdminRole
                                    ? "Super Admin has full unrestricted access to all system permissions."
                                    : "Check or uncheck permissions below and click Save to apply changes immediately."}
                            </p>
                        </div>

                        {!isSuperAdminRole && (
                            <div className="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    onClick={onSelectAll}
                                    className="admin-btn-ghost admin-btn-sm inline-flex items-center justify-center font-medium transition-colors cursor-pointer"
                                >
                                    Select All
                                </button>
                                <button
                                    type="button"
                                    onClick={onClearAll}
                                    className="admin-btn-ghost admin-btn-sm inline-flex items-center justify-center font-medium transition-colors cursor-pointer"
                                >
                                    Clear
                                </button>
                                <button
                                    type="button"
                                    disabled={
                                        savingMatrix || !hasUnsavedChanges
                                    }
                                    onClick={onSaveMatrix}
                                    className={`admin-btn-sm inline-flex items-center justify-center font-medium transition-colors ${
                                        hasUnsavedChanges || savingMatrix
                                            ? "admin-btn-primary cursor-pointer"
                                            : "admin-btn-ghost opacity-55 cursor-not-allowed"
                                    }`}
                                >
                                    <HiOutlineCheck className="w-4 h-4" />
                                    <span>
                                        {savingMatrix ? "Saving..." : "Save"}
                                    </span>
                                </button>
                            </div>
                        )}
                    </div>

                    <div className="p-4 sm:p-5 space-y-5">
                        {Object.entries(groupedPermissions).map(
                            ([groupName, groupPerms]) => {
                                const allChecked = groupPerms.every(
                                    (p) =>
                                        isSuperAdminRole ||
                                        selectedPerms.includes(p.name)
                                );

                                return (
                                    <div
                                        key={groupName}
                                        className="rounded-xl bg-[var(--bg)] border border-[var(--border)] p-3.5 sm:p-4 space-y-3"
                                    >
                                        <div className="flex items-center justify-between border-b border-[var(--border)] pb-2.5">
                                            <div className="flex items-center gap-2">
                                                <span className="text-xs font-semibold uppercase tracking-wider text-[var(--text)]">
                                                    {groupName}
                                                </span>
                                                <span className="text-[11px] text-[var(--text-muted)]">
                                                    ({groupPerms.length})
                                                </span>
                                            </div>
                                            {!isSuperAdminRole && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        onToggleGroup?.(
                                                            groupPerms
                                                        )
                                                    }
                                                    className="px-2 py-1 rounded text-[11px] text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] underline cursor-pointer transition-colors"
                                                >
                                                    {allChecked
                                                        ? "Unselect group"
                                                        : "Select group"}
                                                </button>
                                            )}
                                        </div>

                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            {groupPerms.map((perm) => {
                                                const checked =
                                                    isSuperAdminRole ||
                                                    selectedPerms.includes(
                                                        perm.name
                                                    );

                                                return (
                                                    <label
                                                        key={perm.id}
                                                        className={`p-3 rounded-lg border transition-colors flex items-start gap-3 focus-within:ring-2 focus-within:ring-[var(--orange)] ${
                                                            isSuperAdminRole
                                                                ? "bg-[color-mix(in_srgb,var(--surface)_60%,transparent)] border-[var(--border)] opacity-80 cursor-not-allowed"
                                                                : checked
                                                                  ? "bg-[var(--surface)] border-emerald-500/35 cursor-pointer"
                                                                  : "bg-[color-mix(in_srgb,var(--surface)_45%,transparent)] border-[var(--border)] hover:border-[var(--border-strong)] cursor-pointer"
                                                        }`}
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            className="sr-only peer"
                                                            checked={checked}
                                                            disabled={
                                                                isSuperAdminRole
                                                            }
                                                            onChange={() =>
                                                                onTogglePermission?.(
                                                                    perm.name
                                                                )
                                                            }
                                                        />
                                                        <div
                                                            className={`mt-0.5 w-4 h-4 rounded flex items-center justify-center border shrink-0 transition-colors ${
                                                                checked
                                                                    ? "bg-emerald-500/20 border-emerald-500/50 text-emerald-300"
                                                                    : "bg-[var(--bg)] border-[var(--border-strong)] text-transparent"
                                                            }`}
                                                        >
                                                            {isSuperAdminRole ? (
                                                                <HiOutlineLockClosed className="w-3 h-3 text-amber-300" />
                                                            ) : (
                                                                <HiOutlineCheck className="w-3 h-3" />
                                                            )}
                                                        </div>
                                                        <div className="min-w-0 flex-1">
                                                            <p className="text-xs font-mono font-medium text-[var(--text)] truncate">
                                                                {perm.name}
                                                            </p>
                                                            {perm.description && (
                                                                <p className="text-[11px] text-[var(--text-muted)] mt-0.5 leading-snug">
                                                                    {
                                                                        perm.description
                                                                    }
                                                                </p>
                                                            )}
                                                        </div>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            }
                        )}
                    </div>
                </>
            )}
        </div>
    );
});

export default PermissionMatrixPanel;
