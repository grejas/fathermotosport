"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";
import { Timer } from "lucide-react";

/**
 * Cuenta regresiva a Nochebuena (24-dic, 00:00 hora del visitante) estilo cronómetro de
 * vuelta. Se calcula en el navegador después de montar (sin diferencias con el HTML del
 * servidor). Del 24-dic en adelante no se muestra.
 */
export function CuentaRegresiva() {
  const t = useTranslations("navidad");
  const [faltan, setFaltan] = useState<number | null>(null);

  useEffect(() => {
    const calcular = () => {
      const ahora = new Date();
      const meta = new Date(ahora.getFullYear(), 11, 24, 0, 0, 0);
      setFaltan(meta.getTime() - ahora.getTime());
    };
    calcular();
    const id = setInterval(calcular, 30_000);
    return () => clearInterval(id);
  }, []);

  if (faltan === null || faltan <= 0) return null;

  const min = Math.floor(faltan / 60_000);
  const partes = [
    { v: Math.floor(min / 1440), l: t("count_days") },
    { v: Math.floor((min % 1440) / 60), l: t("count_hours") },
    { v: min % 60, l: t("count_minutes") },
  ];

  return (
    <div className="mt-6 inline-flex items-center gap-3 rounded-2xl border border-white/10 bg-black/50 px-4 py-3 backdrop-blur-sm">
      <Timer size={18} className="shrink-0 text-brand-red" aria-hidden />
      <span className="text-[11px] font-semibold uppercase leading-tight tracking-[0.16em] text-brand-muted">
        {t("count_label")}
      </span>
      <span className="flex items-end gap-2" aria-live="off">
        {partes.map((p) => (
          <span key={p.l} className="flex flex-col items-center">
            <span className="min-w-[2.4ch] rounded-md bg-white/[0.06] px-1.5 py-0.5 text-center font-mono text-xl font-black tabular-nums text-brand-white">
              {String(p.v).padStart(2, "0")}
            </span>
            <span className="mt-0.5 text-[10px] uppercase tracking-wider text-brand-muted">{p.l}</span>
          </span>
        ))}
      </span>
    </div>
  );
}
