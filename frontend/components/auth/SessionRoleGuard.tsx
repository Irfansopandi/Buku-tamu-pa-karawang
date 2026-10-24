"use client";

import { useEffect, useRef } from "react";

interface SessionRoleGuardProps {
    requiredRole: "admin" | "officer";
}

const AUTH_CHANNEL_NAME = "pa_karawang_auth_channel";
const STORAGE_KEY = "pa_auth_role";

export default function SessionRoleGuard({ requiredRole }: SessionRoleGuardProps) {
    const isRedirectingRef = useRef(false);

    useEffect(() => {
        const triggerRedirectToLogin = () => {
            if (isRedirectingRef.current) return;
            isRedirectingRef.current = true;
            // Immediate full navigation to login
            window.location.replace("/login");
        };

        // 1. Initial sync: Declare this tab's role
        try {
            localStorage.setItem(STORAGE_KEY, requiredRole);
        } catch {
            // Ignore localStorage errors (e.g. private mode restrictions)
        }

        // 2. Setup BroadcastChannel for instant cross-tab messaging
        let channel: BroadcastChannel | null = null;
        if (typeof BroadcastChannel !== "undefined") {
            try {
                channel = new BroadcastChannel(AUTH_CHANNEL_NAME);
                // Broadcast that this tab is active with this role
                channel.postMessage({
                    type: "ROLE_SET",
                    role: requiredRole,
                    timestamp: Date.now(),
                });

                channel.onmessage = (event) => {
                    const data = event.data;
                    if (!data) return;

                    // If another tab logged in with a different role or logged out
                    if (data.type === "ROLE_SET" && data.role !== requiredRole) {
                        triggerRedirectToLogin();
                    } else if (data.type === "LOGOUT") {
                        triggerRedirectToLogin();
                    }
                };
            } catch {
                // BroadcastChannel fallback
            }
        }

        // 3. Storage event listener (fires when other tabs change localStorage)
        const handleStorageChange = (e: StorageEvent) => {
            if (e.key === STORAGE_KEY) {
                if (!e.newValue || e.newValue !== requiredRole) {
                    triggerRedirectToLogin();
                }
            }
        };
        window.addEventListener("storage", handleStorageChange);

        // 4. Verify session with server cookies and localStorage
        const verifySession = async () => {
            if (isRedirectingRef.current) return;

            // Immediate fast-check via localStorage
            try {
                const storedRole = localStorage.getItem(STORAGE_KEY);
                if (storedRole && storedRole !== requiredRole) {
                    triggerRedirectToLogin();
                    return;
                }
            } catch {
                // ignore
            }

            // Authoritative server check against active HttpOnly cookies
            try {
                const res = await fetch("/api/auth/session", {
                    method: "GET",
                    cache: "no-store",
                    headers: {
                        "Cache-Control": "no-cache, no-store, must-revalidate",
                    },
                });

                if (res.ok) {
                    const data = await res.json();
                    if (!data.authenticated || data.role !== requiredRole) {
                        triggerRedirectToLogin();
                    }
                } else if (res.status === 401 || res.status === 403) {
                    triggerRedirectToLogin();
                }
            } catch {
                // In case of network glitch, keep existing UI until next focus check
            }
        };

        // 5. Check when user switches to this tab (focus / visibilitychange)
        const handleFocus = () => {
            verifySession();
        };

        const handleVisibilityChange = () => {
            if (document.visibilityState === "visible") {
                verifySession();
            }
        };

        window.addEventListener("focus", handleFocus);
        document.addEventListener("visibilitychange", handleVisibilityChange);

        // 6. Periodic heartbeat check (every 2 seconds)
        const intervalId = setInterval(() => {
            try {
                const storedRole = localStorage.getItem(STORAGE_KEY);
                if (storedRole && storedRole !== requiredRole) {
                    triggerRedirectToLogin();
                }
            } catch {
                // ignore
            }
        }, 2000);

        // Run check on mount as well
        verifySession();

        return () => {
            window.removeEventListener("storage", handleStorageChange);
            window.removeEventListener("focus", handleFocus);
            document.removeEventListener("visibilitychange", handleVisibilityChange);
            clearInterval(intervalId);
            if (channel) {
                channel.close();
            }
        };
    }, [requiredRole]);

    return null;
}
