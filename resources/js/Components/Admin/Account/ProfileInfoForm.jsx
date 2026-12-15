import FormField from "@/Components/UI/FormField";
import {
    HiOutlineUserCircle,
    HiOutlineCamera,
    HiOutlineTrash,
    HiOutlineCheckBadge,
    HiOutlineExclamationTriangle,
    HiOutlineEnvelope,
} from "react-icons/hi2";

export default function ProfileInfoForm({
    profileForm,
    photoPreview,
    isVerified,
    sendingVerification,
    onPhotoChange,
    onRemovePhoto,
    onSendVerification,
    onSubmit,
}) {
    return (
        <form
            onSubmit={onSubmit}
            className="admin-card rounded-xl border p-4 sm:p-6 space-y-4 sm:space-y-5"
        >
            <div>
                <h2 className="text-sm font-semibold text-[var(--text)]">
                    Profile Information
                </h2>
                <p className="hidden sm:block text-xs text-[var(--text-muted)] mt-0.5">
                    Update your account photo, display name, username, and email address.
                </p>
            </div>

            {/* Profile Photo Picker */}
            <div className="flex items-center gap-3.5 sm:gap-4 p-3 sm:p-4 rounded-xl bg-[var(--bg)] border border-[var(--border)]">
                <div className="w-16 h-16 sm:w-20 sm:h-20 rounded-xl bg-[var(--surface)] border border-[var(--border)] overflow-hidden flex items-center justify-center shrink-0">
                    {photoPreview ? (
                        <img
                            src={photoPreview}
                            alt={profileForm.data.name || "Avatar"}
                            className="w-full h-full object-cover"
                        />
                    ) : (
                        <HiOutlineUserCircle className="w-8 h-8 sm:w-10 sm:h-10 text-[var(--text-muted)]" />
                    )}
                </div>

                <div className="flex-1 min-w-0 space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <label
                            htmlFor="account-photo-input"
                            className="admin-btn-secondary admin-btn-sm inline-flex items-center justify-center font-medium cursor-pointer transition-colors focus-within:ring-2 focus-within:ring-[var(--orange)]"
                        >
                            <HiOutlineCamera className="w-3.5 h-3.5" />
                            <span>Change Photo</span>
                            <input
                                id="account-photo-input"
                                type="file"
                                accept="image/jpeg,image/png,image/jpg,image/webp"
                                onChange={onPhotoChange}
                                className="sr-only"
                            />
                        </label>

                        {photoPreview && (
                            <button
                                type="button"
                                onClick={onRemovePhoto}
                                title="Remove photo"
                                aria-label="Remove photo"
                                className="admin-btn-ghost admin-btn-sm admin-btn-mobile-icon inline-flex items-center justify-center font-medium hover:!text-[var(--danger)] hover:!border-[color-mix(in_srgb,var(--danger)_35%,transparent)] cursor-pointer transition-colors"
                            >
                                <HiOutlineTrash className="w-3.5 h-3.5 shrink-0" />
                                <span className="hidden sm:inline">Remove</span>
                            </button>
                        )}
                    </div>
                    <p className="text-[11px] text-[var(--text-muted)]">
                        JPG, PNG, or WEBP. Max 2MB.
                    </p>
                    {profileForm.errors.photo && (
                        <p className="text-xs text-[var(--danger)]">
                            {profileForm.errors.photo}
                        </p>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <FormField
                    id="account-name"
                    label="Full Name"
                    error={profileForm.errors.name}
                >
                    <input
                        id="account-name"
                        type="text"
                        required
                        autoComplete="name"
                        value={profileForm.data.name}
                        onChange={(e) =>
                            profileForm.setData("name", e.target.value)
                        }
                        aria-invalid={Boolean(profileForm.errors.name)}
                        className="admin-input w-full text-sm px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-lg border outline-none transition-colors"
                    />
                </FormField>

                <FormField
                    id="account-username"
                    label="Username"
                    error={profileForm.errors.username}
                >
                    <input
                        id="account-username"
                        type="text"
                        required
                        autoComplete="username"
                        value={profileForm.data.username}
                        onChange={(e) =>
                            profileForm.setData("username", e.target.value)
                        }
                        aria-invalid={Boolean(profileForm.errors.username)}
                        className="admin-input w-full text-sm px-3 py-2 sm:px-3.5 sm:py-2.5 rounded-lg border outline-none transition-colors"
                    />
                </FormField>
            </div>

            <div className="space-y-2">
                <div className="flex items-center justify-between gap-2">
                    <label
                        htmlFor="account-email"
                        className="block text-xs font-medium text-[var(--text)]"
                    >
                        Email Address
                    </label>
                    {isVerified ? (
                        <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-[11px] font-medium text-emerald-300">
                            <HiOutlineCheckBadge className="w-3.5 h-3.5" />
                            <span>Verified</span>
                        </span>
                    ) : (
                        <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/10 border border-amber-500/25 text-[11px] font-medium text-amber-300">
                            <HiOutlineExclamationTriangle className="w-3.5 h-3.5" />
                            <span>Unverified</span>
                        </span>
                    )}
                </div>

                <FormField
                    id="account-email"
                    icon={HiOutlineEnvelope}
                    error={profileForm.errors.email}
                >
                    <input
                        id="account-email"
                        type="email"
                        required
                        autoComplete="email"
                        value={profileForm.data.email}
                        onChange={(e) =>
                            profileForm.setData("email", e.target.value)
                        }
                        aria-invalid={Boolean(profileForm.errors.email)}
                        className="admin-input w-full text-sm pl-10 pr-3.5 py-2 sm:py-2.5 rounded-lg border outline-none transition-colors"
                    />
                </FormField>

                {!isVerified && (
                    <div className="p-3 rounded-lg bg-amber-500/5 border border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <p className="text-xs text-amber-200/90 leading-relaxed">
                            Your email address is not verified yet. Verify it to secure your account.
                        </p>
                        <button
                            type="button"
                            disabled={sendingVerification}
                            onClick={onSendVerification}
                            className="admin-btn-secondary admin-btn-sm inline-flex items-center justify-center font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shrink-0 self-start sm:self-auto"
                        >
                            {sendingVerification
                                ? "Sending..."
                                : "Verify Email"}
                        </button>
                    </div>
                )}
            </div>

            <div className="pt-1 flex justify-end">
                <button
                    type="submit"
                    disabled={profileForm.processing}
                    className="admin-btn-primary admin-btn-lg inline-flex items-center justify-center w-full sm:w-auto transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                >
                    {profileForm.processing ? "Saving..." : "Save Profile"}
                </button>
            </div>
        </form>
    );
}
