/**
 * Cola de eventos para los píxeles (Meta, TikTok).
 *
 * Las fichas y el checkout mandan su evento al montarse, pero los píxeles cargan después
 * (`afterInteractive`) y solo si hay consentimiento. Antes, si `window.fbq`/`window.ttq` aún no
 * existía, el evento se perdía en silencio (ViewContent e InitiateCheckout casi nunca llegaban).
 *
 * Ahora el evento espera hasta que el píxel esté listo, como mucho `ESPERA_MAX_MS`. Si en ese
 * tiempo no aparece (el visitante no aceptó cookies o tiene un bloqueador), se descarta: nunca
 * se manda nada sin que el código base del píxel se haya cargado con consentimiento.
 */

const ESPERA_MAX_MS = 20_000;
const INTERVALO_MS = 250;

interface Pendiente {
  listo: () => boolean;
  enviar: () => void;
  hasta: number;
}

let pendientes: Pendiente[] = [];
let temporizador: ReturnType<typeof setInterval> | null = null;

function revisar(): void {
  const ahora = Date.now();
  const quedan: Pendiente[] = [];
  for (const p of pendientes) {
    let listo = false;
    try {
      listo = p.listo();
    } catch {
      listo = false;
    }
    if (listo) {
      try {
        p.enviar();
      } catch {
        // Nunca romper la página por la analítica.
      }
    } else if (ahora < p.hasta) {
      quedan.push(p);
    }
  }
  pendientes = quedan;
  if (pendientes.length === 0 && temporizador) {
    clearInterval(temporizador);
    temporizador = null;
  }
}

/** Ejecuta `enviar` ahora si el píxel está listo; si no, cuando lo esté (o nunca, tras 20 s). */
export function cuandoEsteListo(listo: () => boolean, enviar: () => void): void {
  if (typeof window === "undefined") return;
  let yaListo = false;
  try {
    yaListo = listo();
  } catch {
    yaListo = false;
  }
  if (yaListo) {
    try {
      enviar();
    } catch {
      // Ignorar.
    }
    return;
  }
  pendientes.push({ listo, enviar, hasta: Date.now() + ESPERA_MAX_MS });
  if (!temporizador) temporizador = setInterval(revisar, INTERVALO_MS);
}
