import { useState } from "react";
import { Head, useForm } from "@inertiajs/react";
import AdminLayout from "@/Layouts/AdminLayout";
import MobileFab from "@/Components/Admin/MobileFab";
import { HiOutlineShieldCheck, HiOutlineKey } from "react-icons/hi2";
import ConfirmDeleteModal from "@/Components/UI/ConfirmDeleteModal";
import PillTabs from "@/Components/UI/PillTabs";
import RolesMatrixSection from "@/Components/Admin/Roles/RolesMatrixSection";
import RoleFormModal from "@/Components/Admin/Roles/RoleFormModal";
import PermissionsCrudSection from "@/Components/Admin/Roles/PermissionsCrudSection";
import PermissionFormModal from "@/Components/Admin/Roles/PermissionFormModal";
import { useConfirmDelete } from "@/Hooks/useConfirmDelete";

export default function RolesPermissionsIndex({
    roles = [],
    permissions = [],
    permissionGroups = [],
}) {
    const [activeSection, setActiveSection] = useState("roles"); // "roles" | "permissions"
    const [selectedRoleId, setSelectedRoleId] = useState(roles[0]?.id || null);

    // Role Modal State
    const [roleModalOpen, setRoleModalOpen] = useState(false);
    const [editingRole, setEditingRole] = useState(null);

    // Permission Search/Filter & Modal State
    const [permSearch, setPermSearch] = useState("");
    const [selectedGroup, setSelectedGroup] = useState("all");
    const [permModalOpen, setPermModalOpen] = useState(false);
    const [editingPermission, setEditingPermission] = useState(null);

    // Delete Confirmation State
    const {
        target: deleteTarget,
        deleting,
        requestDelete: setDeleteTarget,
        cancelDelete: cancelDeleteTarget,
        confirmDelete: runDeleteTarget,
    } = useConfirmDelete(); // { type: "role" | "permission", item }

    const selectedRole =
        roles.find((r) => r.id === selectedRoleId) || roles[0] || null;

    const roleForm = useForm({
        name: "",
        description: "",
        permissions: [],
    });

    const permForm = useForm({
        name: "",
        group: "",
        description: "",
        roles: ["superadmin"],
    });

    const openCreateRole = () => {
        setEditingRole(null);
        roleForm.clearErrors();
        const availableNames = new Set(permissions.map((p) => p.name));
        const defaultRolePerms = [
            "dashboard.view",
            "home.manage",
            "projects.manage",
            "skills.manage",
            "experiences.manage",
            "contacts.manage",
        ].filter((name) => availableNames.has(name));

        roleForm.setData({
            name: "",
            description: "",
            permissions: defaultRolePerms,
        });
        setRoleModalOpen(true);
    };

    const openEditRole = (role) => {
        setEditingRole(role);
        roleForm.clearErrors();
        roleForm.setData({
            name: role.name || "",
            description: role.description || "",
            permissions: role.permissions || [],
        });
        setRoleModalOpen(true);
    };

    const handleSaveRole = (e) => {
        e.preventDefault();

        if (editingRole) {
            roleForm.put(route("admin.roles.update", editingRole.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setRoleModalOpen(false);
                },
            });
        } else {
            roleForm.post(route("admin.roles.store"), {
                preserveScroll: true,
                onSuccess: () => {
                    setRoleModalOpen(false);
                    roleForm.reset();
                },
            });
        }
    };

    const openCreatePermission = () => {
        setEditingPermission(null);
        permForm.clearErrors();
        permForm.setData({
            name: "",
            group: selectedGroup !== "all" ? selectedGroup : "Portfolio",
            description: "",
            roles: ["superadmin"],
        });
        setPermModalOpen(true);
    };

    const openEditPermission = (perm) => {
        setEditingPermission(perm);
        permForm.clearErrors();
        permForm.setData({
            name: perm.name || "",
            group: perm.group || "",
            description: perm.description || "",
            roles: perm.roles || ["superadmin"],
        });
        setPermModalOpen(true);
    };

    const handleSavePermission = (e) => {
        e.preventDefault();

        if (editingPermission) {
            permForm.put(
                route("admin.permissions.update", editingPermission.id),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setPermModalOpen(false);
                    },
                }
            );
        } else {
            permForm.post(route("admin.permissions.store"), {
                preserveScroll: true,
                onSuccess: () => {
                    setPermModalOpen(false);
                    permForm.reset();
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;

        const isRole = deleteTarget.type === "role";
        const deletedId = deleteTarget.item.id;
        const targetRoute = isRole
            ? route("admin.roles.destroy", deletedId)
            : route("admin.permissions.destroy", deletedId);

        runDeleteTarget(targetRoute, {
            onSuccess: () => {
                if (isRole && selectedRoleId === deletedId) {
                    const fallbackRole = roles.find((r) => r.id !== deletedId);
                    setSelectedRoleId(fallbackRole?.id || null);
                }
            },
        });
    };

    return (
        <>
            <Head title="Roles & Permissions" />

            <div className="space-y-4 sm:space-y-6 pb-20 sm:pb-0">
                {/* Summary Banner & Section Tabs */}
                <div className="admin-card rounded-xl border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="space-y-1">
                        <div className="flex items-center gap-2">
                            <span className="px-2 py-0.5 rounded text-[10px] font-medium bg-amber-500/10 border border-amber-500/25 text-amber-300">
                                Access Control
                            </span>
                            <h2 className="text-xs sm:text-sm font-semibold text-[var(--text)]">
                                Roles & Access
                            </h2>
                        </div>
                        <p className="text-xs text-[var(--text-muted)]">
                            Create custom roles and choose what each role can view or edit.
                        </p>
                    </div>

                    <PillTabs
                        ariaLabel="Access control sections"
                        value={activeSection}
                        onChange={setActiveSection}
                        className="grid grid-cols-2 sm:flex w-full sm:w-auto shrink-0"
                        buttonClassName="px-3 py-2 sm:py-1.5"
                        tabs={[
                            {
                                value: "roles",
                                label: `Roles (${roles.length})`,
                                icon: HiOutlineShieldCheck,
                            },
                            {
                                value: "permissions",
                                label: `Permissions (${permissions.length})`,
                                icon: HiOutlineKey,
                            },
                        ]}
                    />
                </div>

                {activeSection === "roles" ? (
                    <RolesMatrixSection
                        roles={roles}
                        permissions={permissions}
                        selectedRole={selectedRole}
                        onSelectRole={(r) => setSelectedRoleId(r.id)}
                        onOpenCreateRole={openCreateRole}
                        onOpenEditRole={openEditRole}
                        onDeleteRole={(r) =>
                            setDeleteTarget({ type: "role", item: r })
                        }
                    />
                ) : (
                    <PermissionsCrudSection
                        permissions={permissions}
                        roles={roles}
                        permissionGroups={permissionGroups}
                        search={permSearch}
                        onSearchChange={setPermSearch}
                        selectedGroup={selectedGroup}
                        onGroupChange={setSelectedGroup}
                        onOpenCreatePermission={openCreatePermission}
                        onOpenEditPermission={openEditPermission}
                        onDeletePermission={(p) =>
                            setDeleteTarget({ type: "permission", item: p })
                        }
                    />
                )}
            </div>

            <MobileFab
                onClick={
                    activeSection === "roles"
                        ? openCreateRole
                        : openCreatePermission
                }
                label={
                    activeSection === "roles" ? "New Role" : "New Permission"
                }
            />

            <RoleFormModal
                open={roleModalOpen}
                editingRole={editingRole}
                permissions={permissions}
                form={roleForm}
                onClose={() => setRoleModalOpen(false)}
                onSubmit={handleSaveRole}
            />

            <PermissionFormModal
                open={permModalOpen}
                editingPermission={editingPermission}
                roles={roles}
                permissionGroups={permissionGroups}
                form={permForm}
                onClose={() => setPermModalOpen(false)}
                onSubmit={handleSavePermission}
            />

            <ConfirmDeleteModal
                open={Boolean(deleteTarget)}
                title={
                    deleteTarget?.type === "role"
                        ? "Delete Custom Role"
                        : "Delete Permission"
                }
                description={
                    deleteTarget ? (
                        deleteTarget.type === "role" ? (
                            <>
                                Are you sure you want to delete the custom role{" "}
                                <span className="text-[var(--text)] font-medium">
                                    {deleteTarget.item.name}
                                </span>
                                ? Any accounts assigned to this role will be reassigned to the default{" "}
                                <span className="text-[var(--text)] font-medium">
                                    member
                                </span>{" "}
                                role.
                            </>
                        ) : (
                            <>
                                Are you sure you want to delete permission{" "}
                                <span className="text-[var(--text)] font-mono font-medium">
                                    {deleteTarget.item.name}
                                </span>
                                ? It will be detached from all roles.
                            </>
                        )
                    ) : null
                }
                confirmLabel="Delete"
                processing={deleting}
                onClose={cancelDeleteTarget}
                onConfirm={confirmDelete}
            />
        </>
    );
}

RolesPermissionsIndex.layout = (page) => (
    <AdminLayout title="Roles & Permissions">{page}</AdminLayout>
);

