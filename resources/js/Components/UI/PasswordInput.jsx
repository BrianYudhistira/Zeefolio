import { useState } from "react";
import {
    HiOutlineEye,
    HiOutlineEyeSlash,
    HiOutlineLockClosed,
} from "react-icons/hi2";

export default function PasswordInput({
    id,
    name,
    value,
    onChange,
    placeholder = "Enter password",
    autoComplete = "current-password",
    required = false,
    minLength,
    hasError = false,
    showLeadingIcon = true,
    className = "",
}) {
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            {showLeadingIcon && (
                <HiOutlineLockClosed
                    className="w-4 h-4 text-[var(--text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                    aria-hidden="true"
                />
            )}
            <input
                id={id}
                type={visible ? "text" : "password"}
                name={name}
                required={required}
                minLength={minLength}
                autoComplete={autoComplete}
                placeholder={placeholder}
                value={value}
                onChange={onChange}
                aria-invalid={Boolean(hasError)}
                className={`admin-input w-full text-sm ${
                    showLeadingIcon ? "pl-10" : "pl-3.5"
                } pr-11 py-2.5 rounded-lg border outline-none transition-colors ${className}`}
            />
            <button
                type="button"
                onClick={() => setVisible((prev) => !prev)}
                className="absolute right-1.5 top-1/2 -translate-y-1/2 p-2 rounded-md text-[var(--text-muted)] hover:text-[var(--text)] transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
                aria-label={visible ? "Hide password" : "Show password"}
                aria-pressed={visible}
            >
                {visible ? (
                    <HiOutlineEyeSlash className="w-4 h-4" />
                ) : (
                    <HiOutlineEye className="w-4 h-4" />
                )}
            </button>
        </div>
    );
}
