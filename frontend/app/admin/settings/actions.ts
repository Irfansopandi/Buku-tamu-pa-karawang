"use server";

import { cookies } from "next/headers";
import { revalidatePath } from "next/cache";

const getNormalizedApiUrl = () => {
    let url = process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000";
    if (url.endsWith('/')) url = url.slice(0, -1);
    if (!url.endsWith('/api')) url += '/api';
    return url;
};

export async function getAdminTokenAction() {
    const cookieStore = await cookies();
    return cookieStore.get("admin_token")?.value || null;
}

export async function revalidatePublicGuideAction() {
    revalidatePath('/');
    revalidatePath('/admin/settings/public-guide');
    return { success: true };
}

export async function getSettingsAction() {
    try {
        const apiUrl = getNormalizedApiUrl();
        const response = await fetch(`${apiUrl}/settings`, {
            cache: 'no-store'
        });
        const data = await response.json();
        if (response.ok && data.success) {
            return data.data;
        }
        return {};
    } catch (error) {
        console.error("Error fetching settings:", error);
        return {};
    }
}

export async function updatePublicGuideAction(formData: FormData) {
    const cookieStore = await cookies();
    const token = cookieStore.get("admin_token")?.value;
    if (!token) return { success: false, message: "Unauthorized" };

    try {
        const apiUrl = getNormalizedApiUrl();
        const response = await fetch(`${apiUrl}/admin/settings/public-guide`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
            },
            body: formData,
        });

        const data = await response.json();

        if (response.ok && data.success) {
            revalidatePath('/');
            revalidatePath('/admin/settings/public-guide');
            return { success: true, message: data.message };
        }

        return { 
            success: false, 
            message: data.message || "Gagal menyimpan pengaturan",
            errors: data.errors 
        };
    } catch (error) {
        console.error("Error updating public guide settings:", error);
        return { success: false, message: "Terjadi kesalahan sistem." };
    }
}
