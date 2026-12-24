import { NextRequest } from "next/server";

/**
 * Fotos en el mismo dominio de la tienda: /media/... → API /storage/...
 *
 * Antes era un rewrite con cabeceras de caché forzadas para TODO status. Cuando Hostinger
 * respondía 429 (ráfaga de ~20 fotos de una página de producto), Vercel guardaba ese 429
 * durante 30 días y la foto quedaba rota para todos. Ahora solo se cachea un 200: ante un
 * 429/5xx se reintenta unas veces y, si sigue fallando, se responde SIN caché.
 */
export const runtime = "nodejs";

const ORIGEN = "https://api.fathermotosport.com/storage/";
const IMAGEN = /\.(jpe?g|png|webp|avif|gif|svg)$/i;
const REINTENTOS = 4;

const esperar = (ms: number) => new Promise((r) => setTimeout(r, ms));

export async function GET(_req: NextRequest, { params }: { params: { path: string[] } }) {
  const segmentos = params.path ?? [];
  if (segmentos.length === 0 || segmentos.some((s) => s === ".." || s === "." || s.includes("\\") || s === "")) {
    return new Response("Not found", { status: 404, headers: { "Cache-Control": "no-store" } });
  }

  const destino = ORIGEN + segmentos.map(encodeURIComponent).join("/");

  // Videos y otros archivos pesados: directo al origen, sin pasar por una función.
  if (!IMAGEN.test(segmentos[segmentos.length - 1])) {
    return Response.redirect(destino, 307);
  }

  let respuesta: Response | null = null;
  for (let intento = 0; intento < REINTENTOS; intento++) {
    try {
      respuesta = await fetch(destino, { cache: "no-store" });
    } catch {
      respuesta = null;
    }
    if (respuesta && respuesta.status !== 429 && respuesta.status < 500) break;
    await esperar(300 * (intento + 1) + Math.floor(Math.random() * 250));
  }

  if (respuesta && respuesta.ok) {
    const cabeceras = new Headers();
    for (const nombre of ["content-type", "content-length", "etag", "last-modified"]) {
      const valor = respuesta.headers.get(nombre);
      if (valor) cabeceras.set(nombre, valor);
    }
    cabeceras.set("Cache-Control", "public, max-age=604800, immutable");
    cabeceras.set("Vercel-CDN-Cache-Control", "public, max-age=2592000");
    return new Response(respuesta.body, { status: 200, headers: cabeceras });
  }

  const status = respuesta && respuesta.status === 404 ? 404 : 503;
  return new Response(null, { status, headers: { "Cache-Control": "no-store", "Retry-After": "2" } });
}
