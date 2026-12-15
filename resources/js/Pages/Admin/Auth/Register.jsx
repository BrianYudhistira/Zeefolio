import { Link, useForm } from "@inertiajs/react";
import AdminAuthLayout from "@/Layouts/AdminAuthLayout";
import FormField from "@/Components/UI/FormField";
import PasswordInput from "@/Components/UI/PasswordInput";
import {
    HiOutlineEnvelope,
    HiOutlineUser,
    HiOutlineAtSymbol,
    HiArrowRight,
} from "react-icons/hi2";

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: "",
        username: "",
        email: "",
        password: "",
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route("admin.register.store"), {
            onError: () => reset("password"),
        });
    };

    return (
        <AdminAuthLayout
            headTitle="Create Account"
            subtitle="Create an account to start building your portfolio."
            maxWidthClass="max-w-lg"
            footer={
                <p className="text-xs text-[var(--text-muted)]">
                    Already have an account?{" "}
                    <Link
                        href={route("admin.login")}
                        className="font-medium text-[var(--orange-text)] hover:underline ml-1"
                    >
                        Sign In
                    </Link>
                </p>
            }
        >
            <form onSubmit={handleSubmit} className="space-y-4">
                {/* Name & Username */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <FormField
                        id="register-name"
                        label="Full Name"
                        icon={HiOutlineUser}
                        error={errors.name}
                    >
                        <input
                            id="register-name"
                            type="text"
                            name="name"
                            required
                            autoFocus
                            autoComplete="name"
                            placeholder="Alex Morgan"
                            value={data.name}
                            onChange={(e) => setData("name", e.target.value)}
                            aria-invalid={Boolean(errors.name)}
                            className="admin-input w-full text-sm pl-10 pr-3.5 py-2.5 rounded-lg border outline-none transition-colors"
                        />
                    </FormField>

                    <FormField
                        id="register-username"
                        label="Username"
                        hint="(Optional)"
                        icon={HiOutlineAtSymbol}
                        error={errors.username}
                    >
                        <input
                            id="register-username"
                            type="text"
                            name="username"
                            autoComplete="username"
                            placeholder="alexmorgan"
                            value={data.username}
                            onChange={(e) =>
                                setData("username", e.target.value)
                            }
                            aria-invalid={Boolean(errors.username)}
                            className="admin-input w-full text-sm pl-10 pr-3.5 py-2.5 rounded-lg border outline-none transition-colors"
                        />
                    </FormField>
                </div>

                {/* Email */}
                <FormField
                    id="register-email"
                    label="Email Address"
                    icon={HiOutlineEnvelope}
                    error={errors.email}
                >
                    <input
                        id="register-email"
                        type="email"
                        name="email"
                        required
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
                    id="register-password"
                    label="Password"
                    error={errors.password}
                >
                    <PasswordInput
                        id="register-password"
                        name="password"
                        required
                        minLength={8}
                        autoComplete="new-password"
                        placeholder="Minimum 8 characters"
                        value={data.password}
                        onChange={(e) => setData("password", e.target.value)}
                        hasError={Boolean(errors.password)}
                    />
                </FormField>

                {/* Submit Button */}
                <button
                    type="submit"
                    disabled={processing}
                    className="admin-btn-primary admin-btn-lg w-full transition-colors flex items-center justify-center disabled:opacity-50 cursor-pointer disabled:cursor-not-allowed"
                >
                    <span>
                        {processing ? "Creating Account..." : "Create Account"}
                    </span>
                    <HiArrowRight className="w-4 h-4" />
                </button>
            </form>
        </AdminAuthLayout>
    );
}
