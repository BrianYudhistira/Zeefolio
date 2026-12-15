import { useCallback, useEffect, useRef } from "react";

/**
 * Return a debounced runner with automatic cleanup on unmount.
 */
export function useDebouncedCallback(callback, delayMs = 300) {
    const callbackRef = useRef(callback);
    const timerRef = useRef(null);

    useEffect(() => {
        callbackRef.current = callback;
    }, [callback]);

    const cancel = useCallback(() => {
        if (timerRef.current) {
            clearTimeout(timerRef.current);
            timerRef.current = null;
        }
    }, []);

    useEffect(() => cancel, [cancel]);

    const run = useCallback(
        (...args) => {
            cancel();
            timerRef.current = setTimeout(() => {
                timerRef.current = null;
                callbackRef.current?.(...args);
            }, delayMs);
        },
        [cancel, delayMs]
    );

    return { run, cancel };
}
