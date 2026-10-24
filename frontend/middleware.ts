import { NextResponse } from 'next/server';
import type { NextRequest } from 'next/server';

export function middleware(request: NextRequest) {
    const { pathname } = request.nextUrl;
    const adminToken = request.cookies.get('admin_token')?.value;
    const officerToken = request.cookies.get('officer_token')?.value;
    const userRole = request.cookies.get('user_role')?.value;

    const isAdmin = Boolean(adminToken && userRole !== 'officer');
    const isOfficer = Boolean(officerToken && userRole !== 'admin');

    // 1. Admin routes protection
    if (pathname.startsWith('/admin')) {
        // If logged in as officer, strictly block and redirect to officer dashboard
        if (isOfficer && !isAdmin) {
            return NextResponse.redirect(new URL('/officer/dashboard', request.url));
        }

        // If not logged in as admin, redirect to login page
        if (!isAdmin) {
            return NextResponse.redirect(new URL('/login', request.url));
        }
    }

    // 2. Officer routes protection
    if (pathname.startsWith('/officer')) {
        // If logged in as admin, strictly block and redirect to admin dashboard
        if (isAdmin && !isOfficer) {
            return NextResponse.redirect(new URL('/admin/dashboard', request.url));
        }

        // If not logged in as officer, redirect to login page
        if (!isOfficer) {
            return NextResponse.redirect(new URL('/login', request.url));
        }
    }

    return NextResponse.next();
}

export const config = {
    matcher: [
        /*
         * Match all request paths except for the ones starting with:
         * - api (API routes)
         * - _next/static (static files)
         * - _next/image (image optimization files)
         * - favicon.ico (favicon file)
         */
        '/((?!api|_next/static|_next/image|favicon.ico).*)',
    ],
};
