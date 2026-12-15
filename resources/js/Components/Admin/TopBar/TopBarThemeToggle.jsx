import { HiOutlineMoon, HiOutlineSun } from "react-icons/hi2";

export default function TopBarThemeToggle({ theme = "dark", onToggleTheme }) {
    if (!onToggleTheme) return null;

    const label =
        theme === "light" ? "Switch to dark mode" : "Switch to light mode";

    return (
        <button
            type="button"
            onClick={onToggleTheme}
            className="admin-topbar-bell relative overflow-hidden transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--orange)]"
            title={label}
            aria-label={label}
            aria-pressed={theme === "light"}
        >
            <HiOutlineSun
                className={`w-4 h-4 text-[var(--amber)] absolute transition-all duration-300 ease-out ${
                    theme === "light"
                        ? "opacity-100 rotate-0 scale-100"
                        : "opacity-0 -rotate-90 scale-50 pointer-events-none"
                }`}
            />
            <HiOutlineMoon
                className={`w-4 h-4 text-[var(--indigo)] absolute transition-all duration-300 ease-out ${
                    theme === "dark"
                        ? "opacity-100 rotate-0 scale-100"
                        : "opacity-0 rotate-90 scale-50 pointer-events-none"
                }`}
            />
        </button>
    );
}
