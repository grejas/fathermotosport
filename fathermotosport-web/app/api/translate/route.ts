import { NextResponse } from "next/server";
import { IDIOMAS_TRADUCIBLES, traducirConGoogleServidor } from "@/lib/utils/translate";

/**
 * Traducción es → pt/en para los componentes de cliente (el navegador no puede llamar
 * a Google directo por CORS). Solo traduce desde español a los idiomas de la tienda y
 * con un tope de largo, para que no sirva de traductor gratis a terceros.
 */
const MAX_CHARS = 12000;

export async function POST(req: Request) {
  let body: { q?: unknown; tl?: unknown };
  try {
    body = await req.json();
  } catch {
    return NextResponse.json({ error: "JSON inválido" }, { status: 400 });
  }
  const { q, tl } = body;
  if (typeof q !== "string" || !q.trim() || q.length > MAX_CHARS) {
    return NextResponse.json({ error: "texto inválido" }, { status: 400 });
  }
  if (typeof tl !== "string" || !(IDIOMAS_TRADUCIBLES as readonly string[]).includes(tl)) {
    return NextResponse.json({ error: "idioma no soportado" }, { status: 400 });
  }
  try {
    const text = await traducirConGoogleServidor(q, tl);
    return NextResponse.json({ text }, { headers: { "Cache-Control": "private, max-age=86400" } });
  } catch {
    return NextResponse.json({ error: "traducción no disponible" }, { status: 502 });
  }
}
