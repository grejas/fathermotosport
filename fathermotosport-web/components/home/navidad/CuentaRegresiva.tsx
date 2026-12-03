"use client";

import { useEffect, useState } from "react";
import { useTranslations } from "next-intl";

/**
 * Cuenta regresiva a Nochebuena (24-dic, 00:00 hora del visitante), cifras finas con
 * separadores dorados. Se calcula en el navegador después de montar (sin diferencias con el HTML del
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
    <div className="mt-8">
      <p className="text-[11px] font-semibold uppercase tracking-[0.24em] text-brand-muted">{t("count_label")}</p>
      <div className="mt-3 flex items-stretch" aria-live="off">
        {partes.map((p, i) => (
          <div key={p.l} className={i > 0 ? "ml-5 border-l border-[#D2122E]/50 pl-5" : ""}>
            <span className="block text-4xl font-light tabular-nums leading-none text-brand-white">
              {String(p.v).padStart(2, "0")}
            </span>
            <span className="mt-2 block text-[10px] font-semibold uppercase tracking-[0.22em] text-[#E8C766]">{p.l}</span>
          </div>
        ))}
      </div>
    </div>
  );
}
