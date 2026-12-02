/**
 * Fechas estimadas de entrega a partir de un plazo en días hábiles.
 *
 * Los plazos de cada opción de envío (estimated_days_min / estimated_days_max,
 * editables en el panel → Opciones de envío) son días hábiles TOTALES: procesamiento
 * (compra al proveedor y despacho desde China) + tránsito hasta el país del cliente.
 * Sábados y domingos no cuentan.
 */

/** Suma `days` días hábiles (lunes a viernes) a `from`, sin modificar `from`. */
export function addBusinessDays(from: Date, days: number): Date {
  const result = new Date(from.getFullYear(), from.getMonth(), from.getDate());
  let remaining = Math.max(0, Math.floor(days));
  while (remaining > 0) {
    result.setDate(result.getDate() + 1);
    const weekday = result.getDay();
    if (weekday !== 0 && weekday !== 6) remaining--;
  }
  return result;
}

/** Rango de entrega { from, to } para un plazo min–max en días hábiles. */
export function deliveryRange(
  minDays: number,
  maxDays: number,
  today: Date = new Date()
): { from: Date; to: Date } {
  const lo = Math.min(minDays, maxDays);
  const hi = Math.max(minDays, maxDays);
  return { from: addBusinessDays(today, lo), to: addBusinessDays(today, hi) };
}

/** "18 dic" / "18 de dez" / "Dec 18" según el idioma del sitio. */
export function formatDeliveryDate(date: Date, locale: string): string {
  const tag = locale === "pt" ? "pt-BR" : locale === "en" ? "en-US" : "es";
  return new Intl.DateTimeFormat(tag, { day: "numeric", month: "short" })
    .format(date)
    .replace(/\.$/, "");
}

/**
 * Navidad: ¿el pedido hecho `today` llega a más tardar el 24 de diciembre con el plazo
 * MÁXIMO (el peor caso)? Y, si llega, hasta qué día se puede pedir para que siga llegando.
 * Solo se evalúa del 15 de noviembre al 24 de diciembre; fuera de esa ventana, null.
 * Nunca se promete Navidad con el plazo mínimo.
 */
export function christmasDeadline(
  maxDays: number,
  today: Date = new Date()
): { arrives: boolean; orderBy: Date | null } | null {
  const y = today.getFullYear();
  const start = new Date(y, 10, 15);
  const eve = new Date(y, 11, 24);
  const hoy = new Date(y, today.getMonth(), today.getDate());
  if (hoy < start || hoy > eve) return null;
  if (addBusinessDays(hoy, maxDays) > eve) return { arrives: false, orderBy: null };
  let orderBy = new Date(hoy);
  for (let d = new Date(hoy); d <= eve; d.setDate(d.getDate() + 1)) {
    if (addBusinessDays(d, maxDays) <= eve) orderBy = new Date(d);
    else break;
  }
  return { arrives: true, orderBy };
}
