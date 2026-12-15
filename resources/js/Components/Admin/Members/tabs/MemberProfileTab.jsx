export default function MemberProfileTab({ selectedMember }) {
    if (!selectedMember.has_portfolio) {
        return (
            <p className="text-xs text-[var(--text-muted)] py-6 text-center">
                This member has not set up a portfolio yet.
            </p>
        );
    }

    const experiences = selectedMember.portfolio?.experiences || [];

    return (
        <div className="space-y-5">
            <div className="p-4 rounded-lg bg-[var(--bg)] border border-[var(--border)] space-y-2">
                <p className="text-xs text-[var(--text-muted)]">
                    {selectedMember.portfolio?.home?.greeting || "Hello, I am"}{" "}
                    <span className="text-[var(--text)] font-medium">
                        {selectedMember.portfolio?.home?.name ||
                            selectedMember.name}
                    </span>
                </p>
                <p className="text-xs text-[var(--text)] leading-relaxed">
                    {selectedMember.portfolio?.home?.description ||
                        "No bio description provided."}
                </p>
            </div>

            <div className="space-y-2.5">
                <h4 className="text-xs font-semibold uppercase tracking-wider text-[var(--text-muted)]">
                    Experiences ({experiences.length})
                </h4>
                {experiences.length === 0 ? (
                    <p className="text-xs text-[var(--text-muted)]">
                        No experience entries added.
                    </p>
                ) : (
                    <div className="space-y-2">
                        {experiences.map((exp) => (
                            <div
                                key={exp.id}
                                className="p-3 rounded-lg bg-[var(--bg)] border border-[var(--border)] flex items-center justify-between gap-3 text-xs"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium text-[var(--text)] truncate">
                                        {exp.position}
                                    </p>
                                    <p className="text-[var(--text-muted)] truncate">
                                        {exp.company}
                                    </p>
                                </div>
                                <span className="text-[var(--text-muted)] shrink-0 tabular-nums">
                                    {exp.date}
                                </span>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
