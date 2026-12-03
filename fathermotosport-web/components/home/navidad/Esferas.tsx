import { useId } from "react";

/**
 * Esferas navideñas rojas colgando de hilos dorados: rojo profundo brillante, casquete y
 * aros dorados. SVG propio y decorativo; se balancean muy despacio (sin movimiento si el
 * visitante pidió "reducir movimiento").
 */
export interface EsferaProps {
  /** Posición horizontal (CSS left), p. ej. "62%". */
  x: string;
  /** Largo del hilo en px. */
  hilo: number;
  /** Escala de la esfera (1 = 52 px de diámetro). */
  escala?: number;
  /** Duración del balanceo en s (distinta en cada una para que no vayan sincronizadas). */
  ritmo?: number;
}

function Esfera({ x, hilo, escala = 1, ritmo = 6 }: EsferaProps) {
  const id = useId().replace(/:/g, "");
  const alto = hilo + 70;
  return (
    <span
      className="esfera-balanceo absolute top-0 block"
      style={{ left: x, width: 60 * escala, height: alto * escala, animationDuration: `${ritmo}s` }}
    >
      <svg viewBox={`0 0 60 ${alto}`} width={60 * escala} height={alto * escala} className="drop-shadow-[0_14px_18px_rgba(0,0,0,0.55)]">
        <defs>
          <radialGradient id={`${id}b`} cx=".35" cy=".3" r=".75">
            <stop offset="0" stopColor="#FF6A75" />
            <stop offset=".25" stopColor="#D2122E" />
            <stop offset=".7" stopColor="#7A0A1A" />
            <stop offset="1" stopColor="#3A0008" />
          </radialGradient>
          <linearGradient id={`${id}g`} x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stopColor="#8E6E2A" />
            <stop offset=".45" stopColor="#FFF4D6" />
            <stop offset=".6" stopColor="#E8C766" />
            <stop offset="1" stopColor="#8E6E2A" />
          </linearGradient>
        </defs>
        <line x1="30" y1="0" x2="30" y2={hilo} stroke="#E8C766" strokeOpacity=".65" strokeWidth="1" />
        <circle cx="30" cy={hilo} r="4" fill="none" stroke="#E8C766" strokeWidth="1.2" />
        <rect x="23" y={hilo + 3} width="14" height="9" rx="2" fill={`url(#${id}g)`} />
        <circle cx="30" cy={hilo + 36} r="26" fill={`url(#${id}b)`} />
        <path d={`M6 ${hilo + 32} C18 ${hilo + 38} 42 ${hilo + 38} 54 ${hilo + 32}`} fill="none" stroke="#E8C766" strokeOpacity=".75" strokeWidth="1.2" />
        <path d={`M7 ${hilo + 40} C18 ${hilo + 46} 42 ${hilo + 46} 53 ${hilo + 40}`} fill="none" stroke="#E8C766" strokeOpacity=".45" strokeWidth=".8" />
        <ellipse cx="21" cy={hilo + 24} rx="7" ry="4.5" fill="#fff" opacity=".35" transform={`rotate(-30 21 ${hilo + 24})`} />
        <circle cx="18" cy={hilo + 22} r="1.6" fill="#fff" opacity=".8" />
      </svg>
    </span>
  );
}

export function Esferas({ esferas, className = "" }: { esferas: EsferaProps[]; className?: string }) {
  return (
    <div aria-hidden className={`pointer-events-none absolute ${className}`}>
      {esferas.map((e, i) => (
        <Esfera key={i} {...e} />
      ))}
    </div>
  );
}
