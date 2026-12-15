import { HiOutlinePlus, HiOutlineRectangleGroup } from "react-icons/hi2";
import { useObjectUrlPool } from "@/Hooks/useObjectUrlPreview";
import ShowcaseSlideCard from "@/Components/Admin/Projects/ShowcaseSlideCard";

export default function ProjectShowcaseTab({
    showcases = [],
    errors = {},
    onChangeShowcases,
}) {
    const { createUrl, revokeUrl } = useObjectUrlPool();

    const addShowcaseItem = () => {
        onChangeShowcases([
            ...showcases,
            {
                id: null,
                title: "",
                description: "",
                existing_images: [],
                existing_previews: [],
                new_images: [],
                new_previews: [],
            },
        ]);
    };

    const updateShowcaseField = (index, field, value) => {
        const next = [...showcases];
        next[index] = {
            ...next[index],
            [field]: value,
        };
        onChangeShowcases(next);
    };

    const removeShowcaseItem = (index) => {
        const target = showcases[index];
        target?.new_previews?.forEach(revokeUrl);
        onChangeShowcases(showcases.filter((_, idx) => idx !== index));
    };

    const moveShowcaseItem = (index, direction) => {
        const targetIndex = index + direction;
        if (targetIndex < 0 || targetIndex >= showcases.length) return;
        const next = [...showcases];
        [next[index], next[targetIndex]] = [next[targetIndex], next[index]];
        onChangeShowcases(next);
    };

    const handleAddShowcaseFiles = (index, fileList) => {
        const files = Array.from(fileList || []);
        if (files.length === 0) return;

        const next = [...showcases];
        const current = next[index];
        const previews = files.map(createUrl);

        next[index] = {
            ...current,
            new_images: [...(current.new_images || []), ...files],
            new_previews: [...(current.new_previews || []), ...previews],
        };
        onChangeShowcases(next);
    };

    const removeExistingShowcaseImage = (showcaseIndex, imgIndex) => {
        const next = [...showcases];
        const current = next[showcaseIndex];
        next[showcaseIndex] = {
            ...current,
            existing_images: current.existing_images.filter(
                (_, i) => i !== imgIndex
            ),
            existing_previews: current.existing_previews.filter(
                (_, i) => i !== imgIndex
            ),
        };
        onChangeShowcases(next);
    };

    const removeNewShowcaseImage = (showcaseIndex, imgIndex) => {
        const next = [...showcases];
        const current = next[showcaseIndex];
        revokeUrl(current.new_previews?.[imgIndex]);
        next[showcaseIndex] = {
            ...current,
            new_images: current.new_images.filter((_, i) => i !== imgIndex),
            new_previews: current.new_previews.filter((_, i) => i !== imgIndex),
        };
        onChangeShowcases(next);
    };

    return (
        <div className="space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-[var(--bg)] border border-[var(--border)]">
                <div>
                    <h4 className="text-sm font-semibold text-[var(--text)]">
                        Visual Walkthrough & Screenshots
                    </h4>
                    <p className="text-xs text-[var(--text-muted)] mt-0.5">
                        Add interactive screen previews with titles, descriptions, and single or multiple slide images.
                    </p>
                </div>
                <button
                    type="button"
                    onClick={addShowcaseItem}
                    className="admin-btn-secondary admin-btn-md inline-flex items-center justify-center font-medium transition-colors cursor-pointer shrink-0"
                >
                    <HiOutlinePlus className="w-4 h-4" />
                    <span>Add Showcase</span>
                </button>
            </div>

            {showcases.length === 0 ? (
                <div className="py-12 px-4 rounded-xl border border-dashed border-[var(--border)] text-center space-y-3">
                    <HiOutlineRectangleGroup className="w-8 h-8 text-[var(--text-muted)] mx-auto" />
                    <div>
                        <p className="text-xs font-medium text-[var(--text)]">
                            No showcase items added yet
                        </p>
                        <p className="text-xs text-[var(--text-muted)] mt-0.5">
                            Add walkthrough sections to display screenshots and feature explanations on the project detail page.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={addShowcaseItem}
                        className="admin-btn-secondary admin-btn-md inline-flex items-center justify-center font-medium transition-colors cursor-pointer"
                    >
                        <HiOutlinePlus className="w-4 h-4" />
                        <span>Add Showcase</span>
                    </button>
                </div>
            ) : (
                <div className="space-y-4">
                    {showcases.map((showcase, idx) => (
                        <ShowcaseSlideCard
                            key={showcase.id ?? `new-${idx}`}
                            showcase={showcase}
                            index={idx}
                            totalCount={showcases.length}
                            errors={errors}
                            onMove={moveShowcaseItem}
                            onRemove={removeShowcaseItem}
                            onUpdateField={updateShowcaseField}
                            onAddFiles={handleAddShowcaseFiles}
                            onRemoveExistingImage={removeExistingShowcaseImage}
                            onRemoveNewImage={removeNewShowcaseImage}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
