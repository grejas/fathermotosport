import createMiddleware from "next-intl/middleware";
import { NextRequest, NextResponse } from "next/server";

const intl = createMiddleware({
  locales: ["es", "pt", "en"],
  defaultLocale: "es",
  localePrefix: "as-needed",
});

const SOPORTADOS = new Set(["es", "pt", "en"]);
const PAISES_ES = new Set(["MX", "CO", "PE", "CL", "AR", "EC", "BO", "UY", "PY", "VE", "CR", "GT", "SV", "HN", "NI", "PA", "DO", "CU", "ES"]);
const PAISES_PT = new Set(["BR", "PT", "AO", "MZ"]);

/**
 * Primera visita sin idioma elegido: next-intl ya respeta el idioma del navegador (es/pt/en).
 * Si el navegador viene en otro idioma (alemán, francés, italiano…), se decide por el país del
 * visitante: Brasil/Portugal → portugués, Latinoamérica/España → español y el resto del mundo →
 * inglés (antes caían en español). Sin Accept-Language (buscadores) no se toca nada.
 */
function idiomaPorRegion(req: NextRequest): "es" | "pt" | "en" | null {
  if (req.cookies.has("NEXT_LOCALE")) return null;
  if (/^\/(es|pt|en)(\/|$)/.test(req.nextUrl.pathname)) return null;
  const accept = req.headers.get("accept-language");
  if (!accept) return null;
  const idiomas = accept.split(",").map((p) => p.trim().split(";")[0].split("-")[0].toLowerCase());
  if (idiomas.some((l) => SOPORTADOS.has(l))) return null;
  const pais = (req.headers.get("x-vercel-ip-country") ?? "").toUpperCase();
  if (PAISES_PT.has(pais)) return "pt";
  if (PAISES_ES.has(pais)) return "es";
  return "en";
}

export default function middleware(req: NextRequest) {
  const loc = idiomaPorRegion(req);
  if (loc && loc !== "es") {
    const url = req.nextUrl.clone();
    url.pathname = `/${loc}${url.pathname === "/" ? "" : url.pathname}`;
    const res = NextResponse.redirect(url, 307);
    res.cookies.set("NEXT_LOCALE", loc, { path: "/", maxAge: 31_536_000, sameSite: "lax" });
    return conPais(req, res);
  }
  return conPais(req, intl(req));
}

/**
 * Cookie fms_geo con el país de la IP (cabecera de Vercel): la ficha y el checkout la usan
 * para mostrar la fecha de llegada de ese país. No es dato personal (solo el código ISO).
 */
function conPais(req: NextRequest, res: NextResponse): NextResponse {
  const pais = (req.headers.get("x-vercel-ip-country") ?? "").toUpperCase();
  if (/^[A-Z]{2}$/.test(pais) && req.cookies.get("fms_geo")?.value !== pais) {
    res.cookies.set("fms_geo", pais, { path: "/", maxAge: 2_592_000, sameSite: "lax" });
  }
  return res;
}

export const config = {
  matcher: ["/((?!api|_next|.*\\..*).*)"],
};
