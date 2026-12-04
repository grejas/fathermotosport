import apiClient from "./client";
import type { Order } from "@/lib/types";

export interface PaypalCreateResponse {
  paypal_order_id: string;
  approval_url: string | null;
}

/**
 * Estado del pago. `order` es un resumen: nunca trae dirección, teléfono ni el
 * access_token del pedido. Lo comparten PayPal y Stripe, porque el backend responde
 * con el mismo helper en los dos casos.
 */
export interface PaymentStatusResponse {
  status: string | null;
  order:
    | (Pick<Order, "id" | "order_number" | "payment_status" | "status" | "total"> & {
        /** true = se pagó sin cuenta, así que se puede ofrecer crearla. */
        is_guest?: boolean;
        customer_name?: string | null;
        customer_email?: string | null;
      })
    | null;
}

/** Cabecera de autorización del pedido para el comprador invitado (sin cuenta). */
const orderAuth = (accessToken?: string) =>
  accessToken ? { headers: { "X-Order-Token": accessToken } } : undefined;

/**
 * Crea la orden en PayPal para un pedido ya creado y devuelve la URL de aprobación.
 * `accessToken` es el del pedido: obligatorio para comprar sin cuenta.
 */
export async function createPaypalOrder(
  orderId: string,
  accessToken?: string
): Promise<PaypalCreateResponse> {
  const { data } = await apiClient.post<PaypalCreateResponse>(
    "/payments/paypal/create",
    { order_id: orderId },
    orderAuth(accessToken)
  );
  return data;
}

/**
 * Captura el pago una vez que el cliente lo aprobó.
 * Recibe el id de la orden de PayPal (el `?token=` de la URL de retorno), no el del pedido.
 */
export async function capturePaypalOrder(
  paypalOrderId: string,
  accessToken?: string
): Promise<PaymentStatusResponse> {
  const { data } = await apiClient.post<PaymentStatusResponse>(
    `/payments/paypal/capture/${paypalOrderId}`,
    {},
    orderAuth(accessToken)
  );
  return data;
}

/**
 * Id de la configuración de Stripe "solo tarjeta" (null si no hay). Con él el formulario
 * de tarjeta se precarga antes de crear el cobro.
 */
export async function getStripeCardConfig(): Promise<string | null> {
  return (await getStripeConfig()).card_configuration;
}

export interface StripeConfig {
  card_configuration: string | null;
  /** Modos que el servidor ofrece ahora: Bizum y cripto aparecen solo con la aprobación de Stripe. */
  modos: CuotasModo[];
}

/** Configuración pública de Stripe: id de "solo tarjeta" y modos habilitados. */
export async function getStripeConfig(): Promise<StripeConfig> {
  const { data } = await apiClient.get<Partial<StripeConfig>>("/payments/stripe/config");
  return { card_configuration: data.card_configuration ?? null, modos: data.modos ?? [] };
}

/** Cómo se cobra con Stripe: formulario de tarjeta o botones de billetera. */
export type StripeMode = "card" | "wallet" | CuotasModo;

/** Cuotas con financieras aliadas de Stripe (Afterpay, Affirm, Klarna, Scalapay) y métodos locales por país (OXXO, Bizum, cripto). */
export type CuotasModo =
  | "afterpay"
  | "affirm"
  | "klarna"
  | "klarna_eu"
  | "scalapay"
  | "oxxo"
  | "bizum"
  | "crypto";

export interface StripeIntentResponse {
  client_secret: string;
  payment_intent_id: string;
  /** Si el cobro guarda la tarjeta: el formulario precargado tiene que coincidir. */
  setup_future_usage?: "on_session" | "off_session" | null;
  /** true = se reutilizó el intent pendiente en vez de crear otro (evita cobro doble). */
  reused?: boolean;
  /** Monto y moneda del cobro (Scalapay cobra en EUR). */
  amount?: number;
  currency?: string;
}

/**
 * Crea (o reutiliza) el PaymentIntent de Stripe para un pedido ya creado y devuelve el
 * client_secret que necesita el Payment Element.
 */
export async function createStripeIntent(
  orderId: string,
  accessToken?: string,
  /** Guardar la tarjeta para la oferta en un toque: solo donde el modal lo avisa. */
  saveCard = false,
  /** "card": solo el formulario de tarjeta. "wallet": Apple Pay, Google Pay, Amazon Pay. */
  mode?: StripeMode
): Promise<StripeIntentResponse> {
  const { data } = await apiClient.post<StripeIntentResponse>(
    "/payments/stripe/intent",
    { order_id: orderId, ...(saveCard ? { save_card: true } : {}), ...(mode ? { mode } : {}) },
    orderAuth(accessToken)
  );
  return data;
}

/**
 * Confirma el pago contra el backend, que relee el estado desde Stripe.
 * El estado que informe el navegador no alcanza: la fuente de verdad es Stripe.
 */
export async function confirmStripePayment(
  paymentIntentId: string,
  accessToken?: string
): Promise<PaymentStatusResponse> {
  const { data } = await apiClient.post<PaymentStatusResponse>(
    "/payments/stripe/confirm",
    { payment_intent_id: paymentIntentId },
    orderAuth(accessToken)
  );
  return data;
}

export interface SavedCardPaymentResponse extends PaymentStatusResponse {
  payment_intent_id: string;
  /** Solo si el banco pide 3-D Secure: con él el navegador completa la verificación. */
  client_secret: string | null;
}

/**
 * Cobra un pedido de venta cruzada con la tarjeta del pedido original, sin volver a
 * pedirla. Un 402/409 con `sin_tarjeta` significa: pagar con otro medio.
 */
export async function payUpsellWithSavedCard(
  orderId: string,
  accessToken?: string
): Promise<SavedCardPaymentResponse> {
  const { data } = await apiClient.post<SavedCardPaymentResponse>(
    "/payments/stripe/saved-card",
    { order_id: orderId },
    orderAuth(accessToken)
  );
  return data;
}

export interface MercadoPagoCreateResponse {
  preference_id: string;
  init_point: string | null;
  /** Total a cobrar en pesos mexicanos, al tipo de cambio del día. */
  amount: string;
  currency: "MXN";
}

/**
 * Crea la preferencia de Mercado Pago México para un pedido ya creado. El servidor fija
 * el total en MXN con el tipo de cambio del día y devuelve la URL del checkout.
 */
export async function createMercadoPagoPreference(
  orderId: string,
  accessToken?: string
): Promise<MercadoPagoCreateResponse> {
  const { data } = await apiClient.post<MercadoPagoCreateResponse>(
    "/payments/mercadopago/create",
    { order_id: orderId },
    orderAuth(accessToken)
  );
  return data;
}
