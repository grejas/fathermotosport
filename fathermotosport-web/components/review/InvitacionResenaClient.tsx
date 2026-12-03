"use client";

import { useEffect, useState } from "react";
import { useLocale, useTranslations } from "next-intl";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Link } from "@/lib/i18n/navigation";
import { getInvitacionResena, submitInvitacionResena, type InvitacionResena } from "@/lib/api/ventas";
import { ProductoResena } from "./OrderReviewClient";

/**
 * Página del enlace que el equipo manda por WhatsApp (fathermotosport.com/r/{token}):
 * un solo producto, sin cuenta. Si el enlace ya se usó o venció, lo dice.
 */
export function InvitacionResenaClient({ token }: { token: string }) {
  const t = useTranslations("order_review");
  const locale = useLocale();
  const [estado, setEstado] = useState<"cargando" | "listo" | "error">("cargando");
  const [inv, setInv] = useState<InvitacionResena | null>(null);
  const [hecha, setHecha] = useState(false);

  useEffect(() => {
    getInvitacionResena(token, locale)
      .then((d) => {
        setInv(d);
        setHecha(d.status === "usada");
        setEstado("listo");
      })
      .catch(() => setEstado("error"));
  }, [token, locale]);

  if (estado === "cargando") {
    return <div className="h-64 animate-pulse rounded-2xl bg-white/5" />;
  }

  if (estado === "error" || !inv || (inv.status === "vencida" && !hecha)) {
    return (
      <div className="rounded-2xl border border-white/10 bg-brand-card p-6 text-center">
        <h1 className="text-xl font-bold text-brand-white">{t("invalid_title")}</h1>
        <p className="mt-2 text-sm text-brand-muted">{inv?.status === "vencida" ? t("invite_expired_body") : t("invalid_body")}</p>
        <Link href="/" className="mt-5 inline-block">
          <Button variant="primary">{t("back_store")}</Button>
        </Link>
      </div>
    );
  }

  if (hecha) {
    return (
      <div className="rounded-2xl border border-cat-boots/30 bg-cat-boots/10 p-6 text-center">
        <CheckCircle2 className="mx-auto text-cat-boots" size={32} aria-hidden />
        <h1 className="mt-3 text-2xl font-black text-brand-white">{t("invite_used_title", { name: inv.first_name })}</h1>
        <p className="mt-2 text-sm text-brand-muted">{t("invite_used_body")}</p>
        <Link href="/catalog" className="mt-5 inline-block">
          <Button variant="primary">{t("see_catalog")}</Button>
        </Link>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-bold uppercase tracking-[0.2em] text-brand-red">{t("eyebrow")}</p>
        <h1 className="mt-2 text-3xl font-black text-brand-white">
          {t("invite_title", { name: inv.first_name, product: inv.product.name })}
        </h1>
        <p className="mt-2 text-sm leading-relaxed text-brand-muted">{t("intro")}</p>
      </div>
      <ProductoResena
        producto={{ ...inv.product, reviewed: false }}
        estrellasIniciales={0}
        onHecha={() => setHecha(true)}
        enviarResena={(r) => submitInvitacionResena(token, r)}
      />
    </div>
  );
}
