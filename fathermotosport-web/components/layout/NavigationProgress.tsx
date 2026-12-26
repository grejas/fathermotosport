"use client";

import { useEffect, useState } from "react";
import { usePathname, useSearchParams } from "next/navigation";

const MAXIMO_MS = 10_000;

/**
 * Barra fina arriba mientras carga la página siguiente. Reemplaza al spinner a pantalla
 * completa (app/[locale]/loading.tsx): ese archivo hacía que la respuesta saliera con
 * código 200 antes de saber si el producto o el artículo existía, y Google veía un
 * "soft 404" en vez de un 404.
 */
export function NavigationProgress() {
  const pathname = usePathname();
  const search = useSearchParams().toString();
  const [activa, setActiva] = useState(false);

  // Llegó la página nueva.
  useEffect(() => setActiva(false), [pathname, search]);

  useEffect(() => {
    const alHacerClic = (e: MouseEvent) => {
      if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const destino = e.target instanceof Element ? e.target : null;
      const enlace = destino?.closest("a");
      // Un botón dentro de la tarjeta (agregar al carrito) no navega.
      if (!enlace || destino?.closest("button") || enlace.closest("[data-sin-progreso]")) return;
      if ((enlace.target && enlace.target !== "_self") || enlace.hasAttribute("download")) return;
      const url = new URL(enlace.href, window.location.href);
      if (url.origin !== window.location.origin) return;
      if (url.pathname === window.location.pathname && url.search === window.location.search) return;
      setActiva(true);
    };
    document.addEventListener("click", alHacerClic);
    return () => document.removeEventListener("click", alHacerClic);
  }, []);

  // Si la navegación se cancela, la barra no queda colgada.
  useEffect(() => {
    if (!activa) return;
    const id = window.setTimeout(() => setActiva(false), MAXIMO_MS);
    return () => window.clearTimeout(id);
  }, [activa]);

  if (!activa) return null;
  return <div aria-hidden className="barra-navegacion pointer-events-none fixed inset-x-0 top-0 z-[100] h-[3px] origin-left bg-brand-red" />;
}
