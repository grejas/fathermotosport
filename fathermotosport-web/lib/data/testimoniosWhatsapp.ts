/**
 * Opiniones que clientes reales nos mandaron por WhatsApp al recibir su pedido.
 *
 * Reglas (no negociables):
 * - El texto va TAL CUAL lo escribió el cliente: sin corregir, completar ni "mejorar".
 * - Solo entra quien dio su permiso para publicarlo (anotar fecha y canal del permiso).
 * - Nombre de pila + inicial del apellido y ciudad; nunca teléfono ni dirección.
 * - Sin estrellas: el cliente no puso una calificación, así que no se inventa.
 */
export type TestimonioWhatsapp = {
  id: string;
  nombre: string;
  ciudad: string;
  /** Fecha del mensaje del cliente (AAAA-MM-DD). */
  fecha: string;
  /** Texto literal del cliente. */
  texto: string;
  /** Control interno: cuándo y cómo dio el permiso. */
  permiso: string;
};

export const TESTIMONIOS_WHATSAPP: TestimonioWhatsapp[] = [
  {
    id: "jaime-z-2026-12-02",
    nombre: "Jaime Z.",
    ciudad: "Tarija, Bolivia",
    fecha: "2026-12-02",
    texto: "Saludos buen día ya recogí mi pedido llegó en buen estado muchas gracias funciona perfectamente",
    permiso: "2026-12-06, por llamada telefónica",
  },
  {
    id: "walter-h-2026-11-28",
    nombre: "Walter H.",
    ciudad: "Bermejo, Tarija, Bolivia",
    fecha: "2026-11-28",
    texto:
      "Cómo está buenas noches hoy día acabo de recoger el pedido y ya lo calzamos y todo y está todo de 10 así que cualquier cosa le aviso",
    permiso: "2026-12-06, por llamada telefónica",
  },
  {
    id: "antonio-a-2026-12-02",
    nombre: "Antonio A.",
    ciudad: "Mallorca, España",
    fecha: "2026-12-02",
    texto:
      "Buenos días...el casco ha llegado pero no es original creo yo..no viene empaquetado como agv... gracias de todas formas",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
];
