import { HiOutlineArrowTopRightOnSquare } from "react-icons/hi2";

export default function MemberProjectsTab({ selectedMember }) {
    const projects = selectedMember.portfolio?.projects || [];

    return (
        <div className="space-y-3">
            {projects.length === 0 ? (
                <p className="text-xs text-[var(--text-muted)] py-6 text-center">
                    No projects added by this member yet.
                </p>
            ) : (
                projects.map((project) => (
                    <div
                        key={project.id}
                        className="p-3.5 sm:p-4 rounded-lg bg-[var(--bg)] border border-[var(--border)] flex items-start justify-between gap-3 sm:gap-4"
                    >
                        <div className="space-y-1 min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="text-sm font-medium text-[var(--text)] truncate max-w-full">
                                    {project.title}
                                </p>
                                {project.project_type && (
                                    <span className="px-2 py-0.5 rounded bg-[var(--surface-elevated)] border border-[var(--border-strong)] text-[10px] text-[var(--text)] capitalize shrink-0">
                                        {project.project_type}
                                    </span>
                                )}
                            </div>
                            <p className="text-xs text-[var(--text-muted)] line-clamp-2">
                                {project.description}
                            </p>
                            {project.tech_stacks?.length > 0 && (
                                <div className="flex flex-wrap gap-1 pt-1">
                                    {project.tech_stacks.map((t) => (
                                        <span
                                            key={t}
                                            className="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--border)] text-[10px] text-[var(--text-muted)]"
                                        >
                                            {t}
                                        </span>
                                    ))}
                                </div>
                            )}
                        </div>

                        {project.slug && (
                            <a
                                href={route("portfolio.project", {
                                    slug:
                                        selectedMember.portfolio?.slug ||
                                        selectedMember.username,
                                    projectSlug: project.slug,
                                })}
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label={`Open ${project.title} public detail`}
                                title="Open project detail"
                                className="admin-icon-btn inline-flex items-center justify-center text-[var(--text-muted)] hover:text-[var(--text)] hover:bg-[var(--surface-elevated)] transition-colors shrink-0"
                            >
                                <HiOutlineArrowTopRightOnSquare className="w-4 h-4" />
                            </a>
                        )}
                    </div>
                ))
            )}
        </div>
    );
}
