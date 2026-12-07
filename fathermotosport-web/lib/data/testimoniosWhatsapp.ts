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
  /** Ciudad y país; se omite si no la conocemos. */
  ciudad?: string;
  /** Fecha del mensaje del cliente (AAAA-MM-DD). */
  fecha: string;
  /** Texto literal del cliente. */
  texto: string;
  /** Control interno: cuándo y cómo dio el permiso. */
  permiso: string;
};

const LISTA: TestimonioWhatsapp[] = [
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
  {
    id: "wilver-y-2026-11-30",
    nombre: "Wilver Y.",
    ciudad: "La Paz, Bolivia",
    fecha: "2026-11-30",
    texto: "Ya recogí",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "david-p-2026-11-21",
    nombre: "David P.",
    ciudad: "El Alto, Bolivia",
    fecha: "2026-11-21",
    texto: "Ya me llegó",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "ivan-s-2026-11-16",
    nombre: "Iván S.",
    ciudad: "La Paz, Bolivia",
    fecha: "2026-11-16",
    texto: "Buenas tardes ya lo recoji muchas gracias",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "ricardo-s-2026-11-16",
    nombre: "Ricardo S.",
    ciudad: "Cochabamba, Bolivia",
    fecha: "2026-11-16",
    texto: "Muchas gracias a Ustedes, que tengan un buen dia!",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "gary-b-2026-11-09",
    nombre: "Gary B.",
    ciudad: "Santa Cruz, Bolivia",
    fecha: "2026-11-09",
    texto: "Mi estimado buenas tardes ya lo recogí muchas gracias",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "jonathan-o-2026-11-26",
    nombre: "Jonathan O.",
    ciudad: "Santa Cruz, Bolivia",
    fecha: "2026-11-26",
    texto: "Recibido",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "edw-2026-12-06",
    nombre: "Edw.",
    fecha: "2026-12-06",
    texto: "Llego gracias",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "edwin-m-2026-07-26",
    nombre: "Edwin M.",
    ciudad: "Tupiza, Potosí, Bolivia",
    fecha: "2026-07-26",
    texto: "Muchas gracias por el servicio 👍",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "samuel-o-2026-06-25",
    nombre: "Samuel O.",
    ciudad: "Sucre, Bolivia",
    fecha: "2026-06-25",
    texto: "Ya lo recogí, todo bien, gracias",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "alvaro-c-2026-07-06",
    nombre: "Álvaro C.",
    ciudad: "El Alto, Bolivia",
    fecha: "2026-07-06",
    texto: "Ya lo recogí gracias me gusto los guantes",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
  {
    id: "elson-m-2025-10-20",
    nombre: "Elson M.",
    ciudad: "El Alto, Bolivia",
    fecha: "2025-10-20",
    texto: "Ya lo recogí",
    permiso: "2026-12-07, autorización confirmada por Gerson",
  },
];

/** Más recientes primero. */
export const TESTIMONIOS_WHATSAPP: TestimonioWhatsapp[] = [...LISTA].sort((a, b) => b.fecha.localeCompare(a.fecha));
