"use server";

import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { fetchApiServer } from "./server-api";
import { ApiError, UnifiedLoginResponse, LoginResponse, AdminUser, OfficerUser } from "./types";

const COOKIE_OPTIONS = {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax" as const,
    path: "/",
};

/**
 * Unified login action: automatically authenticates user, detects role (admin / officer),
 * isolates sessions so roles never leak or cross-contaminate, and redirects to appropriate dashboard.
 */
export async function loginAction(prevState: unknown, formData: FormData) {
    const email = formData.get("email") as string;
    const password = formData.get("password") as string;

    if (!email || !password) {
        return { error: "Email dan kata sandi wajib diisi." };
    }

    let role: "admin" | "officer";

    try {
        const response: UnifiedLoginResponse = await fetchApiServer("/api/login", "public", {
            method: "POST",
            body: JSON.stringify({ email: email.trim(), password }),
        });

        role = response.role;
        const cookieStore = await cookies();

        if (role === "admin") {
            // Set Admin session cookies
            cookieStore.set("admin_token", response.token, COOKIE_OPTIONS);
            cookieStore.set("admin_name", response.user.name, COOKIE_OPTIONS);
            cookieStore.set("user_role", "admin", COOKIE_OPTIONS);

            // Clean up officer cookies to ensure strict role isolation
            cookieStore.delete("officer_token");
            cookieStore.delete("officer_name");
        } else {
            // Set Officer session cookies
            cookieStore.set("officer_token", response.token, COOKIE_OPTIONS);
            cookieStore.set("officer_name", response.user.name, COOKIE_OPTIONS);
            cookieStore.set("user_role", "officer", COOKIE_OPTIONS);

            // Clean up admin cookies to ensure strict role isolation
            cookieStore.delete("admin_token");
            cookieStore.delete("admin_name");
        }
    } catch (err: unknown) {
        if (err instanceof ApiError) {
            return { error: err.message };
        }
        return { error: "Terjadi kesalahan yang tidak terduga. Silakan coba lagi." };
    }

    if (role === "admin") {
        redirect("/admin/dashboard?login=success");
    } else {
        redirect("/officer/dashboard?login=success");
    }
}

export async function loginAdminAction(prevState: unknown, formData: FormData) {
    const email = formData.get("email") as string;
    const password = formData.get("password") as string;

    if (!email || !password) {
        return { error: "Email dan kata sandi wajib diisi." };
    }

    try {
        const response: LoginResponse<AdminUser> = await fetchApiServer("/api/login/admin", "public", {
            method: "POST",
            body: JSON.stringify({ email: email.trim(), password }),
        });

        const cookieStore = await cookies();
        cookieStore.set("admin_token", response.token, COOKIE_OPTIONS);
        cookieStore.set("admin_name", response.user.name, COOKIE_OPTIONS);
        cookieStore.set("user_role", "admin", COOKIE_OPTIONS);

        // Strict isolation: remove any existing officer token
        cookieStore.delete("officer_token");
        cookieStore.delete("officer_name");
    } catch (err: unknown) {
        if (err instanceof ApiError) {
            return { error: err.message };
        }
        return { error: "Terjadi kesalahan yang tidak terduga. Silakan coba lagi." };
    }

    redirect("/admin/dashboard?login=success");
}

export async function loginOfficerAction(prevState: unknown, formData: FormData) {
    const email = formData.get("email") as string;
    const password = formData.get("password") as string;

    if (!email || !password) {
        return { error: "Email dan kata sandi wajib diisi." };
    }

    try {
        const response: LoginResponse<OfficerUser> = await fetchApiServer("/api/login/officer", "public", {
            method: "POST",
            body: JSON.stringify({ email: email.trim(), password }),
        });

        const cookieStore = await cookies();
        cookieStore.set("officer_token", response.token, COOKIE_OPTIONS);
        cookieStore.set("officer_name", response.user.name, COOKIE_OPTIONS);
        cookieStore.set("user_role", "officer", COOKIE_OPTIONS);

        // Strict isolation: remove any existing admin token
        cookieStore.delete("admin_token");
        cookieStore.delete("admin_name");
    } catch (err: unknown) {
        if (err instanceof ApiError) {
            return { error: err.message };
        }
        return { error: "Terjadi kesalahan yang tidak terduga. Silakan coba lagi." };
    }

    redirect("/officer/dashboard?login=success");
}

export async function logoutAdminAction() {
    try {
        await fetchApiServer("/api/admin/logout", "admin", { method: "POST" });
    } catch {
        // Even if the token is already invalid (401), we proceed to clear it.
    }

    const cookieStore = await cookies();
    cookieStore.delete("admin_token");
    cookieStore.delete("admin_name");
    cookieStore.delete("user_role");
    cookieStore.delete("officer_token");
    cookieStore.delete("officer_name");
    
    redirect("/login");
}

export async function logoutOfficerAction() {
    try {
        await fetchApiServer("/api/officer/logout", "officer", { method: "POST" });
    } catch {
        // Even if the token is already invalid (401), we proceed to clear it.
    }

    const cookieStore = await cookies();
    cookieStore.delete("officer_token");
    cookieStore.delete("officer_name");
    cookieStore.delete("user_role");
    cookieStore.delete("admin_token");
    cookieStore.delete("admin_name");
    
    redirect("/login");
}
