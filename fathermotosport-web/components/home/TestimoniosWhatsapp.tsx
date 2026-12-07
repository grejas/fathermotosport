import { useFormatter, useTranslations } from "next-intl";
import { MessageCircle, ShieldCheck } from "lucide-react";
import { TESTIMONIOS_WHATSAPP } from "@/lib/data/testimoniosWhatsapp";

/**
 * Mensajes reales de clientes al recibir su pedido, publicados con su permiso.
 * Se ven como burbujas de chat: el texto es literal (en el idioma original) y
 * siempre lleva la etiqueta del origen, para que nadie lo confunda con una
 * reseña con estrellas de la web.
 */
export function TestimoniosWhatsapp() {
  const t = useTranslations("reviews");
  const format = useFormatter();

  if (TESTIMONIOS_WHATSAPP.length === 0) return null;

  return (
    <div className="mt-10">
      <div className="mb-5 flex flex-col items-center gap-1 text-center">
        <p className="text-sm font-semibold uppercase tracking-[0.18em] text-brand-white">{t("wa_title")}</p>
        <p className="text-sm text-brand-muted">{t("wa_subtitle")}</p>
      </div>

      <ul className="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] md:mx-0 md:flex-wrap md:justify-center md:overflow-visible md:px-0">
        {TESTIMONIOS_WHATSAPP.map((item) => (
          <li key={item.id} className="w-[85%] shrink-0 snap-center md:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.75rem)]">
            <figure className="flex h-full flex-col rounded-2xl border border-white/[0.08] bg-brand-card p-5">
              <div className="relative rounded-2xl rounded-tl-sm bg-[#1f2c33] px-4 py-3 shadow-[0_1px_0_rgba(0,0,0,0.4)]">
                <blockquote lang="es" className="text-[15px] leading-relaxed text-[#e9edef]">
                  {item.texto}
                </blockquote>
                <p className="mt-1 text-right text-[11px] text-[#8696a0]">
                  {format.dateTime(new Date(`${item.fecha}T12:00:00`), { day: "numeric", month: "short", year: "numeric" })}
                </p>
              </div>

              <figcaption className="mt-4 flex items-center gap-3">
                <span
                  aria-hidden
                  className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/[0.06] text-sm font-semibold text-brand-white"
                >
                  {item.nombre.charAt(0)}
                </span>
                <span className="min-w-0">
                  <span className="block text-sm font-semibold text-brand-white">{item.nombre}</span>
                  {item.ciudad && <span className="block text-xs text-brand-muted">{item.ciudad}</span>}
                </span>
              </figcaption>

              <div className="mt-auto flex flex-wrap gap-x-3 gap-y-1 border-t border-white/10 pt-3 text-[11px] text-brand-muted">
                <span className="inline-flex items-center gap-1">
                  <MessageCircle size={13} className="text-[#25D366]" aria-hidden />
                  {t("wa_source")}
                </span>
                <span className="inline-flex items-center gap-1">
                  <ShieldCheck size={13} aria-hidden />
                  {t("wa_consent")}
                </span>
              </div>
            </figure>
          </li>
        ))}
      </ul>
    </div>
  );
}
