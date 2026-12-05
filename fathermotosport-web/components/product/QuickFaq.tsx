"use client";

import { useState } from "react";
import { useTranslations } from "next-intl";
import { AnimatePresence, m as motion } from "framer-motion";
import { ChevronDown, MessageCircle } from "lucide-react";
import { Link } from "@/lib/i18n/navigation";
import { cn } from "@/lib/utils";
import { whatsappUrl } from "@/lib/api/storeSettings";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";
import { trackWhatsappClick } from "@/lib/analytics/events";
import type { Product } from "@/lib/types";

type Key = "delivery" | "customs" | "payment" | "size" | "original" | "returns" | "trust";

/**
 * Preguntas rápidas de la ficha: responden las objeciones típicas antes del carrito.
 * Solo con datos reales (plazos del panel, política de devoluciones, métodos activos).
 * Aduana, talla y confianza llevan WhatsApp: ahí se cierra la duda con una persona.
 */
export function QuickFaq({ product, showSize }: { product: Pick<Product, "id" | "name">; showSize: boolean }) {
  const t = useTranslations("quick_faq");
  const { whatsappDigits } = useStoreSettings();
  const [open, setOpen] = useState<Key | null>(null);

  const keys: Key[] = ["delivery", "customs", "payment", ...(showSize ? (["size"] as Key[]) : []), "original", "returns", "trust"];
  const conWhatsapp: Partial<Record<Key, string>> = {
    customs: "customs",
    size: "size",
    original: "original",
    trust: "trust",
  };

  return (
    <div className="rounded-xl border border-white/10 bg-brand-card">
      <p className="px-4 pt-3 text-xs font-semibold uppercase tracking-wide text-brand-muted">{t("title")}</p>
      <ul className="divide-y divide-white/10">
        {keys.map((k) => {
          const abierto = open === k;
          const wa = conWhatsapp[k]
            ? whatsappUrl(whatsappDigits, t(`wa_${k}`, { name: product.name }))
            : null;
          return (
            <li key={k}>
              <button
                type="button"
                onClick={() => setOpen(abierto ? null : k)}
                aria-expanded={abierto}
                className="flex w-full items-center justify-between gap-3 px-4 py-3 text-left text-sm font-semibold text-brand-white"
              >
                {t(`q_${k}`)}
                <ChevronDown
                  size={16}
                  className={cn("shrink-0 text-brand-muted transition-transform", abierto && "rotate-180")}
                />
              </button>
              <AnimatePresence initial={false}>
                {abierto && (
                  <motion.div
                    initial={{ height: 0, opacity: 0 }}
                    animate={{ height: "auto", opacity: 1 }}
                    exit={{ height: 0, opacity: 0 }}
                    transition={{ duration: 0.2 }}
                    className="overflow-hidden"
                  >
                    <div className="space-y-3 px-4 pb-4 text-sm leading-relaxed text-brand-muted">
                      <p>{t(`a_${k}`)}</p>
                      {k === "trust" && (
                        <Link href="/about" className="inline-block font-semibold text-brand-red hover:brightness-125">
                          {t("about_link")}
                        </Link>
                      )}
                      {k === "returns" && (
                        <Link href="/returns-policy" className="inline-block font-semibold text-brand-red hover:brightness-125">
                          {t("returns_link")}
                        </Link>
                      )}
                      {wa && (
                        <a
                          href={wa}
                          target="_blank"
                          rel="noopener noreferrer"
                          onClick={() => trackWhatsappClick(`faq_${k}`, product)}
                          className="inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-3 py-2 text-sm font-semibold text-white transition hover:brightness-110"
                        >
                          <MessageCircle size={16} aria-hidden />
                          {t(`cta_${k}`)}
                        </a>
                      )}
                    </div>
                  </motion.div>
                )}
              </AnimatePresence>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
