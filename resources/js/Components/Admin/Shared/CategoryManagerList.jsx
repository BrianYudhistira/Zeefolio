import { useState } from "react";
import { useForm } from "@inertiajs/react";
import {
    HiOutlineCheck,
    HiOutlinePencilSquare,
    HiOutlinePlus,
    HiOutlineTrash,
    HiXMark,
} from "react-icons/hi2";
import { notifyAdmin } from "@/Utils/notify";

const DEFAULT_LABELS = {
    addLabel: null,
    addInputId: "category-add-name",
    addPlaceholder: "Add new category...",
    addButtonAriaLabel: "Add category",
    emptyMessage: "No categories yet.",
    allCategoriesLabel: "All Categories",
    rowAriaPrefix: "category",
};

const DEFAULT_MESSAGES = {
    addSuccessTitle: "Category Added",
    addSuccessMessage: (name) => `Category "${name}" has been added.`,
    renameSuccessTitle: "Category Updated",
    renameSuccessMessage: (name) => `Category renamed to "${name}".`,
};

export default function CategoryManagerList({
    categories = [],
    storeRoute,
    updateRoute,
    onDeleteCategory,
    deletingId = null,
    labels: customLabels = {},
    messages: customMessages = {},
    countLabel = (cat) => `${cat.projects_count ?? 0}`,
    badgeText = null,
    showSlug = false,
    capitalizeNames = false,
    selectedCategory = null,
    onSelectCategory = null,
    allCategoriesCount = 0,
    listSurfaceClass = "divide-y divide-[var(--border)] border-t border-[var(--border)] pt-1",
}) {
    const labels = { ...DEFAULT_LABELS, ...customLabels };
    const messages = { ...DEFAULT_MESSAGES, ...customMessages };

    const [editingId, setEditingId] = useState(null);
    const addForm = useForm({ name: "" });
    const editForm = useForm({ name: "" });

    const handleAdd = (e) => {
        e.preventDefault();
        const trimmed = addForm.data.name.trim();
        if (!trimmed) return;

        addForm.transform(() => ({ name: trimmed }));
        addForm.post(route(storeRoute), {
            preserveScroll: true,
            onSuccess: () => {
                addForm.reset();
                addForm.clearErrors();
                notifyAdmin({
                    type: "success",
                    title: messages.addSuccessTitle,
                    message: messages.addSuccessMessage(trimmed),
                });
            },
        });
    };

    const startEdit = (cat) => {
        setEditingId(cat.id);
        editForm.setData("name", cat.name || "");
        editForm.clearErrors();
    };

    const cancelEdit = () => {
        setEditingId(null);
        editForm.reset();
        editForm.clearErrors();
    };

    const saveEdit = (e, cat) => {
        e?.preventDefault();
        if (editForm.processing) return;

        const trimmed = editForm.data.name.trim();
        if (!trimmed) {
            editForm.setError("name", "Category name cannot be empty.");
            return;
        }

        if (trimmed === cat.name) {
            cancelEdit();
            return;
        }

        editForm.clearErrors();
        editForm.transform(() => ({ name: trimmed }));
        editForm.put(route(updateRoute, cat.id), {
            preserveScroll: true,
            onSuccess: () => {
                cancelEdit();
                notifyAdmin({
                    type: "success",
                    title: messages.renameSuccessTitle,
                    message: messages.renameSuccessMessage(trimmed),
                });
            },
        });
    };

    return (
        <div className="space-y-3.5">
            {/* Add Category Form */}
            <form onSubmit={handleAdd} className="space-y-1.5">
                {labels.addLabel && (
                    <label
                        htmlFor={labels.addInputId}
                        className="block text-xs font-medium text-[var(--text)]"
                    >
                        {labels.addLabel}
                    </label>
                )}
                <div className="flex gap-2">
                    <input
                        id={labels.addInputId}
                        type="text"
                        required
                        maxLength={50}
                        value={addForm.data.name}
                        onChange={(e) => addForm.setData("name", e.target.value)}
                        placeholder={labels.addPlaceholder}
                        aria-label={labels.addLabel || labels.addButtonAriaLabel}
                        aria-invalid={Boolean(addForm.errors.name)}
                        className="admin-input flex-1 min-w-0 text-xs px-3 py-2 rounded-lg border outline-none transition-colors"
                    />
                    <button
                        type="submit"
                        disabled={addForm.processing || !addForm.data.name.trim()}
                        title={labels.addButtonAriaLabel}
                        aria-label={labels.addButtonAriaLabel}
                        className="admin-btn-secondary admin-btn-md admin-btn-mobile-icon inline-flex items-center justify-center font-medium transition-colors cursor-pointer shrink-0 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <HiOutlinePlus className="w-4 h-4 shrink-0" />
                        <span className="hidden sm:inline">
                            {addForm.processing ? "Adding..." : "Add"}
                        </span>
                    </button>
                </div>
                {addForm.errors.name && (
                    <p className="text-xs text-[var(--danger)]">
                        {addForm.errors.name}
                    </p>
                )}
            </form>

            {/* Optional Filter All Row */}
            {onSelectCategory && (
                <div className="pt-1 space-y-1">
                    <button
                        type="button"
                        onClick={() => onSelectCategory("all")}
                        aria-pressed={selectedCategory === "all"}
                        className={`w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium border transition-colors cursor-pointer ${
                            selectedCategory === "all"
                                ? "admin-pill-active"
                                : "admin-pill-inactive border-transparent"
                        }`}
                    >
                        <span>{labels.allCategoriesLabel}</span>
                        <span className="text-[var(--text-muted)] tabular-nums">
                            {allCategoriesCount}
                        </span>
                    </button>
                </div>
            )}

            {/* Category Items */}
            <div className={listSurfaceClass}>
                {categories.length === 0 ? (
                    <p className="text-xs text-[var(--text-muted)] py-5 text-center">
                        {labels.emptyMessage}
                    </p>
                ) : (
                    categories.map((cat) => {
                        const isEditing = editingId === cat.id;
                        const isSelected =
                            onSelectCategory &&
                            String(selectedCategory) === String(cat.id);

                        return (
                            <div key={cat.id} className="py-2.5 text-xs space-y-1">
                                <div className="flex items-center justify-between gap-2">
                                    {isEditing ? (
                                        <form
                                            onSubmit={(e) => saveEdit(e, cat)}
                                            className="flex items-center gap-1.5 flex-1 min-w-0"
                                        >
                                            <input
                                                type="text"
                                                required
                                                maxLength={50}
                                                autoFocus
                                                value={editForm.data.name}
                                                onChange={(e) => {
                                                    editForm.setData(
                                                        "name",
                                                        e.target.value
                                                    );
                                                    if (editForm.errors.name) {
                                                        editForm.clearErrors(
                                                            "name"
                                                        );
                                                    }
                                                }}
                                                onKeyDown={(e) => {
                                                    if (e.key === "Escape") {
                                                        e.preventDefault();
                                                        cancelEdit();
                                                    }
                                                }}
                                                aria-label={`Rename ${cat.name}`}
                                                aria-invalid={Boolean(
                                                    editForm.errors.name
                                                )}
                                                className="admin-input flex-1 min-w-0 text-xs px-2.5 py-1.5 rounded-md border outline-none"
                                            />
                                            <button
                                                type="submit"
                                                disabled={editForm.processing}
                                                aria-label={`Save rename for ${cat.name}`}
                                                title="Save"
                                                className="admin-icon-btn-sm inline-flex items-center justify-center bg-[var(--surface-elevated)] hover:bg-[var(--border)] text-[var(--emerald)] border border-[var(--border-strong)] cursor-pointer disabled:opacity-50"
                                            >
                                                <HiOutlineCheck className="w-3.5 h-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={editForm.processing}
                                                onClick={cancelEdit}
                                                aria-label="Cancel rename"
                                                title="Cancel"
                                                className="admin-icon-btn-sm inline-flex items-center justify-center bg-[var(--surface-elevated)] hover:bg-[var(--border)] text-[var(--text-muted)] border border-[var(--border-strong)] cursor-pointer disabled:opacity-50"
                                            >
                                                <HiXMark className="w-3.5 h-3.5" />
                                            </button>
                                        </form>
                                    ) : (
                                        <>
                                            <div className="min-w-0 flex items-center gap-2 flex-1">
                                                {onSelectCategory ? (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            onSelectCategory(
                                                                isSelected
                                                                    ? "all"
                                                                    : String(cat.id)
                                                            )
                                                        }
                                                        aria-pressed={Boolean(
                                                            isSelected
                                                        )}
                                                        className={`text-left font-medium transition-colors cursor-pointer truncate ${
                                                            capitalizeNames
                                                                ? "capitalize"
                                                                : ""
                                                        } ${
                                                            isSelected
                                                                ? "text-[var(--orange-text)] underline"
                                                                : "text-[var(--text)] hover:text-[var(--orange-text)]"
                                                        }`}
                                                    >
                                                        {cat.name}{" "}
                                                        <span className="text-[var(--text-muted)] font-normal">
                                                            ({countLabel(cat)})
                                                        </span>
                                                    </button>
                                                ) : (
                                                    <>
                                                        <span
                                                            className={`font-medium text-[var(--text)] truncate ${
                                                                capitalizeNames
                                                                    ? "capitalize"
                                                                    : ""
                                                            }`}
                                                        >
                                                            {cat.name}
                                                        </span>
                                                        {showSlug && cat.slug && (
                                                            <span
                                                                title={cat.slug}
                                                                className="px-1.5 py-0.5 rounded bg-[var(--bg)] border border-[var(--border)] text-[10px] text-[var(--text-muted)] font-mono truncate max-w-[96px] sm:max-w-[120px] shrink-0"
                                                            >
                                                                {cat.slug}
                                                            </span>
                                                        )}
                                                        {badgeText && (
                                                            <span className="px-1.5 py-0.5 rounded bg-blue-500/10 border border-blue-500/20 text-[10px] text-blue-300 shrink-0">
                                                                {badgeText}
                                                            </span>
                                                        )}
                                                        {countLabel && (
                                                            <span className="text-[var(--text-muted)] font-normal shrink-0 tabular-nums">
                                                                ({countLabel(cat)})
                                                            </span>
                                                        )}
                                                    </>
                                                )}
                                            </div>

                                            <div className="flex items-center gap-1 shrink-0">
                                                <button
                                                    type="button"
                                                    onClick={() => startEdit(cat)}
                                                    aria-label={`Rename ${labels.rowAriaPrefix} ${cat.name}`}
                                                    title={`Rename ${labels.rowAriaPrefix}`}
                                                    className="admin-icon-btn-sm inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] transition-colors cursor-pointer"
                                                >
                                                    <HiOutlinePencilSquare className="w-3.5 h-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled={deletingId === cat.id}
                                                    onClick={() =>
                                                        onDeleteCategory?.(cat)
                                                    }
                                                    aria-label={`Delete ${labels.rowAriaPrefix} ${cat.name}`}
                                                    title={`Delete ${labels.rowAriaPrefix}`}
                                                    className="admin-icon-btn-sm inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--danger)] hover:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)] transition-colors cursor-pointer disabled:opacity-50"
                                                >
                                                    <HiOutlineTrash className="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </>
                                    )}
                                </div>

                                {isEditing && editForm.errors.name && (
                                    <p className="text-[11px] text-[var(--danger)]">
                                        {editForm.errors.name}
                                    </p>
                                )}
                            </div>
                        );
                    })
                )}
            </div>
        </div>
    );
}
