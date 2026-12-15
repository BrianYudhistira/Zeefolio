import {
    HiOutlineInformationCircle,
    HiOutlineExclamationTriangle,
    HiOutlineXCircle,
    HiOutlineShieldCheck,
} from "react-icons/hi2";

export function getLogTypeMeta(type) {
    switch (String(type || "info").toLowerCase()) {
        case "admin":
            return {
                label: "admin",
                badge: "bg-purple-500/10 border-purple-500/25 text-purple-300",
                icon: HiOutlineShieldCheck,
            };
        case "error":
        case "critical":
        case "emergency":
            return {
                label: type || "error",
                badge: "bg-red-500/10 border-red-500/25 text-red-400",
                icon: HiOutlineXCircle,
            };
        case "warning":
        case "alert":
            return {
                label: type || "warning",
                badge: "bg-amber-500/10 border-amber-500/25 text-amber-300",
                icon: HiOutlineExclamationTriangle,
            };
        default:
            return {
                label: type || "info",
                badge: "bg-emerald-500/10 border-emerald-500/25 text-emerald-400",
                icon: HiOutlineInformationCircle,
            };
    }
}
