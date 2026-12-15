export default function PillTabs({
    tabs = [],
    value,
    onChange,
    ariaLabel = "Section tabs",
    className = "inline-flex",
    buttonClassName = "px-3 py-1.5",
}) {
    return (
        <div
            role="tablist"
            aria-label={ariaLabel}
            className={`admin-pill-track items-center gap-1 p-1 rounded-xl border ${className}`}
        >
            {tabs.map((tab) => {
                const Icon = tab.icon;
                const isActive = value === tab.value;

                return (
                    <button
                        key={tab.value}
                        type="button"
                        role="tab"
                        aria-selected={isActive}
                        onClick={() => onChange?.(tab.value)}
                        className={`inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-medium border transition-colors cursor-pointer ${buttonClassName} ${
                            isActive
                                ? "admin-pill-active"
                                : "admin-pill-inactive"
                        }`}
                    >
                        {Icon && <Icon className="w-4 h-4 shrink-0" />}
                        <span>{tab.label}</span>
                    </button>
                );
            })}
        </div>
    );
}
