/**
 * Smoothly scroll to a target element or ID on mobile/tablet viewports (< lg).
 */
export function scrollToElementOnMobile(target, block = "start") {
    if (typeof window === "undefined" || window.innerWidth >= 1024) {
        return;
    }

    requestAnimationFrame(() => {
        const element =
            typeof target === "string"
                ? document.getElementById(target)
                : target?.current || target;

        element?.scrollIntoView({
            behavior: "smooth",
            block,
        });
    });
}
