import { NextResponse } from 'next/server';

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const url = searchParams.get('url');

  if (!url) {
    return NextResponse.redirect(new URL('/guide.pdf', request.url));
  }

  try {
    const response = await fetch(url);
    if (!response.ok) {
      return NextResponse.redirect(new URL('/guide.pdf', request.url));
    }
    const blob = await response.blob();
    
    return new NextResponse(blob, {
      headers: {
        'Content-Type': 'application/pdf',
        'Access-Control-Allow-Origin': '*',
      },
    });
  } catch (error) {
    console.error('PDF Proxy Error:', error);
    return NextResponse.redirect(new URL('/guide.pdf', request.url));
  }
}
