/**
 * Bandera a cuadros rojo y verde que corre bajo el navbar: el "Gran Premio de Navidad".
 * Solo CSS (conic-gradient). Con "reducir movimiento" queda quieta.
 */
export function BanderaCuadros({ className = "" }: { className?: string }) {
  return (
    <div aria-hidden className={`bandera-cuadros pointer-events-none ${className}`}>
      <span className="bandera-cuadros__tela" />
    </div>
  );
}
