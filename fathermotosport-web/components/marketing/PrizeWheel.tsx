"use client";

import { useId } from "react";

/**
 * Ruleta del popup. El premio YA lo decidió el servidor; aquí solo se anima.
 *
 * Las porciones son proporcionales a la probabilidad real: el 10 % ocupa el 10 % del círculo
 * (36°) y el 5 % el 90 % restante (repartido en 6 gajos solo por estética). Así la ruleta
 * no promete más de lo que da.
 */
const PRIZE_HIGH = { percent: 10, from: 0, to: 36 };
const LOW_COUNT = 6;
const LOW_SIZE = (360 - PRIZE_HIGH.to) / LOW_COUNT;

type Slice = { percent: number; from: number; to: number };
const SLICES: Slice[] = [
  PRIZE_HIGH,
  ...Array.from({ length: LOW_COUNT }, (_, i) => ({
    percent: 5,
    from: PRIZE_HIGH.to + i * LOW_SIZE,
    to: PRIZE_HIGH.to + (i + 1) * LOW_SIZE,
  })),
];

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
  const s = opciones[Math.floor(Math.random() * opciones.length)] ?? SLICES[1];
  const margen = (s.to - s.from) * 0.18;
  const dentro = s.from + margen + Math.random() * (s.to - s.from - 2 * margen);
  return vueltas * 360 + (360 - dentro);
}

export function PrizeWheel({ rotation, spinning, label }: { rotation: number; spinning: boolean; label: string }) {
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
          const fill = alto ? "#F5C242" : i % 2 ? "#E8001D" : "#B80017";
          const mid = (s.from + s.to) / 2;
          const [tx, ty] = punto(mid, alto ? R - 34 : R * 0.68);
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
                fontSize={alto ? 18 : 26}
                fill={alto ? "#0b0b0c" : "#fff"}
              >
                {s.percent}%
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
