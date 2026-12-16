import type { ManualPaymentMethod, PaymentMethod } from "@/lib/types";
import type { CuotasModo } from "@/lib/api/payments";
import { EUROPE_COUNTRIES } from "./shippingCountries";

/**
 * Métodos de pago habilitados. Los que no estén acá se muestran en gris
 * ("Próximamente") y el checkout ofrece coordinar el pago por WhatsApp.
 *
 * Vive en un módulo aparte porque lo consumen el checkout y la venta cruzada
 * post-compra: duplicar la lista haría que deshabilitar una pasarela en un lado la
 * dejara activa en el otro.
 */
// PayPal oculto (24-nov-2026): la cuenta conectada es boliviana y PayPal rechaza todos los
// cobros con PAYEE_ACCOUNT_RESTRICTED. Volver a agregar "paypal" cuando estén cargadas las
// credenciales de la PayPal de FATHERSON IMP LLC.
// Billeteras (Apple Pay, Google Pay, Amazon Pay) y tarjeta van en recuadros separados,
// las dos por Stripe.
export const ENABLED_PAYMENT_METHODS: readonly PaymentMethod[] = ["stripe_wallet", "stripe"];

/**
 * Afterpay (paga en 4 cuotas sin intereses, por Stripe): solo envíos a EE. UU. y totales
 * dentro de sus límites. La API aplica la misma regla (StripeService::afterpayDisponible).
 */
export const AFTERPAY_MIN_USD = 1;
export const AFTERPAY_MAX_USD = 4000;

export function isAfterpayAvailable(country: string | null | undefined, totalUsd: number): boolean {
  return isCuotasAvailable("afterpay", country, totalUsd);
}

/**
 * Pagos en cuotas por financieras aliadas de Stripe (la financiera aprueba al cliente, le
 * da el crédito y cobra las cuotas; la tienda recibe el total). Una cuenta de Stripe de
 * EE. UU. solo puede ofrecerlas a estos países. Montos en USD; Scalapay cobra en EUR
 * (5–4.999,99 EUR) y acá se usa un margen en USD: el servidor valida el monto exacto.
 * Misma regla en la API: StripeService::CUOTAS.
 */
export const CUOTAS: Record<CuotasModo, { paises: readonly string[]; minUsd: number; maxUsd: number }> = {
  afterpay: { paises: ["US"], minUsd: AFTERPAY_MIN_USD, maxUsd: AFTERPAY_MAX_USD },
  affirm: { paises: ["US"], minUsd: 50, maxUsd: 30000 },
  klarna: { paises: ["US"], minUsd: 1, maxUsd: 10000 },
  scalapay: { paises: ["ES", "FR", "IT", "NL", "PT"], minUsd: 6, maxUsd: 5000 },
  // Klarna en Europa (se cobra en euros).
  klarna_eu: { paises: ["AT", "BE", "DE", "ES", "FI", "FR", "IE", "IT", "NL", "PT"], minUsd: 2, maxUsd: 10000 },
  // OXXO Pay (México): voucher en efectivo, hasta 10.000 MXN; margen en USD, la API valida el monto exacto.
  oxxo: { paises: ["MX"], minUsd: 1, maxUsd: 500 },
  // Bizum (España) y cripto: solo si la API los habilita (aprobación de Stripe).
  bizum: { paises: ["ES"], minUsd: 2, maxUsd: 1100 },
  crypto: { paises: [], minUsd: 1, maxUsd: 20000 },
};

/** Métodos locales por país (no son cuotas): van en su propio apartado del checkout. */
export const LOCALES_MODOS: readonly CuotasModo[] = ["oxxo", "bizum", "crypto"];

/** Los que Stripe debe aprobar antes: solo se ofrecen si la API los lista como habilitados. */
export const MODOS_CON_APROBACION: readonly CuotasModo[] = ["bizum", "crypto", "klarna_eu"];

export const CUOTAS_MODOS = Object.keys(CUOTAS) as CuotasModo[];

export function isCuotasAvailable(modo: CuotasModo, country: string | null | undefined, totalUsd: number): boolean {
  const plan = CUOTAS[modo];
  // Sin lista de países (cripto) sirve en todos, pero hace falta saber el país de envío.
  const paisOk = !!country && (plan.paises.length === 0 || plan.paises.includes(country.toUpperCase()));
  return paisOk && totalUsd >= plan.minUsd && totalUsd <= plan.maxUsd;
}

/** Método de pago del checkout para cada plan de cuotas. */
export const METODO_DE_CUOTAS: Record<CuotasModo, PaymentMethod> = {
  afterpay: "stripe_afterpay",
  affirm: "stripe_affirm",
  klarna: "stripe_klarna",
  scalapay: "stripe_scalapay",
  klarna_eu: "stripe_klarna_eu",
  oxxo: "stripe_oxxo",
  bizum: "stripe_bizum",
  crypto: "stripe_crypto",
};

export function cuotasDeMetodo(method: string): CuotasModo | null {
  return CUOTAS_MODOS.find((m) => METODO_DE_CUOTAS[m] === method) ?? null;
}

/**
 * Transferencia SEPA, transferencia en EE.UU. (ACH / wire, cuenta Mercury) y cripto. Se ofrecen solo si el panel tiene sus datos completos
 * (StoreSettings.manualPaymentMethods); el pago lo confirma una persona.
 */
// SEPA (transferencia con IBAN): activa de nuevo (6-dic-2026), solo para envíos a países de Europa.
export const MANUAL_PAYMENT_METHODS: readonly ManualPaymentMethod[] = ["sepa", "paypal_manual", "mercadopago_mx", "us_bank", "binance_pay", "usdt_trc20", "usdt_bep20", "btc", "btc_bep20"];

/**
 * Métodos manuales retirados del checkout aunque la API todavía los liste (los pedidos que ya
 * los usaban se siguen mostrando con sus instrucciones). Mercado Pago México (15-dic-2026):
 * el link cobraba a nombre de un intermediario, con recargo y monto escrito a mano, y parecía
 * estafa. México paga con tarjeta en pesos u OXXO por Stripe. Misma regla en la API
 * (ManualPaymentService::retirado).
 */
export const RETIRED_MANUAL_METHODS: readonly ManualPaymentMethod[] = ["mercadopago_mx"];

export const CRYPTO_PAYMENT_METHODS: readonly ManualPaymentMethod[] = ["binance_pay", "usdt_trc20", "usdt_bep20", "btc", "btc_bep20"];

/**
 * Países donde sirve cada método manual (código ISO del país de envío). Los que no estén
 * acá sirven en todos los países (PayPal manual, cripto). Tarjeta y billeteras van por
 * Stripe y sirven en todos. La API aplica la misma regla
 * (ManualPaymentService::PAISES): mantener las dos listas iguales.
 */
export const PAYMENT_METHOD_COUNTRIES: Partial<Record<ManualPaymentMethod, readonly string[]>> = {
  // Link de Mercado Pago México: cobra en MXN, solo le sirve a quien tiene cuenta o tarjeta en México.
  mercadopago_mx: ["MX"],
  // Transferencia ACH / wire a la cuenta Mercury: solo desde un banco de EE. UU.
  us_bank: ["US"],
  // Transferencia SEPA en euros: los 20 países de Europa a los que enviamos (todos en SEPA).
  sepa: EUROPE_COUNTRIES.map((c) => c.code),
};

/** ¿Este método manual sirve para un comprador que envía a este país? */
export function isManualMethodAvailableIn(method: ManualPaymentMethod, country: string | null | undefined): boolean {
  const paises = PAYMENT_METHOD_COUNTRIES[method];
  if (!paises) return true;
  return !!country && paises.includes(country.toUpperCase());
}

/** Métodos manuales configurados que sirven en el país de envío elegido. */
export function manualMethodsForCountry(
  manual: readonly ManualPaymentMethod[],
  country: string | null | undefined
): ManualPaymentMethod[] {
  return manual.filter((m) => isManualMethodAvailableIn(m, country));
}

export function isManualPaymentMethod(method: string | null | undefined): method is ManualPaymentMethod {
  return MANUAL_PAYMENT_METHODS.includes(method as ManualPaymentMethod);
}

/**
 * ¿Se puede anunciar esta pasarela en la portada y el footer? Solo si el checkout la
 * ofrece de verdad: así, al apagar PayPal o MercadoPago, desaparecen también de la vitrina
 * (antes la portada seguía mostrando PayPal y el cliente lo buscaba en vano en el pago).
 */
export function isGatewayAdvertised(method: "paypal" | "mercadopago"): boolean {
  return ENABLED_PAYMENT_METHODS.includes(method);
}
