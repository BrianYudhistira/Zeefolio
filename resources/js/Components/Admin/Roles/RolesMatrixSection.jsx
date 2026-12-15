import { useEffect, useRef, useState } from "react";
import { router } from "@inertiajs/react";
import { HiOutlineExclamationTriangle } from "react-icons/hi2";
import AdminModal from "@/Components/UI/AdminModal";
import RoleListPanel from "@/Components/Admin/Roles/RoleListPanel";
import PermissionMatrixPanel from "@/Components/Admin/Roles/PermissionMatrixPanel";
import { toggleArrayItem } from "@/Utils/arrayHelpers";
import { scrollToElementOnMobile } from "@/Utils/scrollHelpers";

export default function RolesMatrixSection({
    roles = [],
    permissions = [],
    selectedRole,
    onSelectRole,
    onOpenCreateRole,
    onOpenEditRole,
    onDeleteRole,
}) {
    const [selectedPerms, setSelectedPerms] = useState([]);
    const [savingMatrix, setSavingMatrix] = useState(false);
    const [pendingRole, setPendingRole] = useState(null);
    const matrixRef = useRef(null);

    useEffect(() => {
        if (selectedRole) {
            setSelectedPerms(selectedRole.permissions || []);
        }
    }, [selectedRole]);

    const isSuperAdminRole = selectedRole?.name === "superadmin";

    const hasUnsavedChanges = (() => {
        if (!selectedRole) return false;
        const orig = new Set(selectedRole.permissions || []);
        if (orig.size !== selectedPerms.length) return true;
        return selectedPerms.some((p) => !orig.has(p));
    })();

    const applyRoleSelection = (role) => {
        onSelectRole(role);
        scrollToElementOnMobile(matrixRef, "start");
    };

    const handleRoleClick = (role) => {
        if (hasUnsavedChanges && role.id !== selectedRole?.id) {
            setPendingRole(role);
            return;
        }
        applyRoleSelection(role);
    };

    const handleConfirmDiscard = () => {
        if (!pendingRole) return;
        const target = pendingRole;
        setPendingRole(null);
        applyRoleSelection(target);
    };

    const togglePermission = (permName) => {
        if (isSuperAdminRole) return;
        setSelectedPerms((prev) => toggleArrayItem(prev, permName));
    };

    const toggleGroup = (groupPerms) => {
        if (isSuperAdminRole) return;
        const names = groupPerms.map((p) => p.name);
        const allSelected = names.every((n) => selectedPerms.includes(n));

        if (allSelected) {
            setSelectedPerms((prev) => prev.filter((p) => !names.includes(p)));
        } else {
            setSelectedPerms((prev) =>
                Array.from(new Set([...prev, ...names]))
            );
        }
    };

    const handleSaveMatrix = () => {
        if (!selectedRole || isSuperAdminRole) return;
        setSavingMatrix(true);

        router.put(
            route("admin.roles.update", selectedRole.id),
            {
                name: selectedRole.name,
                description: selectedRole.description,
                permissions: selectedPerms,
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingMatrix(false),
            }
        );
    };

    return (
        <>
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
                <RoleListPanel
                    roles={roles}
                    permissionsCount={permissions.length}
                    selectedRole={selectedRole}
                    onSelectRole={handleRoleClick}
                    onOpenCreateRole={onOpenCreateRole}
                    onOpenEditRole={onOpenEditRole}
                    onDeleteRole={onDeleteRole}
                />

                <PermissionMatrixPanel
                    ref={matrixRef}
                    roles={roles}
                    permissions={permissions}
                    selectedRole={selectedRole}
                    selectedPerms={selectedPerms}
                    isSuperAdminRole={isSuperAdminRole}
                    hasUnsavedChanges={hasUnsavedChanges}
                    savingMatrix={savingMatrix}
                    onTogglePermission={togglePermission}
                    onToggleGroup={toggleGroup}
                    onSelectAll={() =>
                        setSelectedPerms(permissions.map((p) => p.name))
                    }
                    onClearAll={() => setSelectedPerms([])}
                    onSaveMatrix={handleSaveMatrix}
                />
            </div>

            <AdminModal
                open={Boolean(pendingRole)}
                onClose={() => setPendingRole(null)}
                role="alertdialog"
                maxWidthClass="max-w-sm"
                showCloseButton={false}
                panelClassName="p-5 space-y-4"
            >
                <div className="flex items-start gap-3">
                    <div className="w-9 h-9 rounded-lg bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-[var(--amber)] shrink-0">
                        <HiOutlineExclamationTriangle className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                        <h3 className="text-sm font-semibold text-[var(--text)]">
                            Discard Unsaved Changes?
                        </h3>
                        <p className="text-xs text-[var(--text-muted)] mt-1 leading-relaxed">
                            You have unsaved permission changes for this role. Switching roles will discard them.
                        </p>
                    </div>
                </div>

                <div className="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        onClick={() => setPendingRole(null)}
                        className="admin-btn-secondary admin-btn-md inline-flex items-center justify-center font-medium transition-colors cursor-pointer"
                    >
                        Keep Editing
                    </button>
                    <button
                        type="button"
                        onClick={handleConfirmDiscard}
                        className="admin-btn-primary admin-btn-md inline-flex items-center justify-center font-medium transition-colors cursor-pointer"
                    >
                        Discard & Switch
                    </button>
                </div>
            </AdminModal>
        </>
    );
}
