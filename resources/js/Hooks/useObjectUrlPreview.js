import { useCallback, useEffect, useRef, useState } from "react";

/**
 * Manage a single Object URL preview with automatic revocation on replacement or unmount.
 */
export function useObjectUrlPreview(initialUrl = null) {
    const [preview, setPreview] = useState(initialUrl);
    const blobUrlRef = useRef(null);

    const revokeCurrent = useCallback(() => {
        if (blobUrlRef.current) {
            URL.revokeObjectURL(blobUrlRef.current);
            blobUrlRef.current = null;
        }
    }, []);

    useEffect(() => revokeCurrent, [revokeCurrent]);

    const selectFile = useCallback(
        (file, fallbackUrl = null) => {
            revokeCurrent();
            if (file) {
                const nextUrl = URL.createObjectURL(file);
                blobUrlRef.current = nextUrl;
                setPreview(nextUrl);
                return nextUrl;
            }
            setPreview(fallbackUrl);
            return fallbackUrl;
        },
        [revokeCurrent]
    );

    const clearPreview = useCallback(() => {
        revokeCurrent();
        setPreview(null);
    }, [revokeCurrent]);

    const resetPreview = useCallback(
        (nextUrl = null) => {
            revokeCurrent();
            setPreview(nextUrl);
        },
        [revokeCurrent]
    );

    return {
        preview,
        selectFile,
        clearPreview,
        resetPreview,
        revokeCurrent,
    };
}

/**
 * Manage a pool of Object URLs (e.g., multi-slide galleries) with automatic unmount cleanup.
 */
export function useObjectUrlPool() {
    const createdUrlsRef = useRef(new Set());

    useEffect(() => {
        const pool = createdUrlsRef.current;
        return () => {
            pool.forEach((url) => URL.revokeObjectURL(url));
            pool.clear();
        };
    }, []);

    const createUrl = useCallback((file) => {
        const url = URL.createObjectURL(file);
        createdUrlsRef.current.add(url);
        return url;
    }, []);

    const revokeUrl = useCallback((url) => {
        if (url && createdUrlsRef.current.has(url)) {
            URL.revokeObjectURL(url);
            createdUrlsRef.current.delete(url);
        }
    }, []);

    const revokeAll = useCallback(() => {
        createdUrlsRef.current.forEach((url) => URL.revokeObjectURL(url));
        createdUrlsRef.current.clear();
    }, []);

    return {
        createUrl,
        revokeUrl,
        revokeAll,
    };
}
