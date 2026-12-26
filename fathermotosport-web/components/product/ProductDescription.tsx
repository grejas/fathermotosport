"use client";

import { useMemo } from "react";
import { useTranslations } from "next-intl";
import DOMPurify from "dompurify";

/**
 * Renderiza la descripción HTML del producto (proveniente del RichEditor de
 * Filament) de forma segura: la sanitiza con DOMPurify y la muestra con estilos
 * tipográficos (prose) adaptados al tema oscuro Dark Race.
 */
export function ProductDescription({ html }: { html: string | null | undefined }) {
  const t = useTranslations("product");
  const clean = useMemo(() => {
    if (!html || !html.trim()) return "";
    // DOMPurify usa el DOM del navegador. En el servidor la descripción del producto ya
    // llega sanitizada (lib/sanitizeProductHtml, en la página de la ficha).
    if (typeof window === "undefined") return html;
    return DOMPurify.sanitize(html, { USE_PROFILES: { html: true } });
  }, [html]);

  if (!clean) {
    return <p className="text-brand-muted">{t("no_description")}</p>;
  }

  return (
    <div
      className="prose prose-invert max-w-none prose-headings:text-brand-white prose-p:text-brand-muted prose-strong:text-brand-white prose-li:text-brand-muted prose-a:text-brand-red prose-a:no-underline hover:prose-a:underline"
      dangerouslySetInnerHTML={{ __html: clean }}
    />
  );
}
