"use client";

import { useEffect, useMemo, useState } from "react";
import { useConsent } from "@/lib/analytics/consent";
import { usePathname } from "next/navigation";
import { useLocale, useTranslations } from "next-intl";
import { Check, Copy, Gift, Mail, MessageCircle, Sparkles, Truck } from "lucide-react";
import toast from "react-hot-toast";
import { Modal } from "@/components/ui/Modal";
import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Input";
import { claimPopupCoupon, spinPopupWheel, type PopupCoupon, type PopupSpin } from "@/lib/api/popup";
import { PrizeWheel, anguloParaPremio } from "./PrizeWheel";
import { trackLead } from "@/lib/analytics/events";
import { SHIPPING_COUNTRIES } from "@/lib/data/shippingCountries";
import { captureUtm, readUtm } from "@/lib/utm";
import { useCartStore } from "@/store/cartStore";
import { esTemporadaNavidad } from "@/lib/temporada";
import { getPreferredShipCountry } from "@/lib/utils/shipCountry";
import { Nieve } from "@/components/home/navidad/Nieve";
import { Esferas } from "@/components/home/navidad/Esferas";

/**
 * Cuándo se abre: al bajar el 40 % de la página, al intentar salir (escritorio) o, si no
 * pasa nada de eso, a los 25 s. Antes salía a los 8 s fijos y tapaba el VSL de la portada.
 */
const SCROLL_RATIO = 0.4;
const FALLBACK_MS = 25_000;
/** Mientras un video suena con audio (el VSL "con sonido"), el popup espera. */
const RECHECK_MS = 3000;

function hayVideoConSonido(): boolean {
  return Array.from(document.querySelectorAll("video")).some((v) => !v.paused && !v.ended && !v.muted);
}
/** Si lo cierra sin dejar el email, no vuelve a salir en estos días. */
const SNOOZE_DAYS = 7;
const KEY = "fms-popup";
const SPIN_KEY = "fms-popup-spin";
const DEVICE_KEY = "fms-device";
const SPIN_TTL_MS = 24 * 3_600_000;
const SPIN_MS = 5_300;

/** Prefijo de WhatsApp de cada país de envío: el campo arranca con él y el cliente solo escribe su número. */
const PREFIJOS: Record<string, string> = {
  BO: "591", AR: "54", BR: "55", CL: "56", PE: "51", PY: "595", UY: "598", EC: "593", CO: "57", VE: "58",
  MX: "52", US: "1", CA: "1", CR: "506", PA: "507", GT: "502", SV: "503", HN: "504", NI: "505", DO: "1",
  ES: "34", PT: "351", FR: "33", IT: "39", DE: "49", GB: "44", BE: "32", NL: "31", CH: "41", AT: "43",
  SE: "46", NO: "47", DK: "45", FI: "358", IE: "353", PL: "48", CZ: "420", HU: "36", RO: "40", GR: "30",
};
/** Lo que hay en el campo es solo un prefijo (nada escrito por el cliente todavía). */
const soloPrefijo = (v: string) => /^\+?\d{0,3}\s*$/.test(v.trim());

type SpinGuardado = PopupSpin & { at: number };

function leerSpin(): SpinGuardado | null {
  try {
    const v = JSON.parse(localStorage.getItem(SPIN_KEY) || "null") as SpinGuardado | null;
    return v && Date.now() - v.at < SPIN_TTL_MS ? v : null;
  } catch {
    return null;
  }
}

/** Identificador anónimo del navegador: hace que girar de nuevo devuelva el mismo premio. */
function dispositivo(): string {
  try {
    let id = localStorage.getItem(DEVICE_KEY);
    if (!id) {
      id = crypto.randomUUID();
      localStorage.setItem(DEVICE_KEY, id);
    }
    return id;
  } catch {
    return "";
  }
}

type Guardado = { state: "closed"; at: number } | { state: "claimed"; code: string; percent: number; expires_at: string | null };

function leer(): Guardado | null {
  try {
    return JSON.parse(localStorage.getItem(KEY) || "null") as Guardado | null;
  } catch {
    return null;
  }
}

function guardar(v: Guardado): void {
  try {
    localStorage.setItem(KEY, JSON.stringify(v));
  } catch {
    // Sin localStorage: el popup podría volver a salir; no es grave.
  }
}

/** No se muestra donde estorba la compra o el acceso. */
const RUTAS_EXCLUIDAS = /\/(checkout|auth|orders|account|profile|unsubscribe)(\/|$)/;

/**
 * Popup de captación con ruleta: el visitante gira, descubre un cupón de 5 % (90 % de
 * probabilidad) o 10 % (10 %) y, para canjearlo, deja su correo y su WhatsApp. El cupón es de
 * un solo uso y con vencimiento. El premio lo decide el servidor, nunca el navegador.
 *
 * Sale una vez (40 % de scroll, intención de salida o 25 s, nunca sobre el video con
 * sonido), fuera del checkout. Cerrado sin dejar el email, vuelve a
 * ofrecerse a los 7 días. Con el cupón ya entregado no vuelve a salir.
 */
export function PromoPopup() {
  const t = useTranslations("promo_popup");
  const tCountries = useTranslations("countries");
  const locale = useLocale();
  const pathname = usePathname() ?? "";
  const setPendingCoupon = useCartStore((s) => s.setPendingCoupon);

  const [open, setOpen] = useState(false);
  const [email, setEmail] = useState("");
  const [whatsapp, setWhatsapp] = useState("");
  const [country, setCountry] = useState("");
  const [consent, setConsent] = useState(false);
  const [trampa, setTrampa] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [sending, setSending] = useState(false);
  const [premio, setPremio] = useState<PopupCoupon | null>(null);
  const [copiado, setCopiado] = useState(false);
  const [spin, setSpin] = useState<PopupSpin | null>(null);
  const [rotation, setRotation] = useState(0);
  const [spinning, setSpinning] = useState(false);
  const [landed, setLanded] = useState(false);
  // Del 1-dic al 6-ene (hora de Bolivia) la ruleta se viste de Navidad; entra y sale sola.
  const [navidad] = useState(() => esTemporadaNavidad());
  /** Texto de temporada si existe (clave_xmas); si no, el de siempre. */
  const tx = (clave: string) => (navidad && t.has(`${clave}_xmas`) ? t(`${clave}_xmas`) : t(clave));

  const excluida = RUTAS_EXCLUIDAS.test(pathname);
  /** El giro cayó en «Gracias por tu participación» (0 %). false mientras no haya giro. */
  const sinPremio = landed && spin ? spin.percent === 0 : false;
  // No se superpone al banner de cookies: espera a que el visitante elija.
  const cookieConsent = useConsent();

  useEffect(() => {
    captureUtm();
    // Llega desde el correo del popup (?cupon=WEB-XXXXXX): el cupón queda guardado para el
    // carrito y el pago, y el popup no vuelve a ofrecerse a quien ya lo tiene.
    const desdeCorreo = new URLSearchParams(window.location.search).get("cupon")?.trim().toUpperCase();
    if (desdeCorreo && /^WEB-[A-Z0-9]{6}$/.test(desdeCorreo)) {
      setPendingCoupon(desdeCorreo);
      guardar({ state: "claimed", code: desdeCorreo, percent: 0, expires_at: null });
    }
  }, [setPendingCoupon]);

  useEffect(() => {
    if (excluida || open || premio || !cookieConsent) return;
    const g = leer();
    if (g?.state === "claimed") return;
    if (g?.state === "closed" && Date.now() - g.at < SNOOZE_DAYS * 86_400_000) return;

    let hecho = false;
    let recheck: number | undefined;
    const abrir = () => {
      if (hecho) return;
      // No interrumpe a quien está mirando el video con sonido: vuelve a probar en unos segundos.
      if (hayVideoConSonido()) {
        window.clearTimeout(recheck);
        recheck = window.setTimeout(abrir, RECHECK_MS);
        return;
      }
      hecho = true;
      setOpen(true);
    };
    const onScroll = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      if (max > 0 && window.scrollY / max >= SCROLL_RATIO) abrir();
    };
    const onSalida = (e: MouseEvent) => {
      if (e.clientY <= 0 && !e.relatedTarget) abrir();
    };
    const id = window.setTimeout(abrir, FALLBACK_MS);
    window.addEventListener("scroll", onScroll, { passive: true });
    document.addEventListener("mouseout", onSalida);
    return () => {
      window.clearTimeout(id);
      window.clearTimeout(recheck);
      window.removeEventListener("scroll", onScroll);
      document.removeEventListener("mouseout", onSalida);
    };
  }, [excluida, open, premio, cookieConsent]);

  // Si navega al checkout con el popup abierto, se cierra sin marcarlo como rechazado.
  useEffect(() => {
    if (excluida && open) setOpen(false);
  }, [excluida, open]);

  const paises = useMemo(
    () =>
      SHIPPING_COUNTRIES.map((c) => ({ code: c.code, name: tCountries.has(c.code) ? tCountries(c.code) : c.name })).sort(
        (a, b) => a.name.localeCompare(b.name, locale)
      ),
    [tCountries, locale]
  );

  // País precargado (el que eligió en la tienda, el de su IP o el de su idioma): un campo menos.
  useEffect(() => {
    if (open && !country) {
      const pref = getPreferredShipCountry();
      if (pref && SHIPPING_COUNTRIES.some((c) => c.code === pref)) setCountry(pref);
    }
  }, [open, country]);

  // Al elegir (o precargar) el país, el WhatsApp arranca con su prefijo si aún no escribió nada.
  useEffect(() => {
    const pre = PREFIJOS[country];
    if (pre && soloPrefijo(whatsapp)) setWhatsapp(`+${pre} `);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [country]);

  // Si ya giró y no canjeó (cerró el popup), conserva su premio: al volver, va directo al formulario.
  useEffect(() => {
    if (!open || spin) return;
    const g = leerSpin();
    if (g) {
      setSpin(g);
      setLanded(true);
    }
  }, [open, spin]);

  const girar = async () => {
    if (spinning || landed) return;
    setError(null);
    setSpinning(true);
    const res = await spinPopupWheel(dispositivo());
    if (!res) {
      setSpinning(false);
      return setError(t("error_network"));
    }
    try {
      localStorage.setItem(SPIN_KEY, JSON.stringify({ ...res, at: Date.now() }));
    } catch {
      // Sin localStorage: si cierra el popup tendrá que girar de nuevo (verá el mismo premio).
    }
    setSpin(res);
    const reducido = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    setRotation(anguloParaPremio(res.percent));
    window.setTimeout(() => {
      setSpinning(false);
      setLanded(true);
    }, reducido ? 0 : SPIN_MS);
  };

  const cerrar = () => {
    setOpen(false);
    if (!premio) guardar({ state: "closed", at: Date.now() });
  };

  const enviar = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    const mail = email.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(mail)) return setError(t("error_email"));
    if (!/^[A-Za-z]{2}$/.test(country)) return setError(t("error_country"));
    const wa = whatsapp.trim();
    if (!/^\+[0-9 ()-]{7,20}$/.test(wa)) return setError(t("error_whatsapp"));
    if (!spin) return setError(t("error_spin"));
    if (!consent) return setError(t("error_consent"));

    setSending(true);
    const res = await claimPopupCoupon({
      email: mail,
      whatsapp: wa,
      spin_token: spin.token,
      country,
      locale,
      consent: true,
      source: { ...readUtm(), page: pathname },
      website: trampa || undefined,
    });
    setSending(false);

    if (!res.ok) {
      setError(t(`error_${res.reason}`));
      if (res.reason === "spin_required") {
        setSpin(null);
        setLanded(false);
        setRotation(0);
      }
      if (res.reason === "already_used") guardar({ state: "claimed", code: "", percent: 0, expires_at: null });
      return;
    }

    setPremio(res.coupon);
    try {
      localStorage.removeItem(SPIN_KEY);
    } catch {
      // nada
    }
    setPendingCoupon(res.coupon.code);
    guardar({ state: "claimed", code: res.coupon.code, percent: res.coupon.percent, expires_at: res.coupon.expires_at });
    if (res.coupon.status === "new") trackLead(res.coupon.percent, mail, wa);
  };

  const copiar = async () => {
    if (!premio) return;
    try {
      await navigator.clipboard.writeText(premio.code);
      setCopiado(true);
      window.setTimeout(() => setCopiado(false), 2000);
    } catch {
      toast(premio.code);
    }
  };

  const vence = premio?.expires_at
    ? new Date(premio.expires_at).toLocaleDateString(locale, { day: "numeric", month: "long" })
    : null;

  return (
    <Modal
      open={open}
      onClose={cerrar}
      className={`max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain ${
        navidad ? "border-brand-gold/30 bg-[radial-gradient(120%_70%_at_50%_0%,#3A0810_0%,#111111_60%)]" : ""
      }`}
    >
      {navidad && (
        <>
          <Nieve />
          <Esferas
            className="left-0 top-0 z-[1] h-20 w-full"
            esferas={[
              { x: "2%", hilo: 8, escala: 0.42, ritmo: 6 },
              { x: "10%", hilo: 30, escala: 0.32, ritmo: 7.5 },
            ]}
          />
        </>
      )}
      {!premio ? (
        <form onSubmit={enviar} noValidate className="relative z-[2] space-y-4">
          <div className="text-center">
            <span className="inline-flex items-center gap-1.5 rounded-full border border-brand-gold/40 bg-brand-gold/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-gold">
              <Gift size={14} /> {tx("badge")}
            </span>
            <h2 className="mt-3 text-3xl font-black uppercase leading-none tracking-tight text-brand-white sm:text-4xl">
              {tx("title_before")}{" "}
              <span className={navidad ? "oro-metal" : "text-brand-red"}>{tx("title_highlight")}</span>
            </h2>
            {/* Ya salió el premio: el subtítulo sobra y así el formulario sube en el móvil. */}
            {!landed && <p className="mt-2 text-sm text-brand-muted">{t("subtitle")}</p>}
          </div>

          <PrizeWheel
            rotation={rotation}
            spinning={spinning}
            label={t("wheel_label")}
            navidad={navidad}
            compacta={landed && !sinPremio}
            sinPremio={[t("no_prize_slice_1"), t("no_prize_slice_2")]}
          />

          {!landed ? (
            <>
              {error && (
                <p role="alert" className="rounded-lg bg-brand-red/10 px-3 py-2 text-sm text-brand-red">
                  {error}
                </p>
              )}
              <Button type="button" className="w-full" size="lg" loading={spinning} onClick={girar}>
                {navidad ? <Gift size={18} className="mr-2" /> : <Sparkles size={18} className="mr-2" />}
                {spinning ? t("spinning") : tx("spin")}
              </Button>
            </>
          ) : spin?.percent === 0 ? (
            // «Gracias por tu participación»: no hay cupón que canjear.
            <div className="space-y-4">
              <div className="rounded-xl border border-white/15 bg-white/5 px-4 py-4 text-center">
                <p className="text-xl font-black uppercase leading-tight text-brand-white">{t("no_prize_title")}</p>
                <p className="mt-1.5 text-sm text-brand-muted">{t("no_prize_text")}</p>
              </div>
              <Button type="button" className="w-full" size="lg" onClick={cerrar}>
                {t("no_prize_cta")}
              </Button>
            </div>
          ) : (
            <>
              <div className="rounded-xl border border-brand-gold/40 bg-brand-gold/10 px-4 py-3 text-center">
                <p className="text-xs font-semibold uppercase tracking-wider text-brand-gold">{tx("landed")}</p>
                <p className="text-4xl font-black leading-none text-brand-white">
                  {spin?.percent}% <span className="text-brand-red">OFF</span>
                </p>
                <p className="mt-1 text-xs text-brand-muted">{t("claim_hint")}</p>
              </div>
          <Input
            name="email"
            type="email"
            autoComplete="email"
            inputMode="email"
            placeholder={t("email_placeholder")}
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            leftIcon={<Mail size={16} />}
            aria-label={t("email_placeholder")}
          />
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_1.2fr]">
            <select
              value={country}
              onChange={(e) => setCountry(e.target.value)}
              aria-label={t("country")}
              required
              className="w-full rounded-xl border border-white/10 bg-brand-card px-3 py-3 text-sm text-brand-white focus:border-brand-red focus:outline-none"
            >
              <option value="">{t("country")}</option>
              {paises.map((p) => (
                <option key={p.code} value={p.code}>
                  {p.name}
                </option>
              ))}
            </select>
            <Input
              name="whatsapp"
              type="tel"
              autoComplete="tel"
              inputMode="tel"
              placeholder={t("whatsapp_placeholder")}
              value={whatsapp}
              onChange={(e) => setWhatsapp(e.target.value)}
              leftIcon={<MessageCircle size={16} />}
              aria-label={t("whatsapp_placeholder")}
            />
          </div>

          {/* Trampa para bots: invisible para personas. */}
          <input
            type="text"
            name="website"
            tabIndex={-1}
            autoComplete="off"
            value={trampa}
            onChange={(e) => setTrampa(e.target.value)}
            className="absolute -left-[9999px] h-0 w-0 opacity-0"
            aria-hidden
          />

          <label className="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-brand-muted">
            <input
              type="checkbox"
              checked={consent}
              onChange={(e) => setConsent(e.target.checked)}
              className="mt-0.5 h-4 w-4 shrink-0 accent-[#E8001D]"
            />
            <span>{t("consent")}</span>
          </label>

          {error && (
            <p role="alert" className="rounded-lg bg-brand-red/10 px-3 py-2 text-sm text-brand-red">
              {error}
            </p>
          )}

          <Button type="submit" className="w-full" size="lg" loading={sending}>
            {t("cta", { percent: spin?.percent ?? 0 })}
          </Button>
            </>
          )}

          <p className="flex items-center justify-center gap-1.5 text-center text-xs text-brand-muted">
            <Truck size={14} /> {t("footer")}
          </p>

          {/* Salida explícita sin participar: además de la X, el fondo y Esc. */}
          <button
            type="button"
            onClick={cerrar}
            className="mx-auto block text-xs text-brand-muted underline underline-offset-4 transition hover:text-brand-white"
          >
            {t("no_thanks")}
          </button>
        </form>
      ) : (
        <div className="relative z-[2] space-y-5 text-center">
          <p className="text-sm font-semibold uppercase tracking-wider text-brand-gold">
            {premio.status === "existing" ? t("existing_title") : tx("won_title")}
          </p>
          <p className="text-6xl font-black leading-none text-brand-red sm:text-7xl">
            {premio.percent}% <span className="text-brand-white">OFF</span>
          </p>

          <button
            type="button"
            onClick={copiar}
            className="mx-auto flex w-full max-w-xs items-center justify-between rounded-xl border-2 border-dashed border-brand-gold/60 bg-brand-card px-4 py-3 font-mono text-xl font-bold tracking-widest text-brand-white transition hover:border-brand-gold"
            aria-label={t("copy")}
          >
            {premio.code}
            {copiado ? <Check size={18} className="text-cat-boots" /> : <Copy size={18} className="text-brand-gold" />}
          </button>

          <p className="text-xs text-brand-muted">
            {vence ? t("terms", { date: vence }) : t("terms_no_date")}
            {premio.minimum_amount > 0 ? ` ${t("minimum", { amount: premio.minimum_amount })}` : ""}
          </p>

          <Button type="button" className="w-full" size="lg" onClick={() => setOpen(false)}>
            {t("apply")}
          </Button>
          <p className="text-xs text-brand-muted">{t("applied_note")}</p>
        </div>
      )}
    </Modal>
  );
}
