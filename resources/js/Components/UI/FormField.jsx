export default function FormField({
    id,
    label,
    hint = null,
    error = null,
    icon: Icon = null,
    iconClassName = "text-[var(--text-muted)]",
    iconTopAlign = false,
    className = "space-y-1.5",
    children,
}) {
    return (
        <div className={className}>
            {label && (
                <label
                    htmlFor={id}
                    className="block text-xs font-medium text-[var(--text)]"
                >
                    {label}
                    {hint && (
                        <>
                            {" "}
                            <span className="text-[var(--text-muted)] font-normal">
                                {hint}
                            </span>
                        </>
                    )}
                </label>
            )}

            {Icon ? (
                <div className="relative">
                    <Icon
                        className={`w-4 h-4 absolute left-3.5 pointer-events-none ${
                            iconTopAlign ? "top-3" : "top-1/2 -translate-y-1/2"
                        } ${iconClassName}`}
                        aria-hidden="true"
                    />
                    {children}
                </div>
            ) : (
                children
            )}

            {error && <p className="text-xs text-[var(--danger)]">{error}</p>}
        </div>
    );
}
