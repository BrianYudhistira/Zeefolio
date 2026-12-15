import { useMemo, useRef, useState } from "react";
import { Head, router, useForm } from "@inertiajs/react";
import AdminLayout from "@/Layouts/AdminLayout";
import MobileFab from "@/Components/Admin/MobileFab";
import ConfirmDeleteModal from "@/Components/UI/ConfirmDeleteModal";
import PillTabs from "@/Components/UI/PillTabs";
import MemberStatsGrid from "@/Components/Admin/Members/MemberStatsGrid";
import MemberListCard from "@/Components/Admin/Members/MemberListCard";
import MemberDetailPanel from "@/Components/Admin/Members/MemberDetailPanel";
import MemberFormModal from "@/Components/Admin/Members/MemberFormModal";
import { useConfirmDelete } from "@/Hooks/useConfirmDelete";
import { scrollToElementOnMobile } from "@/Utils/scrollHelpers";

export default function MembersIndex({
    members = [],
    currentUserRole = "member",
    canAssignRoles = false,
    assignableRoles = [],
    availableRoles = [],
}) {
    const [search, setSearch] = useState("");
    const [roleFilter, setRoleFilter] = useState("all");
    const [selectedId, setSelectedId] = useState(members[0]?.id || null);
    const [activeTab, setActiveTab] = useState("account");
    const [mobileSection, setMobileSection] = useState("list");

    const [modalOpen, setModalOpen] = useState(false);
    const [editingMember, setEditingMember] = useState(null);

    const {
        target: memberToDelete,
        deleting,
        requestDelete: setMemberToDelete,
        cancelDelete: cancelMemberDelete,
        confirmDelete: runDeleteMember,
    } = useConfirmDelete();
    const detailRef = useRef(null);

    const canManageRoleAssignment =
        Boolean(canAssignRoles) || currentUserRole === "superadmin";

    const form = useForm({
        name: "",
        username: "",
        email: "",
        password: "",
        role: "member",
        status: "active",
    });

    const filteredMembers = useMemo(() => {
        const q = search.toLowerCase();
        return members.filter((m) => {
            if (roleFilter !== "all" && m.role !== roleFilter) return false;
            return (
                m.name?.toLowerCase().includes(q) ||
                m.username?.toLowerCase().includes(q) ||
                m.email?.toLowerCase().includes(q)
            );
        });
    }, [members, roleFilter, search]);

    const selectedMember =
        filteredMembers.find((m) => m.id === selectedId) ||
        filteredMembers[0] ||
        null;

    const { superAdminCount, adminCount, memberCount } = useMemo(
        () => ({
            superAdminCount: members.filter((m) => m.role === "superadmin")
                .length,
            adminCount: members.filter((m) => m.role === "admin").length,
            memberCount: members.filter((m) => m.role === "member").length,
        }),
        [members]
    );

    const openCreateAccount = () => {
        setEditingMember(null);
        form.clearErrors();
        form.setData({
            name: "",
            username: "",
            email: "",
            password: "",
            role: "member",
            status: "active",
        });
        setModalOpen(true);
    };

    const openEditAccount = (member) => {
        setEditingMember(member);
        form.clearErrors();
        form.setData({
            name: member.name || "",
            username: member.username || "",
            email: member.email || "",
            password: "",
            role: member.role || "member",
            status: member.status || "active",
        });
        setModalOpen(true);
    };

    const handleSaveAccount = (e) => {
        e.preventDefault();

        if (editingMember) {
            form.put(route("admin.members.update", editingMember.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    form.reset("password");
                },
            });
        } else {
            form.post(route("admin.members.store"), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    form.reset();
                },
            });
        }
    };

    const handleSelectMember = (id) => {
        setSelectedId(id);
        setMobileSection("detail");
        scrollToElementOnMobile(detailRef, "start");
    };

    const handleRoleFilterChange = (nextRole) => {
        setRoleFilter(nextRole);
        setMobileSection("list");
    };

    const confirmDeleteAccount = () => {
        if (!memberToDelete) return;
        runDeleteMember(route("admin.members.destroy", memberToDelete.id), {
            onSuccess: (deleted) => {
                if (selectedId === deleted.id) {
                    const remaining = members.filter(
                        (m) => m.id !== deleted.id
                    );
                    setSelectedId(remaining[0]?.id || null);
                }
                setMobileSection("list");
            },
        });
    };

    const handlePromoteSkill = (skill) => {
        router.put(
            route("admin.members.skills.promote", skill.id),
            {},
            { preserveScroll: true }
        );
    };

    return (
        <>
            <Head title="Members & Accounts" />

            <div
                className={`space-y-4 sm:space-y-6 ${
                    mobileSection === "list" ? "pb-20 sm:pb-0" : ""
                }`}
            >
                <MemberStatsGrid
                    totalCount={members.length}
                    superAdminCount={superAdminCount}
                    adminCount={adminCount}
                    memberCount={memberCount}
                    activeFilter={roleFilter}
                    onFilterChange={handleRoleFilterChange}
                />

                {/* Mobile Master-Detail Switcher (< lg) */}
                <PillTabs
                    ariaLabel="Account views"
                    value={mobileSection}
                    onChange={setMobileSection}
                    className="lg:hidden grid grid-cols-2 w-full"
                    buttonClassName="py-2.5 px-3 truncate"
                    tabs={[
                        {
                            value: "list",
                            label: `Accounts (${filteredMembers.length})`,
                        },
                        {
                            value: "detail",
                            label: selectedMember
                                ? selectedMember.name
                                : "Account Detail",
                        },
                    ]}
                />

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
                    <MemberListCard
                        members={filteredMembers}
                        availableRoles={availableRoles}
                        selectedId={selectedMember?.id}
                        onSelectMember={handleSelectMember}
                        roleFilter={roleFilter}
                        onRoleFilterChange={handleRoleFilterChange}
                        search={search}
                        onSearchChange={setSearch}
                        visibleOnMobile={mobileSection === "list"}
                        onCreateAccount={openCreateAccount}
                    />

                    <MemberDetailPanel
                        panelRef={detailRef}
                        selectedMember={selectedMember}
                        availableRoles={availableRoles}
                        activeTab={activeTab}
                        onTabChange={setActiveTab}
                        onEditAccount={openEditAccount}
                        onDeleteAccount={setMemberToDelete}
                        onPromoteSkill={handlePromoteSkill}
                        visibleOnMobile={mobileSection === "detail"}
                    />
                </div>
            </div>

            {mobileSection === "list" && (
                <MobileFab onClick={openCreateAccount} label="New Account" />
            )}

            <MemberFormModal
                open={modalOpen}
                editingMember={editingMember}
                canAssignRoles={canManageRoleAssignment}
                assignableRoles={assignableRoles}
                availableRoles={availableRoles}
                form={form}
                onClose={() => setModalOpen(false)}
                onSubmit={handleSaveAccount}
            />

            <ConfirmDeleteModal
                open={Boolean(memberToDelete)}
                title="Delete Account"
                description={
                    memberToDelete ? (
                        <>
                            Are you sure you want to permanently delete{" "}
                            <span className="text-[var(--text)] font-medium">
                                {memberToDelete.name} (@
                                {memberToDelete.username})
                            </span>{" "}
                            and their entire portfolio?
                        </>
                    ) : null
                }
                confirmLabel="Delete Account"
                processing={deleting}
                onClose={cancelMemberDelete}
                onConfirm={confirmDeleteAccount}
            />
        </>
    );
}

MembersIndex.layout = (page) => (
    <AdminLayout title="Members & Accounts">{page}</AdminLayout>
);
