import { useCallback, useState } from "react";
import { router } from "@inertiajs/react";

/**
 * Reusable state machine for confirm-delete modals and Inertia DELETE requests.
 */
export function useConfirmDelete() {
    const [target, setTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);

    const requestDelete = useCallback((item) => {
        setTarget(item);
    }, []);

    const cancelDelete = useCallback(() => {
        setTarget((current) => (deleting ? current : null));
    }, [deleting]);

    const confirmDelete = useCallback(
        (url, options = {}) => {
            if (!target || deleting || !url) return;
            const deletingTarget = target;
            setDeleting(true);

            router.delete(url, {
                preserveScroll: true,
                onSuccess: () => {
                    options.onSuccess?.(deletingTarget);
                    setTarget(null);
                },
                onError: (errors) => {
                    options.onError?.(errors, deletingTarget);
                },
                onFinish: () => {
                    setDeleting(false);
                    options.onFinish?.(deletingTarget);
                },
            });
        },
        [target, deleting]
    );

    return {
        target,
        deleting,
        requestDelete,
        cancelDelete,
        confirmDelete,
    };
}
