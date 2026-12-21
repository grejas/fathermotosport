/**
 * De dónde llega cada visita (y después cada venta): Google, Bing, Instagram, TikTok,
 * YouTube, WhatsApp, anuncios, correo, IA, otros sitios o directo.
 *
 * Cómo se decide, en este orden:
 *  1. Ids de clic de anuncios (gclid, ttclid, msclkid…): "Búsqueda pagada" / "Redes (anuncios)".
 *  2. UTM (utm_source / utm_medium): lo que pusimos en el enlace manda.
 *  3. El sitio de donde vino (document.referrer): google.com → Google orgánico, etc.
 *  4. Nada de lo anterior: "Directo" (escribió la dirección, favorito o app sin referrer).
 *
 * Se guarda el PRIMER origen (90 días) y el ÚLTIMO origen que no fue "Directo", como hace
 * Google Analytics. Cada sesión nueva manda una visita a /api/visit; con consentimiento de
 * analítica va con un id anónimo de visitante, sin él va sin ningún id.
 */

export type Canal =
  | "busqueda_organica"
  | "busqueda_pagada"
  | "redes_sociales"
  | "redes_anuncios"
  | "video"
  | "mensajeria"
  | "email"
  | "ia"
  | "referencia"
  | "directo";

export interface Origen {
  canal: Canal;
  /** Fuente normalizada: google, instagram, tiktok, youtube, whatsapp, chatgpt… */
  fuente: string;
  medio?: string;
  campana?: string;
  contenido?: string;
  termino?: string;
  /** Dominio de donde vino (sin www). */
  referrer?: string;
  /** Página de entrada. */
  landing: string;
  /** Tipo de id de clic de anuncio, si vino de un anuncio. */
  clic?: string;
  /** Momento (ISO). */
  at: string;
}

const KEY_PRIMERO = "fms-origen-1";
const KEY_ULTIMO = "fms-origen-u";
const KEY_SESION = "fms-origen-s";
const KEY_VISITANTE = "fms-vid";
const DIAS_PRIMERO = 90;

/** Dominio → [fuente, canal]. Se busca por sufijo (l.instagram.com → instagram.com). */
const SITIOS: [RegExp, string, Canal][] = [
  // Primero los subdominios que si no caerían en "google"/"yahoo".
  [/(^|\.)mail\.google\.com$|(^|\.)outlook\.(live|office)\.com$|(^|\.)mail\.yahoo\.com$/, "correo", "email"],
  [/(^|\.)gemini\.google\.com$/, "gemini", "ia"],
  [/(^|\.)google\.[a-z.]+$/, "google", "busqueda_organica"],
  [/(^|\.)bing\.com$/, "bing", "busqueda_organica"],
  [/(^|\.)search\.yahoo\.[a-z.]+$|(^|\.)yahoo\.[a-z.]+$/, "yahoo", "busqueda_organica"],
  [/(^|\.)duckduckgo\.com$/, "duckduckgo", "busqueda_organica"],
  [/(^|\.)yandex\.[a-z.]+$/, "yandex", "busqueda_organica"],
  [/(^|\.)baidu\.com$/, "baidu", "busqueda_organica"],
  [/(^|\.)ecosia\.org$/, "ecosia", "busqueda_organica"],
  [/(^|\.)search\.brave\.com$/, "brave", "busqueda_organica"],
  [/(^|\.)naver\.com$/, "naver", "busqueda_organica"],
  [/(^|\.)instagram\.com$/, "instagram", "redes_sociales"],
  [/(^|\.)facebook\.com$|(^|\.)fb\.com$|(^|\.)fb\.me$/, "facebook", "redes_sociales"],
  [/(^|\.)tiktok\.com$/, "tiktok", "redes_sociales"],
  [/(^|\.)threads\.net$/, "threads", "redes_sociales"],
  [/(^|\.)t\.co$|(^|\.)x\.com$|(^|\.)twitter\.com$/, "x", "redes_sociales"],
  [/(^|\.)pinterest\.[a-z.]+$|(^|\.)pin\.it$/, "pinterest", "redes_sociales"],
  [/(^|\.)reddit\.com$/, "reddit", "redes_sociales"],
  [/(^|\.)linkedin\.com$|(^|\.)lnkd\.in$/, "linkedin", "redes_sociales"],
  [/(^|\.)linktr\.ee$/, "linktree", "redes_sociales"],
  [/(^|\.)youtube\.com$|(^|\.)youtu\.be$/, "youtube", "video"],
  [/(^|\.)twitch\.tv$/, "twitch", "video"],
  [/(^|\.)whatsapp\.com$|(^|\.)wa\.me$|(^|\.)l\.wl\.co$/, "whatsapp", "mensajeria"],
  [/(^|\.)t\.me$|(^|\.)telegram\.org$/, "telegram", "mensajeria"],
  [/(^|\.)messenger\.com$/, "messenger", "mensajeria"],
  [/(^|\.)chatgpt\.com$|(^|\.)chat\.openai\.com$/, "chatgpt", "ia"],
  [/(^|\.)perplexity\.ai$/, "perplexity", "ia"],
  [/(^|\.)claude\.ai$/, "claude", "ia"],
  [/(^|\.)copilot\.microsoft\.com$/, "copilot", "ia"],
];

/** utm_source escrito a mano (ig, IG, Instagram…) → fuente normalizada. */
const ALIAS_FUENTE: Record<string, string> = {
  ig: "instagram",
  insta: "instagram",
  fb: "facebook",
  meta: "facebook",
  tt: "tiktok",
  yt: "youtube",
  wa: "whatsapp",
  wpp: "whatsapp",
  twitter: "x",
  gmail: "correo",
  mail: "correo",
  newsletter: "correo",
};

const CANAL_DE_FUENTE: Record<string, Canal> = {
  google: "busqueda_organica",
  bing: "busqueda_organica",
  yahoo: "busqueda_organica",
  duckduckgo: "busqueda_organica",
  instagram: "redes_sociales",
  facebook: "redes_sociales",
  tiktok: "redes_sociales",
  threads: "redes_sociales",
  x: "redes_sociales",
  pinterest: "redes_sociales",
  reddit: "redes_sociales",
  linkedin: "redes_sociales",
  linktree: "redes_sociales",
  youtube: "video",
  whatsapp: "mensajeria",
  telegram: "mensajeria",
  messenger: "mensajeria",
  correo: "email",
  chatgpt: "ia",
  perplexity: "ia",
  claude: "ia",
  gemini: "ia",
};

/** Ids de clic de anuncios → [fuente, canal]. */
const CLICS: [string, string, Canal][] = [
  ["gclid", "google", "busqueda_pagada"],
  ["gbraid", "google", "busqueda_pagada"],
  ["wbraid", "google", "busqueda_pagada"],
  ["msclkid", "bing", "busqueda_pagada"],
  ["ttclid", "tiktok", "redes_anuncios"],
  ["twclid", "x", "redes_anuncios"],
  ["li_fat_id", "linkedin", "redes_anuncios"],
];

/**
 * Pasarelas de pago y verificación: volver de ellas es seguir la misma compra, no una
 * llegada nueva. Sin esto, quien vuelve de Afterpay o Stripe quedaba con "portal.afterpay.com"
 * como origen de la venta y se perdía la red real (anuncio, Google…).
 */
const PASARELAS =
  /(^|\.)(afterpay\.com|clearpay\.co\.uk|klarna\.com|affirm\.com|scalapay\.com|stripe\.com|stripe\.network|paypal\.com|mercadopago\.com(\.[a-z]{2})?|mercadolibre\.com(\.[a-z]{2})?|cash\.app|squareup\.com|link\.com|pay\.amazon\.com|amazon\.com|binance\.com|hooks\.stripe\.com|3dsecure\.[a-z.]+|secure[0-9]*\.[a-z.]+|acs[a-z0-9-]*\.[a-z.]+)$/;

const MEDIOS_PAGADOS = /^(cpc|ppc|paid|paidsocial|paid_social|ads?|display|cpm|retargeting|remarketing)$/i;

function dominio(url: string): string {
  try {
    return new URL(url).hostname.toLowerCase().replace(/^www\./, "");
  } catch {
    return "";
  }
}

function corto(v: string | null | undefined, max = 120): string | undefined {
  const t = (v ?? "").trim();
  return t ? t.slice(0, max) : undefined;
}

/** Clasifica una llegada (dirección actual + referrer). Exportado para pruebas. */
export function clasificar(href: string, referrer: string, hostPropio: string): Origen {
  const url = new URL(href);
  const q = url.searchParams;
  const landing = url.pathname.slice(0, 200);
  const at = new Date().toISOString();
  const ref = dominio(referrer);
  const refExterno = ref && ref !== hostPropio.replace(/^www\./, "") && !PASARELAS.test(ref) ? ref : undefined;

  const utmSource = corto(q.get("utm_source"))?.toLowerCase();
  const medio = corto(q.get("utm_medium"))?.toLowerCase();
  const base = {
    medio,
    campana: corto(q.get("utm_campaign")),
    contenido: corto(q.get("utm_content")),
    termino: corto(q.get("utm_term")),
    referrer: refExterno,
    landing,
    at,
  };

  // 1. Anuncio con id de clic.
  for (const [param, fuente, canal] of CLICS) {
    if (q.get(param)) return { ...base, canal, fuente: utmSource ? ALIAS_FUENTE[utmSource] ?? utmSource : fuente, clic: param };
  }
  const fbclid = !!q.get("fbclid");

  // 2. UTM.
  if (utmSource) {
    const fuente = ALIAS_FUENTE[utmSource] ?? utmSource;
    let canal: Canal = CANAL_DE_FUENTE[fuente] ?? "referencia";
    if (medio === "email") canal = "email";
    if (medio && MEDIOS_PAGADOS.test(medio)) canal = canal === "busqueda_organica" ? "busqueda_pagada" : "redes_anuncios";
    return { ...base, canal, fuente, clic: fbclid ? "fbclid" : undefined };
  }

  // 3. Sitio de donde vino.
  if (refExterno) {
    for (const [re, fuente, canal] of SITIOS) {
      if (re.test(refExterno)) return { ...base, canal, fuente, clic: fbclid ? "fbclid" : undefined };
    }
    return { ...base, canal: "referencia", fuente: refExterno };
  }

  // fbclid sin referrer: abrió el enlace desde la app de Facebook o Instagram.
  if (fbclid) return { ...base, canal: "redes_sociales", fuente: "facebook", clic: "fbclid" };

  // 4. Directo.
  return { ...base, canal: "directo", fuente: "directo" };
}

function leer(storage: Storage, key: string): Origen | null {
  try {
    const raw = storage.getItem(key);
    return raw ? (JSON.parse(raw) as Origen) : null;
  } catch {
    return null;
  }
}

function guardar(storage: Storage, key: string, valor: unknown): void {
  try {
    storage.setItem(key, JSON.stringify(valor));
  } catch {
    // Sin almacenamiento (modo privado estricto): se mide igual esta visita.
  }
}

function idAnonimo(): string {
  try {
    const existente = localStorage.getItem(KEY_VISITANTE);
    if (existente) return existente;
    const nuevo = crypto.randomUUID();
    localStorage.setItem(KEY_VISITANTE, nuevo);
    return nuevo;
  } catch {
    return "";
  }
}

function consentimientoAnalitica(): boolean {
  try {
    const c = JSON.parse(localStorage.getItem("fms-consent") || "null") as { analytics?: boolean } | null;
    return !!c?.analytics;
  } catch {
    return false;
  }
}

/**
 * Se llama en cada carga de página del navegador. Solo la primera página de cada sesión
 * (pestaña) registra la llegada; si la persona vuelve con un enlace nuevo (UTM, anuncio)
 * en la misma sesión, también cuenta.
 */
export function registrarLlegada(): void {
  if (typeof window === "undefined") return;
  const origen = clasificar(window.location.href, document.referrer, window.location.hostname);
  // Una visita por sesión (pestaña). Dentro de la misma sesión solo cuenta otra llegada
  // si viene de afuera con un origen distinto (otro enlace, otro anuncio); recargar la
  // página o navegar dentro de la tienda no suma.
  let yaContada: string | null = null;
  let firmaPrevia: string | null = null;
  try {
    yaContada = sessionStorage.getItem(KEY_SESION);
    firmaPrevia = sessionStorage.getItem(KEY_SESION + "-f");
  } catch {
    // ignorar
  }
  const firma = [origen.canal, origen.fuente, origen.campana, origen.clic].join("|");
  if (yaContada && (origen.canal === "directo" || firma === firmaPrevia)) return;

  // Primer origen (90 días) y último origen no directo.
  const primero = leer(localStorage, KEY_PRIMERO);
  const vencido = primero && Date.now() - Date.parse(primero.at) > DIAS_PRIMERO * 864e5;
  if (!primero || vencido) guardar(localStorage, KEY_PRIMERO, origen);
  if (origen.canal !== "directo" || !leer(localStorage, KEY_ULTIMO)) guardar(localStorage, KEY_ULTIMO, origen);

  const sesion = yaContada || (typeof crypto !== "undefined" && "randomUUID" in crypto ? crypto.randomUUID() : String(Date.now()));
  try {
    sessionStorage.setItem(KEY_SESION, sesion);
    sessionStorage.setItem(KEY_SESION + "-f", firma);
  } catch {
    // ignorar
  }

  const conIds = consentimientoAnalitica();
  const cuerpo = JSON.stringify({
    channel: origen.canal,
    source: origen.fuente,
    medium: origen.medio,
    campaign: origen.campana,
    content: origen.contenido,
    term: origen.termino,
    referrer: origen.referrer,
    landing: origen.landing,
    click: origen.clic,
    locale: document.documentElement.lang || undefined,
    visitor_id: conIds ? idAnonimo() || undefined : undefined,
    session_id: conIds ? sesion : undefined,
    new_visitor: conIds ? !primero : undefined,
  });
  try {
    const enviado = navigator.sendBeacon?.("/api/visit", new Blob([cuerpo], { type: "application/json" }));
    if (!enviado) void fetch("/api/visit", { method: "POST", body: cuerpo, headers: { "Content-Type": "application/json" }, keepalive: true });
  } catch {
    // La medición nunca rompe la tienda.
  }
}

/**
 * Origen para guardar con un pedido o un lead: campos planos (la API acepta texto).
 * utm_* y landing son del ÚLTIMO origen no directo (compatibles con lo que ya había);
 * first_* son del primero.
 */
export function origenParaPedido(): Record<string, string> {
  if (typeof window === "undefined") return {};
  const ultimo = leer(localStorage, KEY_ULTIMO);
  const primero = leer(localStorage, KEY_PRIMERO);
  const plano: Record<string, string | undefined> = {
    channel: ultimo?.canal,
    source: ultimo?.fuente,
    utm_source: ultimo?.fuente,
    utm_medium: ultimo?.medio,
    utm_campaign: ultimo?.campana,
    utm_content: ultimo?.contenido,
    utm_term: ultimo?.termino,
    referrer: ultimo?.referrer,
    landing: ultimo?.landing,
    click: ultimo?.clic,
    first_channel: primero?.canal,
    first_source: primero?.fuente,
    first_campaign: primero?.campana,
  };
  return Object.fromEntries(Object.entries(plano).filter((e): e is [string, string] => !!e[1]));
}
