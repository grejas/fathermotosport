// ───────────────────────── Entidades de dominio ─────────────────────────

export interface Role {
  id: number;
  name: string;
  slug: string;
}

export interface User {
  id: string;
  first_name: string | null;
  last_name: string | null;
  full_name: string;
  email: string;
  phone: string | null;
  country?: string | null;
  birth_date?: string | null;
  avatar: string | null;
  status: "active" | "inactive" | "banned";
  loyalty_discount_used: boolean;
  email_verified_at: string | null;
  last_password_change?: string | null;
  security_reminder_dismissed_at?: string | null;
  needs_security_reminder?: boolean;
  /** Idioma en que se le escribe (es, pt, en). */
  locale?: string | null;
  /** birth_date = lo prueba la fecha; declared = marcó "Tengo 18 años o más". */
  adult_confirmation?: "birth_date" | "declared" | null;
  promo_unsubscribed?: boolean;
  /** Le faltan teléfono o país. */
  profile_incomplete?: boolean;
  /** Mostrar una vez la ventana "Completa tus datos". */
  profile_prompt_due?: boolean;
  role?: Role;
  created_at?: string;
}

export interface Brand {
  id: number;
  name: string;
  slug: string;
  logo_url: string | null;
  country?: string | null;
  description?: string | null;
  is_active?: boolean;
  products_count?: number;
}

export interface Category {
  id: number;
  parent_id: number | null;
  name: string;
  slug: string;
  icon: string | null;
  image_url: string | null;
  description: string | null;
  is_active: boolean;
  sort_order: number;
  children?: Category[];
  products_count?: number;
}

/** Un elemento de la galería del producto, en el orden que se arrastra en el panel. */
export interface ProductImage {
  id: string;
  url: string;
  /** Sin el campo (API anterior) es una imagen. */
  type?: "image" | "gif" | "video";
  /** En un GIF, su primer fotograma estático (para la miniatura). */
  thumbnail_url: string | null;
  /** Solo videos; opcional. */
  poster_url?: string | null;
  /** Solo videos: muestra el botón de sonido (arranca siempre en silencio). */
  with_sound?: boolean;
  sort_order: number;
  /** La imagen de tarjetas y carrito; ya no cambia el orden de la galería. */
  is_primary: boolean;
}

export interface ProductVariant {
  id: string;
  product_id: string;
  size: string | null;
  finish: string | null;
  sku: string;
  stock: number;
  in_stock: boolean;
  is_active: boolean;
}

export interface Product3DModel {
  id: string;
  file_glb_url: string;
  file_draco_url: string | null;
  preview_url: string | null;
  file_size_kb: number | null;
  version: string;
}

export interface VisorColor {
  id: string;
  name: string;
  hex_color: string;
  image_url: string | null;
  sort_order: number;
  /** Precio propio de este color en el producto (null/ausente: el del producto). */
  price?: string | null;
}

export interface Review {
  id: string;
  rating: number;
  title: string | null;
  comment: string | null;
  is_approved: boolean;
  /** Compra verificada: desde el enlace de un pedido pagado o de una invitación por WhatsApp. */
  verified?: boolean;
  /** Recibió un cupón por opinar: se muestra en la reseña (FTC/DMCC). */
  incentivized?: boolean;
  /** Canal de la compra cuando no fue en la web (p. ej. "tiktok_live"): se muestra en la reseña. */
  source?: string | null;
  user?: { id: string; name: string; avatar: string | null; country?: string | null };
  product?: { id: string; name: string; slug: string };
  /** Solo las fotos aprobadas por el admin (las pendientes no llegan a la API pública). */
  images?: ReviewImage[];
  created_at: string;
  /** Si es true, ReviewCard nunca la pasa por translateText() — se muestra tal cual fue escrita. */
  skip_translation?: boolean;
}

export interface ReviewImage {
  id: string;
  url: string;
  thumb_url: string;
  width: number;
  height: number;
}

export interface ReviewsSummary {
  average: number;
  total: number;
  distribution: { rating: number; count: number; percent: number }[];
}

export interface Product {
  id: string;
  sku: string;
  barcode: string | null;
  name: string;
  /** Un producto = un color (informativo, no seleccionable). */
  color: string | null;
  slug: string;
  short_description: string | null;
  description: string | null;
  price: string;
  sale_price: string | null;
  /** Fin de la oferta de sale_price (ISO). Solo viene mientras la oferta está vigente. */
  sale_ends_at?: string | null;
  cost?: string | null;
  weight: string | null;
  minimum_stock: number;
  is_active: boolean;
  is_featured: boolean;
  is_new: boolean;
  is_popular: boolean;
  specs: Record<string, string> | null;
  certification: string | null;
  spin_url?: string | null;
  /**
   * Lo que paga el cliente: el mejor entre sale_price y el descuento de su categoría,
   * calculado en el servidor. Opcional solo por productos guardados en el navegador
   * antes de que existiera (favoritos); usar finalPrice() de lib/utils.
   */
  final_price?: string;
  /** "-X %" del precio final; el de categoría puede tener decimales (7.5). */
  discount_percent: number;
  /** De dónde sale el descuento del precio final. */
  discount_source?: "product" | "category" | null;
  primary_image: string | null;
  has_3d_model: boolean;
  in_stock: boolean;
  total_stock?: number;
  brand?: Pick<Brand, "id" | "name" | "slug" | "logo_url">;
  category?: Pick<Category, "id" | "name" | "slug" | "icon">;
  category_id?: number | null;
  images?: ProductImage[];
  variants?: ProductVariant[];
  model_3d?: Product3DModel | null;
  visor_colors?: VisorColor[];
  reviews?: Review[];
  reviews_count?: number;
  rating_avg?: number;
  created_at?: string;
}

export interface PostAuthor {
  id: string;
  name: string;
}

export interface Post {
  id: string;
  title: string;
  slug: string;
  excerpt: string | null;
  content: string;
  cover_image: string | null;
  author?: PostAuthor;
  /** true: título, resumen y contenido ya vienen escritos en el idioma pedido (no pasar por Google). */
  translated?: boolean;
  /** Título y descripción para Google en el idioma pedido, escritos a mano (null: usar title/excerpt). */
  seo_title?: string | null;
  seo_description?: string | null;
  published_at: string | null;
  created_at?: string;
}

export interface Address {
  id: string;
  user_id: string | null;
  full_name: string;
  phone: string | null;
  country: string;
  state: string | null;
  city: string | null;
  postal_code: string | null;
  address_line: string;
  reference: string | null;
  is_default: boolean;
}

export interface OrderItem {
  id: string;
  product_variant_id: string;
  quantity: number;
  unit_price: string;
  subtotal: string;
  size: string | null;
  color: string | null;
  /** Color de visor elegido (cascos). */
  visor_color?: string | null;
  variant?: {
    id: string;
    sku: string;
    product?: { id: string; name: string; slug: string; primary_image: string | null };
  };
}

export type OrderStatus = "pending" | "processing" | "shipped" | "delivered" | "cancelled";
export type PaymentStatus = "pending" | "paid" | "failed" | "refunded";
export type ShippingStatus = "pending" | "preparing" | "in_transit" | "delivered";
/**
 * "stripe_wallet" existe solo en el checkout (Apple Pay, Google Pay, Amazon Pay): al
 * crear el pedido se envía como "stripe", que es la pasarela.
 */
export type PaymentMethod =
  | "paypal"
  | "stripe"
  | "stripe_wallet"
  | "stripe_afterpay"
  | "stripe_affirm"
  | "stripe_klarna"
  | "stripe_scalapay"
  | "stripe_klarna_eu"
  | "stripe_oxxo"
  | "stripe_bizum"
  | "stripe_crypto"
  | "mercadopago"
  | ManualPaymentMethod;

/** Cobros que el cliente hace por fuera (banco o billetera) y el equipo confirma a mano. */
export type ManualPaymentMethod = "sepa" | "us_bank" | "usdt_trc20" | "usdt_bep20" | "btc" | "btc_bep20" | "binance_pay" | "mercadopago_mx" | "paypal_manual";

/** Datos para pagar un pedido por transferencia o cripto, con el monto ya cotizado. */
export interface ManualPaymentInstructions {
  method: ManualPaymentMethod;
  currency: "EUR" | "USD" | "USDT" | "BTC" | "MXN";
  /** Monto exacto en la moneda del método (texto, para no perder decimales). */
  amount: string;
  /** USD por 1 unidad de la moneda del método, usado al crear el pedido. */
  rate_usd: string | null;
  /** Número de pedido: concepto de la transferencia. */
  reference: string;
  expires_at: string | null;
  // SEPA
  beneficiary?: string | null;
  iban?: string | null;
  bic?: string | null;
  bank_name?: string | null;
  // Transferencia en EE.UU. (ACH / wire)
  beneficiary_address?: string | null;
  bank_address?: string | null;
  account_number?: string | null;
  routing_number?: string | null;
  account_type?: string | null;
  swift?: string | null;
  // Cripto
  network?: string;
  address?: string | null;
  // Binance Pay
  pay_url?: string | null;
  merchant_name?: string | null;
  accepted_currencies?: string[];
  // Mercado Pago México por link (pay_url / merchant_name de arriba): desglose en MXN.
  /** Pedido en MXN al tipo de cambio del día, sin el FEE. */
  subtotal?: string;
  /** "FEE transacción" en MXN. */
  fee_amount?: string;
  /** PayPal manual: correo de la cuenta que recibe. */
  email?: string | null;
}

export interface Order {
  id: string;
  order_number: string;
  /** Token del pedido: permite al comprador invitado verlo y pagarlo sin cuenta. */
  access_token?: string | null;
  user_id: string | null;
  guest_email: string | null;
  /** Pedido sin cuenta: la pantalla de éxito ofrece crearla. */
  is_guest?: boolean;
  status: OrderStatus;
  subtotal: string;
  discount: string;
  shipping: string;
  tax: string;
  total: string;
  payment_status: PaymentStatus;
  shipping_status: ShippingStatus;
  payment_method: PaymentMethod | null;
  country: string;
  notes: string | null;
  /** Solo en transferencia / cripto. */
  manual_payment?: ManualPaymentInstructions | null;
  items?: OrderItem[];
  address?: Address;
  payment?: { id: string; provider: string; status: string; amount: string } | null;
  shipment?: {
    tracking_number: string | null;
    carrier: string | null;
    status: string;
    shipped_at: string | null;
    delivered_at: string | null;
  } | null;
  created_at?: string;
}

/** Una opción de envío (método) disponible para un país y peso. */
export interface ShippingOption {
  id: number;
  method_name: string;
  price: string;
  currency: string;
  estimated_days_min: number | null;
  estimated_days_max: number | null;
}

/** Respuesta de /shipping/calculate. available=false = sin opciones para ese destino. */
export interface ShippingQuote {
  available: boolean;
  country_code: string;
  country_name: string | null;
  weight_kg: number;
  options: ShippingOption[];
  message?: string;
}

export interface CartItem {
  id: string;
  product_variant_id: string;
  quantity: number;
  price: string;
  subtotal: string;
  variant?: {
    id: string;
    sku: string;
    size: string | null;
    stock: number;
    in_stock: boolean;
    product?: { id: string; name: string; color: string | null; slug: string; primary_image: string | null };
  };
}

export interface Cart {
  id: string;
  user_id: string | null;
  session_id: string;
  expires_at: string | null;
  items: CartItem[];
  items_count: number;
  subtotal: string;
  shipping: string;
  total: string;
}

export interface Coupon {
  code: string;
  type: "percentage" | "fixed";
  value: string;
}

// ───────────────────────── Respuestas de la API ─────────────────────────

export interface ApiResponse<T> {
  data: T;
}

export interface PaginatedResponse<T> {
  data: T[];
  links: { first: string; last: string; prev: string | null; next: string | null };
  meta: {
    current_page: number;
    from: number;
    last_page: number;
    path: string;
    per_page: number;
    to: number;
    total: number;
  };
}

export interface ProductFilters {
  category?: string | number;
  brand?: string | number;
  min_price?: number;
  max_price?: number;
  search?: string;
  sort?: "recommended" | "price_asc" | "price_desc" | "name_asc" | "newest" | "popular";
  is_new?: boolean;
  is_featured?: boolean;
  is_popular?: boolean;
  on_sale?: boolean;
  per_page?: number;
  page?: number;
}

export interface AuthResponse {
  user: User;
  token: string;
  welcome_coupon?: { code: string; value: string };
}
