import {
    HiOutlineArrowDown,
    HiOutlineArrowUp,
    HiOutlinePlus,
    HiOutlineTrash,
    HiXMark,
} from "react-icons/hi2";

export default function ShowcaseSlideCard({
    showcase,
    index,
    totalCount,
    errors = {},
    onMove,
    onRemove,
    onUpdateField,
    onAddFiles,
    onRemoveExistingImage,
    onRemoveNewImage,
}) {
    const totalSlides =
        (showcase.existing_previews?.length || 0) +
        (showcase.new_previews?.length || 0);
    const titleError = errors?.[`showcases.${index}.title`];
    const descError = errors?.[`showcases.${index}.description`];
    const imageError = Object.entries(errors || {}).find(
        ([key]) =>
            key === `showcases.${index}.new_images` ||
            key.startsWith(`showcases.${index}.new_images.`)
    )?.[1];
    const titleId = `showcase-title-${index}`;
    const descId = `showcase-desc-${index}`;
    const uploadId = `showcase-upload-${index}`;

    return (
        <div className="p-4 rounded-xl bg-[var(--bg)] border border-[var(--border)] space-y-4">
            {/* Card Header */}
            <div className="flex items-center justify-between gap-2 pb-2.5 border-b border-[var(--border)]">
                <div className="flex items-center gap-2 min-w-0 flex-1">
                    <span className="px-2 py-0.5 rounded bg-[var(--surface-elevated)] border border-[var(--border-strong)] text-[11px] font-mono text-[var(--text)] shrink-0 tabular-nums">
                        {String(index + 1).padStart(2, "0")} /{" "}
                        {String(totalCount).padStart(2, "0")}
                    </span>
                    <span className="text-xs font-medium text-[var(--text)] truncate">
                        {showcase.title || `Showcase Item #${index + 1}`}
                    </span>
                </div>

                <div className="flex items-center gap-1 shrink-0">
                    <button
                        type="button"
                        disabled={index === 0}
                        onClick={() => onMove?.(index, -1)}
                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] disabled:opacity-30 transition-colors cursor-pointer"
                        aria-label="Move showcase up"
                        title="Move up"
                    >
                        <HiOutlineArrowUp className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        disabled={index === totalCount - 1}
                        onClick={() => onMove?.(index, 1)}
                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] disabled:opacity-30 transition-colors cursor-pointer"
                        aria-label="Move showcase down"
                        title="Move down"
                    >
                        <HiOutlineArrowDown className="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        onClick={() => onRemove?.(index)}
                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--danger)] hover:bg-[color-mix(in_srgb,var(--danger)_12%,transparent)] transition-colors cursor-pointer"
                        aria-label="Remove showcase item"
                        title="Remove showcase item"
                    >
                        <HiOutlineTrash className="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>

            {/* Title & Description */}
            <div className="grid grid-cols-1 gap-3">
                <div className="space-y-1">
                    <label
                        htmlFor={titleId}
                        className="block text-xs font-medium text-[var(--text)]"
                    >
                        Showcase Title
                    </label>
                    <input
                        id={titleId}
                        type="text"
                        value={showcase.title}
                        onChange={(e) =>
                            onUpdateField?.(index, "title", e.target.value)
                        }
                        placeholder="e.g. Seller Login Portal"
                        aria-invalid={Boolean(titleError)}
                        className="admin-input w-full text-xs px-3 py-2 rounded-lg border outline-none transition-colors"
                    />
                    {titleError && (
                        <p className="text-xs text-[var(--danger)]">
                            {titleError}
                        </p>
                    )}
                </div>

                <div className="space-y-1">
                    <label
                        htmlFor={descId}
                        className="block text-xs font-medium text-[var(--text)]"
                    >
                        Walkthrough Description
                    </label>
                    <textarea
                        id={descId}
                        rows={2}
                        value={showcase.description}
                        onChange={(e) =>
                            onUpdateField?.(
                                index,
                                "description",
                                e.target.value
                            )
                        }
                        placeholder="Explain what this screen does and its key features..."
                        aria-invalid={Boolean(descError)}
                        className="admin-input w-full text-xs px-3 py-2 rounded-lg border outline-none transition-colors"
                    />
                    {descError && (
                        <p className="text-xs text-[var(--danger)]">
                            {descError}
                        </p>
                    )}
                </div>
            </div>

            {/* Screenshots / Slides Manager */}
            <div className="space-y-2">
                <div className="flex items-center justify-between gap-2">
                    <span className="block text-xs font-medium text-[var(--text)]">
                        Screenshots / Slides ({totalSlides})
                    </span>
                    <label
                        htmlFor={uploadId}
                        className="admin-btn-secondary admin-btn-xs inline-flex items-center justify-center font-medium transition-colors cursor-pointer focus-within:ring-2 focus-within:ring-[var(--orange)]"
                    >
                        <HiOutlinePlus className="w-3.5 h-3.5" />
                        <span>Upload Images</span>
                        <input
                            id={uploadId}
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/jpg,image/webp"
                            onChange={(e) => {
                                onAddFiles?.(index, e.target.files);
                                e.target.value = "";
                            }}
                            className="sr-only"
                        />
                    </label>
                </div>
                {imageError && (
                    <p className="text-xs text-[var(--danger)]">{imageError}</p>
                )}

                {totalSlides === 0 ? (
                    <div className="py-4 px-3 rounded-lg bg-[color-mix(in_srgb,var(--surface)_60%,transparent)] border border-dashed border-[var(--border)] text-center">
                        <p className="text-[11px] text-[var(--text-muted)]">
                            No screenshots uploaded for this showcase item yet. You can upload one or multiple images (slider).
                        </p>
                    </div>
                ) : (
                    <div className="flex flex-wrap gap-2.5 pt-1">
                        {showcase.existing_previews?.map((src, imgIdx) => (
                            <div
                                key={`existing-${imgIdx}`}
                                className="relative w-28 h-20 rounded-lg bg-[var(--surface)] border border-[var(--border)] overflow-hidden group"
                            >
                                <img
                                    src={src}
                                    alt={`Slide ${imgIdx + 1}`}
                                    className="w-full h-full object-cover"
                                />
                                <span className="admin-media-overlay-badge absolute bottom-1 left-1 px-1.5 py-0.5 rounded text-[10px] font-mono">
                                    #{imgIdx + 1}
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        onRemoveExistingImage?.(index, imgIdx)
                                    }
                                    className="admin-media-overlay-btn absolute top-1 right-1 w-7 h-7 rounded-md flex items-center justify-center opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100 transition-opacity cursor-pointer"
                                    aria-label="Remove screenshot"
                                    title="Remove image"
                                >
                                    <HiXMark className="w-4 h-4" />
                                </button>
                            </div>
                        ))}

                        {showcase.new_previews?.map((src, imgIdx) => (
                            <div
                                key={`new-${imgIdx}`}
                                className="relative w-28 h-20 rounded-lg bg-[var(--surface)] border border-emerald-500/40 overflow-hidden group"
                            >
                                <img
                                    src={src}
                                    alt={`New slide ${imgIdx + 1}`}
                                    className="w-full h-full object-cover"
                                />
                                <span className="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-emerald-950/90 border border-emerald-500/30 text-[10px] font-mono text-emerald-300">
                                    New
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        onRemoveNewImage?.(index, imgIdx)
                                    }
                                    className="admin-media-overlay-btn absolute top-1 right-1 w-7 h-7 rounded-md flex items-center justify-center opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100 transition-opacity cursor-pointer"
                                    aria-label="Remove screenshot"
                                    title="Remove image"
                                >
                                    <HiXMark className="w-4 h-4" />
                                </button>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
