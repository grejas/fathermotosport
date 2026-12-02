"use client";

import { useId } from "react";

/**
 * Ruleta del popup. El resultado YA lo decidió el servidor; aquí solo se anima.
 *
 * Cada gajo ocupa exactamente su probabilidad real (config/popup.php en la API):
 * 10 % = 5 % del círculo (18°), 5 % = 35 % (126°) y "Gracias por participar" = 60 % (216°).
 * El 5 % y el sin premio se reparten en 3 gajos cada uno solo por estética; la suma por
 * resultado no cambia. Así la ruleta no promete más de lo que da.
 */
type Slice = { percent: number; from: number; to: number };

const GRADOS: Record<number, number> = { 10: 18, 5: 126, 0: 216 };
const REPETICIONES = 3;

const SLICES: Slice[] = (() => {
  const orden: number[] = [10];
  for (let i = 0; i < REPETICIONES; i++) orden.push(5, 0);
  let desde = 0;
  return orden.map((percent) => {
    const tam = percent === 10 ? GRADOS[10] : GRADOS[percent] / REPETICIONES;
    const s = { percent, from: desde, to: desde + tam };
    desde += tam;
    return s;
  });
})();

const C = 150; // centro del SVG (300×300)
const R = 140;

function punto(deg: number, r: number): [number, number] {
  const rad = ((deg - 90) * Math.PI) / 180;
  return [C + r * Math.cos(rad), C + r * Math.sin(rad)];
}

function gajo(from: number, to: number): string {
  const [x1, y1] = punto(from, R);
  const [x2, y2] = punto(to, R);
  return `M${C},${C} L${x1},${y1} A${R},${R} 0 ${to - from > 180 ? 1 : 0} 1 ${x2},${y2} Z`;
}

/** Grados que debe girar la rueda para que el premio quede bajo la flecha (arriba). */
export function anguloParaPremio(percent: number, vueltas = 6): number {
  const opciones = SLICES.filter((s) => s.percent === percent);
  const s = opciones[Math.floor(Math.random() * opciones.length)] ?? SLICES[2];
  const margen = (s.to - s.from) * 0.18;
  const dentro = s.from + margen + Math.random() * (s.to - s.from - 2 * margen);
  return vueltas * 360 + (360 - dentro);
}

export function PrizeWheel({
  rotation,
  spinning,
  label,
  noPrizeLabel,
}: {
  rotation: number;
  spinning: boolean;
  label: string;
  /** Texto corto del gajo sin premio ("GRACIAS"). */
  noPrizeLabel: string;
}) {
  const uid = useId();
  return (
    <div className="relative mx-auto aspect-square w-full max-w-[17rem]" role="img" aria-label={label}>
      {/* Flecha fija */}
      <svg viewBox="0 0 40 40" className="absolute left-1/2 top-[-6px] z-10 h-9 w-9 -translate-x-1/2 drop-shadow-lg" aria-hidden>
        <path d="M20 38 L6 6 Q20 -2 34 6 Z" fill="#F5C242" stroke="#0b0b0c" strokeWidth="2.5" strokeLinejoin="round" />
      </svg>
      <svg
        viewBox="0 0 300 300"
        className="h-full w-full rounded-full shadow-[0_0_40px_rgba(232,0,29,0.35)]"
        style={{
          transform: `rotate(${rotation}deg)`,
          transition: spinning ? "transform 5.2s cubic-bezier(0.12, 0.72, 0.1, 1)" : "none",
        }}
        aria-hidden
      >
        <defs>
          <radialGradient id={`${uid}-g`} cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="#1a1a1d" />
            <stop offset="100%" stopColor="#0b0b0c" />
          </radialGradient>
        </defs>
        <circle cx={C} cy={C} r={R + 8} fill="#F5C242" />
        <circle cx={C} cy={C} r={R + 3} fill="#0b0b0c" />
        {SLICES.map((s, i) => {
          const alto = s.percent === 10;
          const nada = s.percent === 0;
          const fill = alto ? "#F5C242" : nada ? "#26262b" : "#E8001D";
          const mid = (s.from + s.to) / 2;
          const [tx, ty] = punto(mid, alto ? R - 34 : R * 0.66);
          return (
            <g key={i}>
              <path d={gajo(s.from, s.to)} fill={fill} stroke="#0b0b0c" strokeWidth="2" />
              <text
                x={tx}
                y={ty}
                transform={`rotate(${mid} ${tx} ${ty})`}
                textAnchor="middle"
                dominantBaseline="middle"
                fontWeight={900}
                fontSize={alto ? 15 : nada ? 14 : 24}
                letterSpacing={nada ? 1 : 0}
                fill={alto ? "#0b0b0c" : nada ? "#a1a1aa" : "#fff"}
              >
                {nada ? noPrizeLabel : `${s.percent}%`}
              </text>
            </g>
          );
        })}
        <circle cx={C} cy={C} r="26" fill={`url(#${uid}-g)`} stroke="#F5C242" strokeWidth="4" />
        <text x={C} y={C + 1} textAnchor="middle" dominantBaseline="middle" fontWeight={900} fontSize="11" fill="#F5C242">
          FMS
        </text>
      </svg>
    </div>
  );
}
