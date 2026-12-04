"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { useTranslations } from "next-intl";
import { ChevronLeft, ChevronRight, RotateCcw, X, ZoomIn, ZoomOut } from "lucide-react";
import type { ProductImage } from "@/lib/types";
import { getImageUrl } from "@/lib/utils";

const MIN_SCALE = 1;
const MAX_SCALE = 5;
const DOUBLE_TAP_SCALE = 2.5;
const DOUBLE_TAP_MS = 300;
const SWIPE_PX = 70;

type Punto = { x: number; y: number };

const limitar = (v: number, min: number, max: number) => Math.min(max, Math.max(min, v));

/**
 * Visor a pantalla completa para las fotos del producto, con zoom de verdad:
 * rueda del mouse, pellizco con dos dedos, doble toque/clic, botones +/−, arrastre para
 * moverse cuando está ampliada, y flechas / deslizamiento para cambiar de foto.
 * Sin librerías: eventos de puntero (mouse, dedo y lápiz con el mismo código).
 */
export function ImageLightbox({
  fotos,
  inicio,
  nombre,
  onClose,
}: {
  fotos: ProductImage[];
  inicio: number;
  nombre: string;
  onClose: () => void;
}) {
  const t = useTranslations("gallery");
  const [indice, setIndice] = useState(inicio);
  const [vista, setVista] = useState({ s: 1, x: 0, y: 0 });
  const [gesto, setGesto] = useState(false);
  const escenario = useRef<HTMLDivElement>(null);
  const botonCerrar = useRef<HTMLButtonElement>(null);
  const vistaRef = useRef(vista);
  vistaRef.current = vista;

  const punteros = useRef(new Map<number, Punto>());
  const inicioGesto = useRef<{ dist: number; mid: Punto; vista: typeof vista; punto: Punto } | null>(null);
  const ultimoToque = useRef<{ t: number; p: Punto } | null>(null);
  const movido = useRef(false);

  const total = fotos.length;
  const foto = fotos[indice];

  const medidas = () => {
    const r = escenario.current?.getBoundingClientRect();
    return { w: r?.width ?? 0, h: r?.height ?? 0, cx: (r?.left ?? 0) + (r?.width ?? 0) / 2, cy: (r?.top ?? 0) + (r?.height ?? 0) / 2 };
  };

  /** Mantiene la foto dentro del marco: no se puede arrastrar al vacío. */
  const acotar = useCallback((s: number, x: number, y: number) => {
    const { w, h } = medidas();
    const maxX = (w * (s - 1)) / 2;
    const maxY = (h * (s - 1)) / 2;
    return { s, x: s <= 1 ? 0 : limitar(x, -maxX, maxX), y: s <= 1 ? 0 : limitar(y, -maxY, maxY) };
  }, []);

  const reiniciar = useCallback(() => setVista({ s: 1, x: 0, y: 0 }), []);

  const ir = useCallback(
    (delta: number) => {
      if (total < 2) return;
      setIndice((i) => (i + delta + total) % total);
      reiniciar();
    },
    [total, reiniciar]
  );

  /** Zoom hacia un punto de la pantalla (relativo al centro del marco). */
  const zoomEn = useCallback(
    (nuevaEscala: number, px: number, py: number) => {
      const v = vistaRef.current;
      const s2 = limitar(nuevaEscala, MIN_SCALE, MAX_SCALE);
      const cx = (px - v.x) / v.s;
      const cy = (py - v.y) / v.s;
      setVista(acotar(s2, px - cx * s2, py - cy * s2));
    },
    [acotar]
  );

  // Teclado, bloqueo del scroll de la página y foco.
  useEffect(() => {
    const previo = document.activeElement as HTMLElement | null;
    const overflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    botonCerrar.current?.focus();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      else if (e.key === "ArrowLeft") ir(-1);
      else if (e.key === "ArrowRight") ir(1);
      else if (e.key === "+" || e.key === "=") zoomEn(vistaRef.current.s * 1.4, 0, 0);
      else if (e.key === "-") zoomEn(vistaRef.current.s / 1.4, 0, 0);
      else if (e.key === "0") reiniciar();
    };
    window.addEventListener("keydown", onKey);
    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = overflow;
      previo?.focus?.();
    };
  }, [onClose, ir, zoomEn, reiniciar]);

  const distancia = (a: Punto, b: Punto) => Math.hypot(a.x - b.x, a.y - b.y);
  const medio = (a: Punto, b: Punto): Punto => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });

  const onPointerDown = (e: React.PointerEvent) => {
    (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
    punteros.current.set(e.pointerId, { x: e.clientX, y: e.clientY });
    movido.current = false;
    setGesto(true);
    const { cx, cy } = medidas();
    const pts = [...punteros.current.values()];
    if (pts.length === 2) {
      const m = medio(pts[0], pts[1]);
      inicioGesto.current = { dist: distancia(pts[0], pts[1]), mid: { x: m.x - cx, y: m.y - cy }, vista: vistaRef.current, punto: m };
    } else {
      inicioGesto.current = { dist: 0, mid: { x: 0, y: 0 }, vista: vistaRef.current, punto: { x: e.clientX, y: e.clientY } };
    }
  };

  const onPointerMove = (e: React.PointerEvent) => {
    if (!punteros.current.has(e.pointerId) || !inicioGesto.current) return;
    punteros.current.set(e.pointerId, { x: e.clientX, y: e.clientY });
    const pts = [...punteros.current.values()];
    const g = inicioGesto.current;
    const { cx, cy } = medidas();

    if (pts.length >= 2 && g.dist > 0) {
      const m = medio(pts[0], pts[1]);
      const s2 = limitar(g.vista.s * (distancia(pts[0], pts[1]) / g.dist), MIN_SCALE, MAX_SCALE);
      const px = g.mid.x;
      const py = g.mid.y;
      const contenidoX = (px - g.vista.x) / g.vista.s;
      const contenidoY = (py - g.vista.y) / g.vista.s;
      setVista(acotar(s2, m.x - cx - contenidoX * s2, m.y - cy - contenidoY * s2));
      movido.current = true;
    } else if (pts.length === 1 && g.vista.s > 1) {
      const dx = e.clientX - g.punto.x;
      const dy = e.clientY - g.punto.y;
      if (Math.abs(dx) + Math.abs(dy) > 3) movido.current = true;
      setVista(acotar(g.vista.s, g.vista.x + dx, g.vista.y + dy));
    } else if (pts.length === 1) {
      if (Math.abs(e.clientX - g.punto.x) + Math.abs(e.clientY - g.punto.y) > 8) movido.current = true;
    }
  };

  const onPointerUp = (e: React.PointerEvent) => {
    const g = inicioGesto.current;
    const eraUno = punteros.current.size === 1;
    punteros.current.delete(e.pointerId);
    if (punteros.current.size > 0) {
      // Quedó un dedo: sigue arrastrando desde donde está.
      const [resto] = [...punteros.current.values()];
      inicioGesto.current = { dist: 0, mid: { x: 0, y: 0 }, vista: vistaRef.current, punto: resto };
      return;
    }
    setGesto(false);
    inicioGesto.current = null;
    if (!g || !eraUno) return;

    const dx = e.clientX - g.punto.x;
    // Con la foto sin ampliar, deslizar de lado cambia de foto.
    if (g.vista.s <= 1 && Math.abs(dx) > SWIPE_PX && Math.abs(dx) > Math.abs(e.clientY - g.punto.y)) {
      ir(dx < 0 ? 1 : -1);
      ultimoToque.current = null;
      return;
    }
    if (movido.current) {
      ultimoToque.current = null;
      return;
    }
    // Doble toque / doble clic: alterna entre ver completa y ampliada en ese punto.
    const ahora = Date.now();
    const p = { x: e.clientX, y: e.clientY };
    const previo = ultimoToque.current;
    if (previo && ahora - previo.t < DOUBLE_TAP_MS && distancia(previo.p, p) < 30) {
      const { cx, cy } = medidas();
      if (vistaRef.current.s > 1) reiniciar();
      else zoomEn(DOUBLE_TAP_SCALE, p.x - cx, p.y - cy);
      ultimoToque.current = null;
    } else {
      ultimoToque.current = { t: ahora, p };
    }
  };

  const onWheel = (e: React.WheelEvent) => {
    const { cx, cy } = medidas();
    zoomEn(vistaRef.current.s * Math.exp(-e.deltaY * 0.0018), e.clientX - cx, e.clientY - cy);
  };

  if (!foto) return null;
  const ampliada = vista.s > 1;

  return createPortal(
    <div role="dialog" aria-modal="true" aria-label={nombre} className="fixed inset-0 z-[200] flex flex-col bg-black/95 text-white">
      <div className="flex items-center justify-between gap-3 px-4 py-3">
        <p className="truncate text-sm text-white/70" aria-live="polite">
          {total > 1 ? `${indice + 1} / ${total} · ` : ""}
          {nombre}
        </p>
        <div className="flex items-center gap-1">
          <button type="button" onClick={() => zoomEn(vista.s / 1.5, 0, 0)} disabled={vista.s <= MIN_SCALE} aria-label={t("zoom_out")} className="rounded-full p-2 transition hover:bg-white/10 disabled:opacity-30">
            <ZoomOut size={20} />
          </button>
          <button type="button" onClick={() => zoomEn(vista.s * 1.5, 0, 0)} disabled={vista.s >= MAX_SCALE} aria-label={t("zoom_in")} className="rounded-full p-2 transition hover:bg-white/10 disabled:opacity-30">
            <ZoomIn size={20} />
          </button>
          <button type="button" onClick={reiniciar} disabled={!ampliada} aria-label={t("zoom_reset")} className="rounded-full p-2 transition hover:bg-white/10 disabled:opacity-30">
            <RotateCcw size={18} />
          </button>
          <button ref={botonCerrar} type="button" onClick={onClose} aria-label={t("zoom_close")} className="ml-1 rounded-full bg-white/10 p-2 transition hover:bg-white/20">
            <X size={20} />
          </button>
        </div>
      </div>

      <div
        ref={escenario}
        className="relative flex-1 select-none overflow-hidden"
        style={{ touchAction: "none", cursor: ampliada ? (gesto ? "grabbing" : "grab") : "zoom-in" }}
        onPointerDown={onPointerDown}
        onPointerMove={onPointerMove}
        onPointerUp={onPointerUp}
        onPointerCancel={onPointerUp}
        onWheel={onWheel}
      >
        {/* eslint-disable-next-line @next/next/no-img-element -- original a tamaño completo: el optimizador la reduciría y se vería borrosa al ampliar */}
        <img
          key={foto.id}
          src={getImageUrl(foto.url)}
          alt={nombre}
          draggable={false}
          className="absolute inset-0 h-full w-full object-contain"
          style={{
            transform: `translate(${vista.x}px, ${vista.y}px) scale(${vista.s})`,
            transition: gesto ? "none" : "transform 0.2s ease-out",
            willChange: "transform",
          }}
        />

        {total > 1 && (
          <>
            <button type="button" onClick={() => ir(-1)} onPointerDown={(e) => e.stopPropagation()} aria-label={t("prev")} className="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 p-3 backdrop-blur-sm transition hover:bg-black/70">
              <ChevronLeft size={24} />
            </button>
            <button type="button" onClick={() => ir(1)} onPointerDown={(e) => e.stopPropagation()} aria-label={t("next")} className="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 p-3 backdrop-blur-sm transition hover:bg-black/70">
              <ChevronRight size={24} />
            </button>
          </>
        )}
      </div>

      <p className="px-4 py-3 text-center text-xs text-white/50">{t("zoom_hint")}</p>
    </div>,
    document.body
  );
}
