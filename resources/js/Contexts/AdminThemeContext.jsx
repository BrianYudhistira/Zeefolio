import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useRef,
    useState,
} from "react";

const STORAGE_KEY = "zeefolio-admin-theme";
const TRANSITION_DURATION_MS = 420;

const AdminThemeContext = createContext(null);

function readStoredTheme() {
    if (typeof window === "undefined") return "dark";
    try {
        return window.localStorage.getItem(STORAGE_KEY) === "light"
            ? "light"
            : "dark";
    } catch {
        return "dark";
    }
}

export function AdminThemeProvider({ children }) {
    const [theme, setTheme] = useState(readStoredTheme);
    const [isTransitioning, setIsTransitioning] = useState(false);
    const transitionTimerRef = useRef(null);

    useEffect(() => {
        if (typeof document !== "undefined") {
            document.documentElement.dataset.adminTheme = theme;
        }
        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            // Ignore storage write errors (e.g. private browsing)
        }
    }, [theme]);

    useEffect(() => {
        return () => {
            if (transitionTimerRef.current) {
                clearTimeout(transitionTimerRef.current);
            }
        };
    }, []);

    const toggleTheme = useCallback(() => {
        if (transitionTimerRef.current) {
            clearTimeout(transitionTimerRef.current);
        }

        setIsTransitioning(true);
        setTheme((prev) => (prev === "dark" ? "light" : "dark"));

        transitionTimerRef.current = setTimeout(() => {
            setIsTransitioning(false);
            transitionTimerRef.current = null;
        }, TRANSITION_DURATION_MS);
    }, []);

    const value = useMemo(
        () => ({
            theme,
            isLight: theme === "light",
            isTransitioning,
            toggleTheme,
        }),
        [theme, isTransitioning, toggleTheme]
    );

    return (
        <AdminThemeContext.Provider value={value}>
            {children}
        </AdminThemeContext.Provider>
    );
}

export function useAdminTheme() {
    const ctx = useContext(AdminThemeContext);
    if (ctx) {
        return ctx;
    }

    return {
        theme: readStoredTheme(),
        isLight: readStoredTheme() === "light",
        isTransitioning: false,
        toggleTheme: () => {},
    };
}
