import { HiOutlineLockClosed } from "react-icons/hi2";
import FormField from "@/Components/UI/FormField";
import PasswordInput from "@/Components/UI/PasswordInput";

export default function UpdatePasswordForm({ passwordForm, onSubmit }) {
    return (
        <form
            onSubmit={onSubmit}
            className="admin-card rounded-xl border p-4 sm:p-6 space-y-4"
        >
            <div className="flex items-center gap-2">
                <HiOutlineLockClosed className="w-4 h-4 text-[var(--amber)]" />
                <div>
                    <h2 className="text-sm font-semibold text-[var(--text)]">
                        Change Password
                    </h2>
                    <p className="hidden sm:block text-xs text-[var(--text-muted)] mt-0.5">
                        Use a strong password with at least 8 characters.
                    </p>
                </div>
            </div>

            <div className="space-y-3 sm:space-y-4">
                <FormField
                    id="password-current"
                    label="Current Password"
                    error={passwordForm.errors.current_password}
                >
                    <PasswordInput
                        id="password-current"
                        name="current_password"
                        required
                        autoComplete="current-password"
                        showLeadingIcon={false}
                        className="py-2 sm:py-2.5"
                        value={passwordForm.data.current_password}
                        onChange={(e) =>
                            passwordForm.setData(
                                "current_password",
                                e.target.value
                            )
                        }
                        placeholder="Enter current password"
                        hasError={Boolean(
                            passwordForm.errors.current_password
                        )}
                    />
                </FormField>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 gap-3 sm:gap-4">
                    <FormField
                        id="password-new"
                        label="New Password"
                        error={passwordForm.errors.password}
                    >
                        <PasswordInput
                            id="password-new"
                            name="password"
                            required
                            minLength={8}
                            autoComplete="new-password"
                            showLeadingIcon={false}
                            className="py-2 sm:py-2.5"
                            value={passwordForm.data.password}
                            onChange={(e) =>
                                passwordForm.setData("password", e.target.value)
                            }
                            placeholder="Min. 8 characters"
                            hasError={Boolean(passwordForm.errors.password)}
                        />
                    </FormField>

                    <FormField
                        id="password-confirm"
                        label="Confirm New Password"
                        error={passwordForm.errors.password_confirmation}
                    >
                        <PasswordInput
                            id="password-confirm"
                            name="password_confirmation"
                            required
                            minLength={8}
                            autoComplete="new-password"
                            showLeadingIcon={false}
                            className="py-2 sm:py-2.5"
                            value={passwordForm.data.password_confirmation}
                            onChange={(e) =>
                                passwordForm.setData(
                                    "password_confirmation",
                                    e.target.value
                                )
                            }
                            placeholder="Repeat new password"
                            hasError={Boolean(
                                passwordForm.errors.password_confirmation
                            )}
                        />
                    </FormField>
                </div>
            </div>

            <div className="pt-1 flex justify-end">
                <button
                    type="submit"
                    disabled={passwordForm.processing}
                    className="admin-btn-secondary admin-btn-lg inline-flex items-center justify-center w-full sm:w-auto font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                >
                    {passwordForm.processing
                        ? "Updating..."
                        : "Update Password"}
                </button>
            </div>
        </form>
    );
}
