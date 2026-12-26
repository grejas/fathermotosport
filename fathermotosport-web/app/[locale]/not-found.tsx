"use client";

import { useTranslations } from "next-intl";
import { Button } from "@/components/ui/Button";
import { Link } from "@/lib/i18n/navigation";

export default function NotFound() {
  const t = useTranslations("page_404");
  return (
    <div className="flex min-h-screen flex-col items-center justify-center px-4 text-center">
      <p className="text-7xl font-extrabold text-brand-red">404</p>
      <h1 className="mt-4 text-2xl font-bold text-brand-white">{t("title")}</h1>
      <p className="mt-2 max-w-md text-brand-muted">{t("text")}</p>
      <div className="mt-6 flex flex-wrap justify-center gap-3">
        <Link href="/catalog">
          <Button variant="primary">{t("catalog")}</Button>
        </Link>
        <Link href="/">
          <Button variant="glass">{t("home")}</Button>
        </Link>
      </div>
    </div>
  );
}
