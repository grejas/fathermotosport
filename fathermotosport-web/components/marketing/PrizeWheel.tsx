"use client";

import { useId } from "react";

/**
 * Ruleta del popup. El premio YA lo decidió el servidor; aquí solo se anima.
 *
 * 8 gajos iguales (pedido de Gerson, 10-dic-2026): 2 de 10 %, 4 de 5 % y 2 de «Gracias por tu
 * participación» (0 = sin premio). El tamaño de los gajos NO refleja la probabilidad: la
 * decide el servidor (config/popup.php) y no se muestra en la web.
 *
 * `navidad`: misma ruleta, vestida de temporada (gajos rojo satinado y verde pino, aro
 * dorado con luces que titilan, estrella al centro). Solo cambia el aspecto.
 */
const ORDEN = [10, 5, 0, 5, 10, 5, 0, 5];
const PASO = 360 / ORDEN.length;

type Slice = { percent: number; from: number; to: number };
const SLICES: Slice[] = ORDEN.map((percent, i) => ({ percent, from: i * PASO, to: (i + 1) * PASO }));

const C = 150; // centro del SVG (300×300)
const R = 140;
/** Versión navideña: gajos un poco más chicos para dejar sitio al aro con luces. */
const R_NAV = 128;
const LUCES = 24;

function punto(deg: number, r: number): [number, number] {
  const rad = ((deg - 90) * Math.PI) / 180;
  return [C + r * Math.cos(rad), C + r * Math.sin(rad)];
}

function gajo(from: number, to: number, r = R): string {
  const [x1, y1] = punto(from, r);
  const [x2, y2] = punto(to, r);
  return `M${C},${C} L${x1},${y1} A${r},${r} 0 ${to - from > 180 ? 1 : 0} 1 ${x2},${y2} Z`;
}

/** Estrella de 5 puntas centrada en (cx, cy). */
function estrella(cx: number, cy: number, rExt: number, rInt: number): string {
  return Array.from({ length: 10 }, (_, i) => {
    const r = i % 2 === 0 ? rExt : rInt;
    const a = ((i * 36 - 90) * Math.PI) / 180;
    return `${i === 0 ? "M" : "L"}${(cx + r * Math.cos(a)).toFixed(2)},${(cy + r * Math.sin(a)).toFixed(2)}`;
  }).join(" ") + " Z";
}

/** Grados que debe girar la rueda para que el premio quede bajo la flecha (arriba). */
export function anguloParaPremio(percent: number, vueltas = 6): number {
  const opciones = SLICES.filter((s) => s.percent === percent);
  const s = opciones[Math.floor(Math.random() * opciones.length)] ?? SLICES[1];
  const margen = (s.to - s.from) * 0.18;
  const dentro = s.from + margen + Math.random() * (s.to - s.from - 2 * margen);
  return vueltas * 360 + (360 - dentro);
}

interface PrizeWheelProps {
  rotation: number;
  spinning: boolean;
  label: string;
  navidad?: boolean;
  /** Más chica una vez que salió el premio, para que el formulario entre en pantalla. */
  compacta?: boolean;
  /** Texto de los gajos sin premio, en dos líneas (p. ej. «GRACIAS POR TU» / «PARTICIPACIÓN»). */
  sinPremio: [string, string];
}

export function PrizeWheel({ rotation, spinning, label, navidad = false, compacta = false, sinPremio }: PrizeWheelProps) {
  const uid = useId().replace(/:/g, "");
  const tamaño = compacta ? "max-w-[8.5rem]" : "max-w-[15rem] sm:max-w-[17rem]";
  const giro = {
    transform: `rotate(${rotation}deg)`,
    transition: spinning ? "transform 5.2s cubic-bezier(0.12, 0.72, 0.1, 1)" : "none",
  };

  return (
    <div
      className={`relative mx-auto aspect-square w-full transition-[max-width] duration-500 ease-out ${tamaño}`}
      role="img"
      aria-label={label}
    >
      {/* Flecha fija */}
      <svg
        viewBox="0 0 40 46"
        className={`absolute left-1/2 z-10 -translate-x-1/2 drop-shadow-lg ${compacta ? "top-[-4px] h-6 w-6" : "top-[-8px] h-10 w-9"}`}
        aria-hidden
      >
        {navidad ? (
          <>
            <defs>
              <linearGradient id={`${uid}-fl`} x1="0" y1="0" x2="1" y2="0">
                <stop offset="0" stopColor="#8E6E2A" />
                <stop offset=".45" stopColor="#FFF4D6" />
                <stop offset=".6" stopColor="#E8C766" />
                <stop offset="1" stopColor="#8E6E2A" />
              </linearGradient>
            </defs>
            <path d="M20 44 L7 14 Q20 8 33 14 Z" fill={`url(#${uid}-fl)`} stroke="#3A0008" strokeWidth="2" strokeLinejoin="round" />
            <path d={estrella(20, 11, 10, 4.2)} fill="#FFF4D6" stroke="#B8913A" strokeWidth="1.2" strokeLinejoin="round" />
          </>
        ) : (
          <path d="M20 44 L6 12 Q20 4 34 12 Z" fill="#F5C242" stroke="#0b0b0c" strokeWidth="2.5" strokeLinejoin="round" />
        )}
      </svg>

      <svg
        viewBox="0 0 300 300"
        className={`h-full w-full rounded-full ${
          navidad ? "shadow-[0_0_46px_rgba(232,199,102,0.35),0_0_80px_rgba(210,18,46,0.25)]" : "shadow-[0_0_40px_rgba(232,0,29,0.35)]"
        }`}
        style={giro}
        aria-hidden
      >
        <defs>
          <radialGradient id={`${uid}-g`} cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="#1a1a1d" />
            <stop offset="100%" stopColor="#0b0b0c" />
          </radialGradient>
          {navidad && (
            <>
              <radialGradient id={`${uid}-rojo`} cx="50%" cy="50%" r="50%">
                <stop offset="0%" stopColor="#7A0A1A" />
                <stop offset="55%" stopColor="#B80F27" />
                <stop offset="100%" stopColor="#D7193A" />
              </radialGradient>
              <radialGradient id={`${uid}-verde`} cx="50%" cy="50%" r="50%">
                <stop offset="0%" stopColor="#06301B" />
                <stop offset="55%" stopColor="#0C4A2B" />
                <stop offset="100%" stopColor="#146B3E" />
              </radialGradient>
              <linearGradient id={`${uid}-oro`} x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stopColor="#B8913A" />
                <stop offset=".3" stopColor="#E8C766" />
                <stop offset=".5" stopColor="#FFF4D6" />
                <stop offset=".7" stopColor="#E8C766" />
                <stop offset="1" stopColor="#8E6E2A" />
              </linearGradient>
            </>
          )}
        </defs>

        {navidad ? (
          <>
            {/* Aro dorado con luces */}
            <circle cx={C} cy={C} r={149} fill={`url(#${uid}-oro)`} />
            <circle cx={C} cy={C} r={143} fill="#2A0207" />
            {Array.from({ length: LUCES }, (_, i) => {
              const [lx, ly] = punto((i * 360) / LUCES, 136);
              return (
                <circle
                  key={i}
                  cx={lx}
                  cy={ly}
                  r={3.6}
                  className={i % 2 ? "ruleta-luz ruleta-luz--b" : "ruleta-luz"}
                  fill={i % 2 ? "#FFF4D6" : "#E8C766"}
                />
              );
            })}
            <circle cx={C} cy={C} r={R_NAV + 2} fill={`url(#${uid}-oro)`} />
          </>
        ) : (
          <>
            <circle cx={C} cy={C} r={R + 8} fill="#F5C242" />
            <circle cx={C} cy={C} r={R + 3} fill="#0b0b0c" />
          </>
        )}

        {SLICES.map((s, i) => {
          const r = navidad ? R_NAV : R;
          const alto = s.percent === 10;
          const nada = s.percent === 0;
          // Los gajos de 5 % alternan color entre sí (rojo / verde o rojo / rojo oscuro).
          const par = SLICES.slice(0, i).filter((x) => x.percent === 5).length % 2 === 0;
          const fill = navidad
            ? alto
              ? `url(#${uid}-oro)`
              : nada
                ? "#F3EEE4"
                : par
                  ? `url(#${uid}-rojo)`
                  : `url(#${uid}-verde)`
            : alto
              ? "#F5C242"
              : nada
                ? "#1d1d20"
                : par
                  ? "#E8001D"
                  : "#B80017";
          const mid = (s.from + s.to) / 2;
          const [tx, ty] = punto(mid, r * 0.66);
          const [sx, sy] = punto(mid, r * 0.34);
          const [nx, ny] = punto(mid, r * 0.6);
          return (
            <g key={i}>
              <path d={gajo(s.from, s.to, r)} fill={fill} stroke={navidad ? "#E8C766" : "#0b0b0c"} strokeWidth={navidad ? 1.5 : 2} />
              {nada ? (
                // Texto a lo largo del radio: así entra «PARTICIPACIÓN» en un gajo de 45°.
                <text
                  transform={`translate(${nx} ${ny}) rotate(${mid - 90})`}
                  textAnchor="middle"
                  fontWeight={900}
                  fontSize={9.5}
                  letterSpacing=".02em"
                  fill={navidad ? "#7A0A1A" : "#F5C242"}
                >
                  <tspan x="0" dy="-0.35em">
                    {sinPremio[0]}
                  </tspan>
                  <tspan x="0" dy="1.15em">
                    {sinPremio[1]}
                  </tspan>
                </text>
              ) : (
                <text
                  x={tx}
                  y={ty}
                  transform={`rotate(${mid} ${tx} ${ty})`}
                  textAnchor="middle"
                  dominantBaseline="middle"
                  fontWeight={900}
                  fontSize={alto ? 25 : 26}
                  fill={alto ? (navidad ? "#3A0008" : "#0b0b0c") : "#fff"}
                  style={navidad && !alto ? { paintOrder: "stroke", stroke: "rgba(0,0,0,.35)", strokeWidth: 3 } : undefined}
                >
                  {s.percent}%
                </text>
              )}
              {/* Copo pequeño en los gajos de 5 % (solo Navidad) */}
              {navidad && s.percent === 5 && (
                <g transform={`translate(${sx} ${sy}) rotate(${mid})`} stroke="#FFF4D6" strokeOpacity=".7" strokeWidth="1.4" strokeLinecap="round">
                  <line x1="0" y1="-6" x2="0" y2="6" />
                  <line x1="-5.2" y1="-3" x2="5.2" y2="3" />
                  <line x1="-5.2" y1="3" x2="5.2" y2="-3" />
                </g>
              )}
            </g>
          );
        })}

        {navidad ? (
          <>
            <circle cx={C} cy={C} r="27" fill="#2A0207" stroke={`url(#${uid}-oro)`} strokeWidth="5" />
            <path d={estrella(C, C + 1, 17, 7)} fill={`url(#${uid}-oro)`} stroke="#FFF4D6" strokeWidth=".8" strokeLinejoin="round" />
          </>
        ) : (
          <>
            <circle cx={C} cy={C} r="26" fill={`url(#${uid}-g)`} stroke="#F5C242" strokeWidth="4" />
            <text x={C} y={C + 1} textAnchor="middle" dominantBaseline="middle" fontWeight={900} fontSize="11" fill="#F5C242">
              FMS
            </text>
          </>
        )}
      </svg>
    </div>
  );
}
