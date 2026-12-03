/**
 * Nieve del hero navideño: solo CSS (sin JS ni canvas), copos con posiciones fijas
 * (calculadas, no aleatorias: el HTML del servidor y el del navegador coinciden).
 * Con "reducir movimiento" activado no cae: quedan algunos copos quietos.
 */
const COPOS = Array.from({ length: 42 }, (_, i) => {
  // Secuencias deterministas que se ven irregulares.
  const x = (i * 37.7) % 100;
  const tam = 2 + ((i * 7) % 5); // 2–6 px
  const dur = 9 + ((i * 13) % 11); // 9–19 s
  const delay = -((i * 5.3) % 19); // ya cayendo al cargar
  const deriva = ((i * 11) % 2 === 0 ? 1 : -1) * (12 + ((i * 3) % 24));
  const opacidad = 0.35 + ((i * 17) % 50) / 100;
  return { x, tam, dur, delay, deriva, opacidad };
});

export function Nieve() {
  return (
    <div aria-hidden className="nieve pointer-events-none absolute inset-0 z-[1] overflow-hidden">
      {COPOS.map((c, i) => (
        <span
          key={i}
          className="nieve-copo"
          style={
            {
              left: `${c.x}%`,
              width: c.tam,
              height: c.tam,
              opacity: c.opacidad,
              animationDuration: `${c.dur}s`,
              animationDelay: `${c.delay}s`,
              "--deriva": `${c.deriva}px`,
            } as React.CSSProperties
          }
        />
      ))}
    </div>
  );
}
