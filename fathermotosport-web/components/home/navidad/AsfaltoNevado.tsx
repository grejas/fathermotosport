/**
 * Borde inferior del hero navideño: asfalto con la línea discontinua de la pista que
 * avanza, nieve acumulada encima y un piano (vibrador) rojo y blanco de curva.
 * SVG + CSS, decorativo.
 */
export function AsfaltoNevado() {
  return (
    <div aria-hidden className="pointer-events-none absolute inset-x-0 bottom-0 z-[1] h-16 md:h-20">
      {/* Asfalto */}
      <div className="absolute inset-x-0 bottom-3 top-5 bg-[linear-gradient(180deg,#232323,#161616)]">
        <span className="asfalto-linea absolute inset-x-0 top-1/2 h-[3px] -translate-y-1/2" />
      </div>
      {/* Piano de curva */}
      <div className="absolute inset-x-0 bottom-0 h-3 bg-[repeating-linear-gradient(90deg,#E8001D_0_28px,#F5F5F5_28px_56px)] opacity-90" />
      {/* Nieve acumulada sobre el asfalto */}
      <svg className="absolute inset-x-0 top-0 h-8 w-full md:h-9" viewBox="0 0 1200 36" preserveAspectRatio="none">
        <path
          d="M0 22 C40 10 80 12 120 20 C170 30 210 8 270 14 C320 19 350 28 410 22 C470 15 500 6 560 12 C620 18 650 30 710 24 C770 18 800 8 860 14 C920 20 950 28 1010 21 C1070 14 1110 10 1160 18 C1180 21 1190 22 1200 20 L1200 36 L0 36 Z"
          fill="#EEF3F8"
        />
        <path
          d="M0 28 C60 22 120 30 200 27 C300 23 380 31 480 28 C580 25 660 32 760 28 C860 24 960 31 1060 27 C1120 25 1170 28 1200 27 L1200 36 L0 36 Z"
          fill="#C9D6E3"
          opacity=".55"
        />
      </svg>
    </div>
  );
}
