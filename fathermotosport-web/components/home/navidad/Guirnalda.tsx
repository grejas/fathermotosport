/**
 * Guirnalda de luces bajo el navbar: un cable en curva y focos que titilan en los
 * colores de la marca (rojo, dorado) más verde pino y blanco cálido. Solo CSS/SVG.
 */
const COLORES = ["#E8001D", "#E8C766", "#1F9D55", "#FFF4D6"];
const FOCOS = 28;

export function Guirnalda() {
  return (
    <div aria-hidden className="pointer-events-none absolute inset-x-0 top-0 z-[2] h-10 overflow-hidden">
      <svg className="absolute inset-x-0 top-0 h-6 w-full" viewBox="0 0 1000 24" preserveAspectRatio="none">
        <path
          d="M0 4 Q 35.7 20 71.4 4 T 142.8 4 T 214.2 4 T 285.6 4 T 357 4 T 428.4 4 T 499.8 4 T 571.2 4 T 642.6 4 T 714 4 T 785.4 4 T 856.8 4 T 928.2 4 T 1000 4"
          fill="none"
          stroke="rgba(245,245,245,0.18)"
          strokeWidth="1.2"
        />
      </svg>
      <div className="absolute inset-x-0 top-0 flex h-6 justify-between px-[1.2%]">
        {Array.from({ length: FOCOS }, (_, i) => {
          const color = COLORES[i % COLORES.length];
          // Los focos cuelgan del punto más bajo de cada curva y del más alto, alternados.
          const abajo = i % 2 === 0;
          return (
            <span
              key={i}
              className="guirnalda-foco"
              style={
                {
                  marginTop: abajo ? 12 : 3,
                  background: color,
                  boxShadow: `0 0 10px 2px ${color}AA`,
                  animationDelay: `${(i * 0.37) % 2.4}s`,
                  "--foco": color,
                } as React.CSSProperties
              }
            />
          );
        })}
      </div>
    </div>
  );
}
