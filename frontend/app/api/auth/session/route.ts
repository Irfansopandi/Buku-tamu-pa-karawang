import { cookies } from "next/headers";
import { NextResponse } from "next/server";

export async function GET() {
    const cookieStore = await cookies();
    const adminToken = cookieStore.get("admin_token")?.value;
    const officerToken = cookieStore.get("officer_token")?.value;
    const userRole = cookieStore.get("user_role")?.value;

    let activeRole: "admin" | "officer" | null = null;

    if (adminToken && userRole === "admin") {
        activeRole = "admin";
    } else if (officerToken && userRole === "officer") {
        activeRole = "officer";
    }

    return NextResponse.json(
        {
            authenticated: activeRole !== null,
            role: activeRole,
        },
        {
            headers: {
                "Cache-Control": "no-store, no-cache, must-revalidate, proxy-revalidate",
            },
        }
    );
}
