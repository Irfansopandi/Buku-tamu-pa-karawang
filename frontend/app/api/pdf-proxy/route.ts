import { NextResponse } from 'next/server';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const url = searchParams.get('url');

  if (!url) {
    return NextResponse.redirect(new URL('/guide.pdf', request.url));
  }

  // If already pointing to static local guide.pdf, redirect directly
  if (url === '/guide.pdf' || url.endsWith('/guide.pdf')) {
    return NextResponse.redirect(new URL('/guide.pdf', request.url));
  }

  try {
    const upstreamRes = await fetch(url, {
      headers: {
        'Accept': 'application/pdf,*/*',
      },
    });

    if (!upstreamRes.ok || !upstreamRes.body) {
      console.warn(`PDF Proxy upstream fetch status ${upstreamRes.status}, falling back to /guide.pdf`);
      return NextResponse.redirect(new URL('/guide.pdf', request.url));
    }

    // Stream response to bypass Vercel's 4.5 MB unstreamed serverless payload limit
    return new NextResponse(upstreamRes.body as any, {
      status: 200,
      headers: {
        'Content-Type': upstreamRes.headers.get('content-type') || 'application/pdf',
        'Content-Disposition': 'inline; filename="panduan.pdf"',
        'Access-Control-Allow-Origin': '*',
        'Cache-Control': 'public, max-age=3600, s-maxage=86400',
      },
    });
  } catch (error) {
    console.error('PDF Proxy Stream Error:', error);
    return NextResponse.redirect(new URL('/guide.pdf', request.url));
  }
}
