import { Link, useForm } from "@inertiajs/react";
import AdminAuthLayout from "@/Layouts/AdminAuthLayout";
import FormField from "@/Components/UI/FormField";
import PasswordInput from "@/Components/UI/PasswordInput";
import {
    HiOutlineEnvelope,
    HiArrowRight,
    HiCheck,
} from "react-icons/hi2";

export default function Login() {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: "",
        password: "",
        remember: false,
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route("admin.login.store"), {
            onError: () => reset("password"),
        });
    };

    return (
        <AdminAuthLayout
            headTitle="Sign In"
            subtitle="Sign in to manage your portfolio."
            footer={
                <p className="text-xs text-[var(--text-muted)]">
                    Don&apos;t have an account?{" "}
                    <Link
                        href={route("admin.register")}
                        className="font-medium text-[var(--orange-text)] hover:underline ml-1"
                    >
                        Create Account
                    </Link>
                </p>
            }
        >
            <form onSubmit={handleSubmit} className="space-y-4">
                {/* Email */}
                <FormField
                    id="login-email"
                    label="Email Address"
                    icon={HiOutlineEnvelope}
                    error={errors.email}
                >
                    <input
                        id="login-email"
                        type="email"
                        name="email"
                        required
                        autoFocus
                        autoComplete="email"
                        placeholder="you@example.com"
                        value={data.email}
                        onChange={(e) => setData("email", e.target.value)}
                        aria-invalid={Boolean(errors.email)}
                        className="admin-input w-full text-sm pl-10 pr-3.5 py-2.5 rounded-lg border outline-none transition-colors"
                    />
                </FormField>

                {/* Password */}
                <FormField
                    id="login-password"
                    label="Password"
                    error={errors.password}
                >
                    <PasswordInput
                        id="login-password"
                        name="password"
                        required
                        autoComplete="current-password"
                        placeholder="Enter your password"
                        value={data.password}
                        onChange={(e) => setData("password", e.target.value)}
                        hasError={Boolean(errors.password)}
                    />
                </FormField>

                {/* Remember Me */}
                <div className="flex items-center justify-between pt-0.5">
                    <label className="inline-flex items-center gap-2.5 py-1.5 pr-2 cursor-pointer group select-none">
                        <span className="relative flex items-center justify-center">
                            <input
                                type="checkbox"
                                name="remember"
                                checked={data.remember}
                                onChange={(e) =>
                                    setData("remember", e.target.checked)
                                }
                                className="peer sr-only"
                            />
                            <span
                                className={`w-4 h-4 rounded flex items-center justify-center border transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--orange)] ${data.remember
                                    ? "bg-[var(--orange)] border-[var(--orange)] text-[var(--on-accent)]"
                                    : "bg-[var(--bg)] border-[var(--border-strong)] text-transparent group-hover:border-[var(--orange)]"
                                    }`}
                            >
                                <HiCheck className="w-3 h-3 stroke-[2.5]" />
                            </span>
                        </span>
                        <span className="text-xs text-[var(--text-muted)] group-hover:text-[var(--text)] transition-colors">
                            Keep me signed in
                        </span>
                    </label>
                </div>

                {/* Submit Button */}
                <button
                    type="submit"
                    disabled={processing}
                    className="admin-btn-primary admin-btn-lg w-full transition-colors flex items-center justify-center disabled:opacity-50 cursor-pointer disabled:cursor-not-allowed"
                >
                    <span>{processing ? "Signing in..." : "Sign In"}</span>
                    <HiArrowRight className="w-4 h-4" />
                </button>
            </form>
        </AdminAuthLayout>
    );
}
