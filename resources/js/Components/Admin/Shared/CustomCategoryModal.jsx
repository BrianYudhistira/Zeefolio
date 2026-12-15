import AdminModal from "@/Components/UI/AdminModal";
import ConfirmDeleteModal from "@/Components/UI/ConfirmDeleteModal";
import CategoryManagerList from "@/Components/Admin/Shared/CategoryManagerList";
import { useConfirmDelete } from "@/Hooks/useConfirmDelete";

export default function CustomCategoryModal({
    open,
    onClose,
    globalCategories = [],
    customCategories = [],
    onCategoryDeleted,
    title = "Project Categories",
    subtitle = "Create and manage your custom project categories.",
    inputLabel = "Add Custom Category",
    placeholder = "e.g. AI / Machine Learning, Desktop App",
    customListLabel = "My Custom Categories",
    emptyMessage = "You haven't added any custom categories yet.",
    storeRoute = "admin.projects.categories.store",
    updateRoute = "admin.projects.categories.update",
    destroyRoute = "admin.projects.categories.destroy",
    capitalizeNames = false,
}) {
    const {
        target: categoryToDelete,
        deleting,
        requestDelete: setCategoryToDelete,
        cancelDelete: cancelDeleteCategory,
        confirmDelete: runDeleteCategory,
    } = useConfirmDelete();

    const confirmDeleteCustomCategory = () => {
        if (!categoryToDelete) return;
        runDeleteCategory(route(destroyRoute, categoryToDelete.id), {
            onSuccess: (deleted) => onCategoryDeleted?.(deleted),
        });
    };

    return (
        <>
            <AdminModal
                open={open}
                onClose={onClose}
                title={title}
                subtitle={subtitle}
                maxWidthClass="max-w-md"
                preventClose={deleting}
            >
                <div className="p-4 sm:p-5 overflow-y-auto space-y-5 flex-1">
                    <div className="space-y-2">
                        <CategoryManagerList
                            categories={customCategories}
                            storeRoute={storeRoute}
                            updateRoute={updateRoute}
                            onDeleteCategory={setCategoryToDelete}
                            deletingId={deleting ? categoryToDelete?.id : null}
                            labels={{
                                addLabel: inputLabel,
                                addInputId: "custom-category-name",
                                addPlaceholder: placeholder,
                                addButtonAriaLabel: "Add category",
                                emptyMessage,
                                rowAriaPrefix: "custom category",
                            }}
                            countLabel={null}
                            badgeText="Custom"
                            capitalizeNames={capitalizeNames}
                            listSurfaceClass="divide-y divide-[var(--border)] rounded-lg bg-[var(--bg)] border border-[var(--border)] px-3"
                        />
                        <p className="text-[11px] font-medium uppercase tracking-wider text-[var(--text-muted)] pt-1">
                            {customListLabel} ({customCategories.length})
                        </p>
                    </div>

                    {/* Default Categories Reference */}
                    <div className="space-y-2">
                        <p className="text-[11px] font-medium uppercase tracking-wider text-[var(--text-muted)]">
                            Default Categories ({globalCategories.length})
                        </p>
                        <div className="flex flex-wrap gap-1.5">
                            {globalCategories.map((cat) => (
                                <span
                                    key={cat.id}
                                    className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[var(--bg)] border border-[var(--border)] text-xs text-[var(--text)] ${capitalizeNames ? "capitalize" : ""}`}
                                >
                                    <span>{cat.name}</span>
                                    <span className="text-[10px] text-emerald-400 normal-case">
                                        Default
                                    </span>
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            </AdminModal>

            <ConfirmDeleteModal
                open={Boolean(categoryToDelete)}
                title="Delete Custom Category"
                itemName={categoryToDelete?.name}
                processing={deleting}
                onClose={cancelDeleteCategory}
                onConfirm={confirmDeleteCustomCategory}
            />
        </>
    );
}
