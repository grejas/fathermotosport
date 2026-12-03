/**
 * Nieve fina con polvo dorado del hero navideño: solo CSS (sin JS ni canvas), partículas
 * con posiciones fijas (calculadas, no aleatorias: el HTML del servidor y el del
 * navegador coinciden). Una de cada tres es dorada y titila. Pocas, lentas y pequeñas:
 * ambiente, no decoración infantil. Con "reducir movimiento" quedan quietas.
 */
const COPOS = Array.from({ length: 30 }, (_, i) => {
  // Secuencias deterministas que se ven irregulares.
  const x = (i * 37.7) % 100;
  const tam = 1.5 + ((i * 7) % 4) * 0.8; // 1,5–3,9 px
  const dur = 16 + ((i * 13) % 14); // 16–29 s: caída lenta
  const delay = -((i * 5.3) % 29); // ya cayendo al cargar
  const deriva = ((i * 11) % 2 === 0 ? 1 : -1) * (12 + ((i * 3) % 24));
  const opacidad = 0.3 + ((i * 17) % 45) / 100;
  const oro = i % 3 === 0;
  return { x, tam, dur, delay, deriva, opacidad, oro };
});

export function Nieve() {
  return (
    <div aria-hidden className="nieve pointer-events-none absolute inset-0 z-[1] overflow-hidden">
      {COPOS.map((c, i) => (
        <span
          key={i}
          className={c.oro ? "nieve-copo nieve-copo--oro" : "nieve-copo"}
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
