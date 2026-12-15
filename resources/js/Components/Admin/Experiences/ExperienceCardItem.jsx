import {
    HiOutlinePencilSquare,
    HiOutlineTrash,
} from "react-icons/hi2";
import { getDeviconClass } from "@/Utils/devicon";
import { formatMonthYear } from "@/Utils/dateHelpers";
import { parseSkillNames } from "@/Utils/skillHelpers";

export default function ExperienceCardItem({
    exp,
    skillIconByName,
    idx,
    onEdit,
    onDelete,
}) {
    const skillNames = parseSkillNames(exp.tech_stack);

    return (
        <div className="admin-card admin-item-card rounded-xl border p-3.5 sm:p-5 space-y-2.5">
            <div className="flex items-start justify-between gap-2.5">
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span className="px-1.5 py-0.5 rounded bg-[var(--bg)] border border-[var(--border)] text-[10px] sm:text-[11px] font-mono text-[var(--text-muted)] tabular-nums">
                            #{idx + 1}
                        </span>
                        <h3 className="text-xs sm:text-sm font-semibold text-[var(--text)] truncate max-w-full">
                            {exp.position}
                        </h3>
                        <span className="text-xs text-[var(--text-muted)] truncate max-w-full">
                            @ {exp.company}
                        </span>
                        <span className="px-1.5 sm:px-2 py-0.5 rounded bg-[var(--surface-elevated)] border border-[var(--border-strong)] text-[10px] sm:text-[11px] text-[var(--text)]">
                            {formatMonthYear(exp.start_date)} â€”{" "}
                            {formatMonthYear(exp.end_date)}
                        </span>
                    </div>
                </div>

                <div className="flex items-center gap-1 shrink-0">
                    <button
                        type="button"
                        onClick={() => onEdit(exp)}
                        aria-label={`Edit experience ${exp.position}`}
                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] transition-colors cursor-pointer"
                        title="Edit"
                    >
                        <HiOutlinePencilSquare className="w-4 h-4" />
                    </button>
                    <button
                        type="button"
                        onClick={() => onDelete(exp)}
                        aria-label={`Delete experience ${exp.position}`}
                        className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-red-400 hover:bg-red-500/10 transition-colors cursor-pointer"
                        title="Delete"
                    >
                        <HiOutlineTrash className="w-4 h-4" />
                    </button>
                </div>
            </div>

            <p className="text-xs text-[var(--text-muted)] leading-relaxed whitespace-pre-line">
                {exp.description}
            </p>

            {skillNames.length > 0 && (
                <div className="flex flex-wrap gap-1 sm:gap-1.5 pt-0.5">
                    {skillNames.map((skillName, skillIdx) => {
                        const iconClass = getDeviconClass(
                            skillIconByName?.get(skillName.toLowerCase())
                        );
                        return (
                            <span
                                key={`${skillName}-${skillIdx}`}
                                className="inline-flex items-center gap-1 px-1.5 sm:px-2 py-0.5 rounded bg-[var(--bg)] border border-[var(--border)] text-[10px] sm:text-[11px] text-[var(--text-muted)]"
                            >
                                {iconClass && (
                                    <i
                                        className={`${iconClass} text-[11px]`}
                                    />
                                )}
                                <span>{skillName}</span>
                            </span>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
