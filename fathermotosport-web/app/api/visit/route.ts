import { NextResponse, type NextRequest } from "next/server";

/**
 * Recibe la llegada que manda lib/attribution.ts y la reenvía a la API con el país
 * (cabecera de Vercel) y el tipo de dispositivo. Va por el mismo dominio para que los
 * bloqueadores de anuncios no la corten como a los píxeles.
 */
const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "https://api.fathermotosport.com/api/v1";
const BOT = /bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp|telegram|python|curl|wget/i;

export async function POST(req: NextRequest) {
  const ua = req.headers.get("user-agent") ?? "";
  if (!ua || BOT.test(ua)) return new NextResponse(null, { status: 204 });

  let datos: Record<string, unknown>;
  try {
    datos = (await req.json()) as Record<string, unknown>;
  } catch {
    return new NextResponse(null, { status: 204 });
  }

  const dispositivo = /ipad|tablet/i.test(ua) ? "tablet" : /mobi|android|iphone/i.test(ua) ? "mobile" : "desktop";
  const pais = req.headers.get("x-vercel-ip-country") ?? undefined;
  // Para el límite de peticiones de la API (todas salen de Vercel): la IP real del visitante.
  const ip = (req.headers.get("x-forwarded-for") ?? "").split(",")[0].trim();

  try {
    await fetch(`${API_URL}/visits`, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json", ...(ip ? { "X-Visitor-Ip": ip } : {}) },
      body: JSON.stringify({ ...datos, device: dispositivo, country: pais }),
      cache: "no-store",
    });
  } catch {
    // La medición nunca rompe la tienda.
  }
  return new NextResponse(null, { status: 204 });
}
