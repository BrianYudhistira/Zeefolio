import { useMemo, useState } from "react";
import { Head, useForm } from "@inertiajs/react";
import AdminLayout from "@/Layouts/AdminLayout";
import MobileFab from "@/Components/Admin/MobileFab";
import ConfirmDeleteModal from "@/Components/UI/ConfirmDeleteModal";
import PillTabs from "@/Components/UI/PillTabs";
import SkillCategoriesCard from "@/Components/Admin/Settings/SkillCategoriesCard";
import ProjectCategoriesCard from "@/Components/Admin/Settings/ProjectCategoriesCard";
import GlobalSkillsList from "@/Components/Admin/Settings/GlobalSkillsList";
import GlobalSkillModal from "@/Components/Admin/Settings/GlobalSkillModal";
import { useConfirmDelete } from "@/Hooks/useConfirmDelete";
import { scrollToElementOnMobile } from "@/Utils/scrollHelpers";

export default function AdminSettingsIndex({
    globalSkills = [],
    categories = [],
    projectCategories = [],
}) {
    const [search, setSearch] = useState("");
    const [selectedCategory, setSelectedCategory] = useState("all");
    const [mobileSection, setMobileSection] = useState("skills");

    // Global Skill Modal State
    const [skillModalOpen, setSkillModalOpen] = useState(false);
    const [editingSkill, setEditingSkill] = useState(null);

    // Delete Confirmation Modal State
    const {
        target: deleteTarget,
        deleting,
        requestDelete: setDeleteTarget,
        cancelDelete: cancelDeleteTarget,
        confirmDelete: runDeleteTarget,
    } = useConfirmDelete(); // { type: 'skill' | 'category' | 'project_category', item }

    const skillForm = useForm({
        name: "",
        icon: "",
        category_id: "",
    });

    const filteredSkills = useMemo(() => {
        const q = search.toLowerCase();
        return globalSkills.filter((skill) => {
            if (
                selectedCategory !== "all" &&
                String(skill.category_id) !== String(selectedCategory)
            ) {
                return false;
            }
            return (
                skill.name?.toLowerCase().includes(q) ||
                skill.icon?.toLowerCase().includes(q) ||
                skill.category?.name?.toLowerCase().includes(q)
            );
        });
    }, [globalSkills, selectedCategory, search]);

    const openCreateSkill = () => {
        setEditingSkill(null);
        skillForm.clearErrors();
        skillForm.setData({
            name: "",
            icon: "",
            category_id:
                selectedCategory !== "all" ? String(selectedCategory) : "",
        });
        setSkillModalOpen(true);
    };

    const openEditSkill = (skill) => {
        setEditingSkill(skill);
        skillForm.clearErrors();
        skillForm.setData({
            name: skill.name || "",
            icon: skill.icon || "",
            category_id: skill.category_id || "",
        });
        setSkillModalOpen(true);
    };

    const handleSaveSkill = (e) => {
        e.preventDefault();

        if (editingSkill) {
            skillForm.put(
                route("admin.settings.skills.update", editingSkill.id),
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSkillModalOpen(false);
                        skillForm.reset();
                    },
                }
            );
        } else {
            skillForm.post(route("admin.settings.skills.store"), {
                preserveScroll: true,
                onSuccess: () => {
                    setSkillModalOpen(false);
                    skillForm.reset();
                },
            });
        }
    };

    const confirmDelete = () => {
        if (!deleteTarget) return;

        const isCategory = deleteTarget.type === "category";
        const isProjectCategory = deleteTarget.type === "project_category";
        const deletedId = deleteTarget.item.id;
        const routeName = isCategory
            ? route("admin.settings.categories.destroy", deletedId)
            : isProjectCategory
              ? route("admin.settings.project-categories.destroy", deletedId)
              : route("admin.settings.skills.destroy", deletedId);

        runDeleteTarget(routeName, {
            onSuccess: () => {
                if (
                    isCategory &&
                    String(selectedCategory) === String(deletedId)
                ) {
                    setSelectedCategory("all");
                }
            },
        });
    };

    const deleteModalTitle =
        deleteTarget?.type === "category"
            ? "Delete Skill Category"
            : deleteTarget?.type === "project_category"
              ? "Delete Project Category"
              : "Delete Default Skill";

    const handleSelectSkillCategory = (categoryId) => {
        setSelectedCategory(categoryId);
        if (typeof window !== "undefined" && window.innerWidth < 1024) {
            setMobileSection("skills");
            scrollToElementOnMobile("settings-skills-list", "nearest");
        }
    };

    return (
        <>
            <Head title="Admin Settings" />

            <div
                className={`space-y-4 sm:space-y-6 ${
                    mobileSection === "skills" ? "pb-20 sm:pb-0" : ""
                }`}
            >
                {/* Summary Banner */}
                <div className="admin-card rounded-xl border p-3.5 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="hidden sm:inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-[var(--surface-elevated)] border border-[var(--border-strong)] text-[var(--text)]">
                                Shared Defaults
                            </span>
                            <h2 className="text-xs sm:text-sm font-semibold text-[var(--text)] truncate">
                                Default Skills & Categories
                            </h2>
                        </div>
                        <p className="hidden sm:block text-xs text-[var(--text-muted)] mt-1">
                            Configure the default skills and skill categories available to all members across the platform.
                        </p>
                    </div>

                    <div className="grid grid-cols-3 sm:flex items-center gap-2 sm:gap-3 shrink-0">
                        <div className="admin-well px-2.5 py-1.5 sm:px-3.5 sm:py-2 rounded-lg border text-center">
                            <p className="text-[10px] sm:text-[11px] text-[var(--text-muted)]">
                                Skills
                            </p>
                            <p className="text-xs sm:text-sm font-semibold text-[var(--text)] tabular-nums">
                                {globalSkills.length}
                            </p>
                        </div>
                        <div className="admin-well px-2.5 py-1.5 sm:px-3.5 sm:py-2 rounded-lg border text-center">
                            <p className="text-[10px] sm:text-[11px] text-[var(--text-muted)]">
                                Skill Groups
                            </p>
                            <p className="text-xs sm:text-sm font-semibold text-[var(--text)] tabular-nums">
                                {categories.length}
                            </p>
                        </div>
                        <div className="admin-well px-2.5 py-1.5 sm:px-3.5 sm:py-2 rounded-lg border text-center">
                            <p className="text-[10px] sm:text-[11px] text-[var(--text-muted)]">
                                Project Groups
                            </p>
                            <p className="text-xs sm:text-sm font-semibold text-[var(--text)] tabular-nums">
                                {projectCategories.length}
                            </p>
                        </div>
                    </div>
                </div>

                {/* Mobile Section Switcher (< lg) */}
                <PillTabs
                    ariaLabel="Settings views"
                    value={mobileSection}
                    onChange={setMobileSection}
                    className="lg:hidden grid grid-cols-2 w-full"
                    buttonClassName="py-2.5 px-3"
                    tabs={[
                        {
                            value: "skills",
                            label: `Default Skills (${globalSkills.length})`,
                        },
                        {
                            value: "categories",
                            label: `Categories (${categories.length + projectCategories.length})`,
                        },
                    ]}
                />

                <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
                    {/* Left Column: Global Skill & Project Categories */}
                    <div
                        className={`lg:col-span-4 space-y-5 ${
                            mobileSection === "categories"
                                ? "block"
                                : "hidden lg:block"
                        }`}
                    >
                        <div
                            id="settings-skill-categories"
                            className="scroll-mt-20"
                        >
                            <SkillCategoriesCard
                                categories={categories}
                                globalSkillsCount={globalSkills.length}
                                selectedCategory={selectedCategory}
                                onSelectCategory={handleSelectSkillCategory}
                                onDeleteCategory={(cat) =>
                                    setDeleteTarget({
                                        type: "category",
                                        item: cat,
                                    })
                                }
                            />
                        </div>

                        <div
                            id="settings-project-categories"
                            className="scroll-mt-20"
                        >
                            <ProjectCategoriesCard
                                projectCategories={projectCategories}
                                onDeleteProjectCategory={(cat) =>
                                    setDeleteTarget({
                                        type: "project_category",
                                        item: cat,
                                    })
                                }
                            />
                        </div>
                    </div>

                    {/* Right Column: Global Default Skills List */}
                    <div
                        id="settings-skills-list"
                        className={`lg:col-span-8 scroll-mt-20 ${
                            mobileSection === "skills"
                                ? "block"
                                : "hidden lg:block"
                        }`}
                    >
                        <GlobalSkillsList
                            filteredSkills={filteredSkills}
                            categories={categories}
                            selectedCategory={selectedCategory}
                            onSelectCategory={setSelectedCategory}
                            search={search}
                            onSearchChange={setSearch}
                            onEditSkill={openEditSkill}
                            onDeleteSkill={(skill) =>
                                setDeleteTarget({
                                    type: "skill",
                                    item: skill,
                                })
                            }
                            onCreateSkill={openCreateSkill}
                        />
                    </div>
                </div>
            </div>

            {mobileSection === "skills" && (
                <MobileFab onClick={openCreateSkill} label="Add Skill" />
            )}

            <GlobalSkillModal
                open={skillModalOpen}
                editingSkill={editingSkill}
                skillForm={skillForm}
                categories={categories}
                onClose={() => setSkillModalOpen(false)}
                onSubmit={handleSaveSkill}
            />

            <ConfirmDeleteModal
                open={Boolean(deleteTarget)}
                title={deleteModalTitle}
                itemName={deleteTarget?.item?.name}
                processing={deleting}
                onClose={cancelDeleteTarget}
                onConfirm={confirmDelete}
            />
        </>
    );
}

AdminSettingsIndex.layout = (page) => (
    <AdminLayout title="Settings">{page}</AdminLayout>
);
