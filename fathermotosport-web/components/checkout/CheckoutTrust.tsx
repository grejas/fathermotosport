"use client";

import { useTranslations } from "next-intl";
import { Camera, Lock, MessageCircle, PackageSearch, RotateCcw } from "lucide-react";
import { Link } from "@/lib/i18n/navigation";
import { whatsappUrl } from "@/lib/api/storeSettings";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";
import { trackWhatsappClick } from "@/lib/analytics/events";
import { CheckoutReviews } from "@/components/checkout/CheckoutReviews";

/**
 * Confianza junto al botón de pago: responde «¿es confiable?» en el último paso, con
 * hechos verificables (Stripe, descriptor del cobro, correo de rastreo, desistimiento
 * legal) y una persona por WhatsApp para quien duda antes de pagar. Para quien no se
 * fía de las fotos del catálogo: fotos reales sin edición o videollamada antes de pagar.
 * `className` permite usarlo fuera del formulario (p. ej. en la página de pago).
 */
export function CheckoutTrust({ className = "mt-4" }: { className?: string } = {}) {
  const t = useTranslations("checkout_trust");
  const { whatsappDigits } = useStoreSettings();
  const wa = whatsappUrl(whatsappDigits, t("wa_message"));
  const waFotos = whatsappUrl(whatsappDigits, t("photos_wa_message"));

  return (
    <div className={`${className} space-y-2.5 rounded-xl border border-white/10 bg-white/[0.03] p-3 text-xs leading-relaxed text-brand-muted`}>
      <p className="flex gap-2">
        <Lock size={14} className="mt-0.5 shrink-0 text-cat-boots" aria-hidden />
        <span>
          <strong className="text-brand-white">{t("secure_title")}</strong> {t("secure_body")}
        </span>
      </p>
      <p className="flex gap-2">
        <Camera size={14} className="mt-0.5 shrink-0 text-cat-boots" aria-hidden />
        <span>
          <strong className="text-brand-white">{t("photos_title")}</strong> {t("photos_body")}{" "}
          {waFotos && (
            <a
              href={waFotos}
              target="_blank"
              rel="noopener noreferrer"
              onClick={() => trackWhatsappClick("checkout_fotos_reales")}
              className="underline underline-offset-2 hover:text-brand-white"
            >
              {t("photos_link")}
            </a>
          )}
        </span>
      </p>
      <p className="flex gap-2">
        <PackageSearch size={14} className="mt-0.5 shrink-0 text-cat-boots" aria-hidden />
        <span>
          <strong className="text-brand-white">{t("tracking_title")}</strong> {t("tracking_body")}
        </span>
      </p>
      <p className="flex gap-2">
        <RotateCcw size={14} className="mt-0.5 shrink-0 text-cat-boots" aria-hidden />
        <span>
          <strong className="text-brand-white">{t("returns_title")}</strong> {t("returns_body")}{" "}
          <Link href="/returns-policy" target="_blank" className="underline underline-offset-2 hover:text-brand-white">
            {t("returns_link")}
          </Link>
        </span>
      </p>
      <CheckoutReviews />
      <Link href="/about" target="_blank" className="block text-center font-semibold text-brand-white underline-offset-2 hover:underline">
        {t("about_link")}
      </Link>
      {wa && (
        <a
          href={wa}
          target="_blank"
          rel="noopener noreferrer"
          onClick={() => trackWhatsappClick("checkout_dudas")}
          className="flex items-center justify-center gap-2 rounded-lg border border-[#25D366]/40 bg-[#25D366]/10 px-3 py-2 text-sm font-semibold text-[#25D366] transition hover:bg-[#25D366]/20"
        >
          <MessageCircle size={16} aria-hidden />
          {t("wa_cta")}
        </a>
      )}
    </div>
  );
}
