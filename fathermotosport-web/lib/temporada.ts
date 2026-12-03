/**
 * Temporadas de la portada. La navideña va del 1 de diciembre al 6 de enero (Reyes),
 * en hora de Bolivia (UTC-4). Se evalúa en el servidor: la portada se regenera cada
 * 10 minutos, así el diseño navideño entra y sale solo, sin tocar código.
 */
const OFFSET_BOLIVIA_MS = -4 * 60 * 60 * 1000;

export function esTemporadaNavidad(ahora: Date = new Date()): boolean {
  const local = new Date(ahora.getTime() + OFFSET_BOLIVIA_MS);
  const mes = local.getUTCMonth(); // 0 = enero, 11 = diciembre
  const dia = local.getUTCDate();
  return mes === 11 || (mes === 0 && dia <= 6);
}
