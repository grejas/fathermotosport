"use client";

import { useEffect, useRef, useState } from "react";
import { loadStripe, type Appearance, type CssFontSource, type Stripe } from "@stripe/stripe-js";
import {
  Elements,
  ExpressCheckoutElement,
  PaymentElement,
  useElements,
  useStripe,
} from "@stripe/react-stripe-js";
import type { StripeExpressCheckoutElementReadyEvent } from "@stripe/stripe-js";
import { useTranslations } from "next-intl";
import { ShieldCheck } from "lucide-react";
import { Modal } from "@/components/ui/Modal";
import { Button } from "@/components/ui";
import { LOCALES_MODOS } from "@/lib/data/paymentMethods";
import { confirmStripePayment, type CuotasModo, type PaymentStatusResponse, type StripeMode } from "@/lib/api/payments";

/**
 * El SDK se carga una sola vez a nivel de módulo, no en cada render: es lo que
 * recomienda Stripe para no reinyectar el script. Sin la clave publicable queda en
 * null y el modal lo dice en vez de romperse en silencio.
 */
const publishableKey = process.env.NEXT_PUBLIC_STRIPE_KEY;
export const stripePromise: Promise<Stripe | null> | null = publishableKey
  ? loadStripe(publishableKey)
  : null;

/** Colores de la marca, para que el formulario de Stripe no choque con el tema oscuro. */
const appearance: Appearance = {
  theme: "night",
  variables: {
    colorPrimary: "#E8001D",
    colorBackground: "#141414",
    colorText: "#F5F5F5",
    colorTextSecondary: "#888888",
    colorDanger: "#E8001D",
    borderRadius: "12px",
    // El formulario vive en un iframe de Stripe: "inherit" no hereda la fuente de la web y
    // caía en Times (QA 12-dic). Inter, la misma de la web, cargada dentro del iframe.
    fontFamily: 'Inter, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
  },
};

/** Fuentes que Stripe carga dentro de su iframe (el CSS de la web no llega ahí). */
const fonts: CssFontSource[] = [
  { cssSrc: "https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" },
];

interface Props {
  open: boolean;
  /** Lo devuelve /payments/stripe/intent; sin él no se puede montar el formulario. */
  clientSecret: string | null;
  /** Token del pedido: obligatorio para pagar sin cuenta. */
  accessToken?: string;
  /** Respaldo para los métodos que sí exigen salir de la página. */
  returnUrl: string;
  onClose: () => void;
  onPaid: (result: PaymentStatusResponse) => void;
  /** Pago diferido (voucher de OXXO): el pedido queda pendiente hasta que el cliente paga en tienda. */
  onPending?: () => void;
  /**
   * El pago guarda la tarjeta (pedido normal, para la oferta en un toque) y hay que
   * avisarlo. En la venta cruzada no se guarda nada: false.
   */
  guardaTarjeta?: boolean;
  /**
   * "card": solo el formulario de tarjeta (débito o crédito). "wallet": los botones de
   * Apple Pay, Google Pay y Amazon Pay. Separados cargan mucho más rápido que todo junto.
   */
  modo?: StripeMode;
  /**
   * Tarjeta precargada: con el monto (USD) el formulario se arma ANTES de que exista el
   * cobro, así el cliente ya puede escribir la tarjeta mientras se crea el pedido. El
   * client_secret llega después y se usa recién al pagar.
   */
  monto?: number | null;
  /** setup_future_usage del cobro creado, para que el formulario coincida con él. */
  setupFutureUsage?: "on_session" | "off_session" | null;
  /** Configuración "solo tarjeta" de Stripe: sin ella no se precarga. */
  configuracionTarjeta?: string | null;
  /**
   * Datos de facturación ya escritos en el checkout. Con Afterpay se mandan directo a
   * Stripe y el formulario no vuelve a pedirlos: el cliente solo toca el botón.
   */
  facturacion?: Facturacion | null;
  /**
   * Datos del cliente ya escritos en el checkout, para la tarjeta: el formulario sale con
   * su país y código postal en vez de adivinar el país por IP y mostrar "12345".
   */
  prellenado?: Facturacion | null;
  /** Monto y moneda del cobro en cuotas: con Scalapay se avisa el total en euros. */
  cobro?: { amount: number; currency: string } | null;
  /**
   * Otras formas de pago que sirven en el país (ej. OXXO y Mercado Pago en México). Si el
   * banco rechaza la tarjeta, se ofrecen ahí mismo en un toque en vez de perder la venta.
   */
  alternativas?: readonly { id: string; nombre: string }[];
  onAlternativa?: (id: string) => void;
}

export interface Facturacion {
  name: string;
  email: string;
  phone: string;
  address: { line1: string; line2: string; city: string; state: string; postal_code: string; country: string };
}

/** Completa: las financieras de cuotas exigen nombre, email y dirección con código postal. */
function facturacionCompleta(f?: Facturacion | null): f is Facturacion {
  return Boolean(f && f.name && f.email && f.address.line1 && f.address.city && f.address.postal_code && f.address.country);
}

/**
 * Lo que el checkout ya sabe del cliente, como valores iniciales del formulario de tarjeta.
 * Solo se mandan los campos con dato: uno vacío dejaría a Stripe sin su propio respaldo.
 */
function valoresIniciales(f: Facturacion) {
  const limpio = (v?: string | null) => (v && v.trim() ? v.trim() : undefined);
  const pais = limpio(f.address.country)?.toUpperCase();
  return {
    name: limpio(f.name),
    email: limpio(f.email),
    phone: limpio(f.phone),
    address: {
      line1: limpio(f.address.line1),
      line2: limpio(f.address.line2),
      city: limpio(f.address.city),
      state: limpio(f.address.state),
      postal_code: limpio(f.address.postal_code),
      // Stripe espera el código ISO de 2 letras.
      country: pais && /^[A-Z]{2}$/.test(pais) ? pais : undefined,
    },
  };
}

/** Tipo de método de Stripe de cada plan de cuotas (para el Payment Element). */
const TIPO_STRIPE: Record<CuotasModo, string> = {
  afterpay: "afterpay_clearpay",
  affirm: "affirm",
  klarna: "klarna",
  scalapay: "scalapay",
  klarna_eu: "klarna",
  oxxo: "oxxo",
  bizum: "bizum",
  crypto: "crypto",
};

function esCuotas(modo: StripeMode): modo is CuotasModo {
  return modo in TIPO_STRIPE;
}

export function StripePaymentModal({
  open,
  clientSecret,
  accessToken,
  returnUrl,
  onClose,
  onPaid,
  onPending,
  // Sin guardar la tarjeta: el aviso de "cobros futuros" que muestra Stripe al guardarla
  // espantaba a clientes nuevos en el paso de pago (QA 2026-12-02).
  guardaTarjeta = false,
  modo = "card",
  monto = null,
  setupFutureUsage,
  configuracionTarjeta = null,
  facturacion = null,
  prellenado = null,
  cobro = null,
  alternativas = [],
  onAlternativa,
}: Props) {
  const t = useTranslations("checkout");
  const precargado = modo === "card" && monto !== null && monto > 0 && Boolean(configuracionTarjeta);
  // Antes de que llegue el cobro se asume lo que pidió la web; después, lo que dice Stripe.
  const guardar = setupFutureUsage !== undefined ? setupFutureUsage : guardaTarjeta ? "on_session" : null;

  if (precargado && stripePromise) {
    return (
      <Modal open={open} onClose={onClose} title={t("stripe_title")}>
        <Elements
          stripe={stripePromise}
          options={{
            mode: "payment",
            amount: Math.round(monto * 100),
            currency: "usd",
            // La misma configuración "solo tarjeta" con la que el servidor crea el cobro.
            paymentMethodConfiguration: configuracionTarjeta ?? undefined,
            ...(guardar ? { setupFutureUsage: guardar } : {}),
            appearance,
            fonts,
          }}
        >
          <StripeForm
            accessToken={accessToken}
            returnUrl={returnUrl}
            onPaid={onPaid}
            guardaTarjeta={guardaTarjeta}
            clientSecret={clientSecret}
            prellenado={prellenado}
          />
        </Elements>
      </Modal>
    );
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title={
        modo === "wallet"
          ? t("wallet_title")
          : modo === "afterpay"
            ? t("afterpay_title")
            : esCuotas(modo)
              ? t("cuotas_title", { name: t(`cuotas_${modo}_name`) })
              : t("stripe_title")
      }
    >
      {!stripePromise ? (
        <p className="text-sm text-brand-muted">{t("stripe_unavailable")}</p>
      ) : !clientSecret ? (
        <p className="text-sm text-brand-muted">{t("stripe_preparing")}</p>
      ) : (
        <Elements stripe={stripePromise} options={{ clientSecret, appearance, fonts }}>
          {/* Tarjeta o billetera con envío a México: se cobra en pesos al tipo de cambio de hoy. */}
          {!esCuotas(modo) && cobro && cobro.currency === "MXN" && (
            <p className="mb-3 rounded-xl border border-brand-gold/30 bg-brand-gold/5 p-3 text-xs leading-snug text-brand-white">
              {t("pesos_note", {
                amount: `${new Intl.NumberFormat("es-MX", { style: "currency", currency: "MXN", currencyDisplay: "narrowSymbol" }).format(cobro.amount)} MXN`,
              })}
            </p>
          )}
          {modo === "wallet" ? (
            <WalletForm accessToken={accessToken} returnUrl={returnUrl} onPaid={onPaid} guardaTarjeta={guardaTarjeta} />
          ) : esCuotas(modo) ? (
            // Cuotas: nunca guarda tarjeta; se aprueba en la página de la financiera y
            // vuelve al return_url.
            <StripeForm
              accessToken={accessToken}
              returnUrl={returnUrl}
              onPaid={onPaid}
              onPending={onPending}
              guardaTarjeta={false}
              cuotas={modo}
              cobro={cobro}
              facturacion={facturacionCompleta(facturacion) ? facturacion : null}
            />
          ) : (
            <StripeForm
              accessToken={accessToken}
              returnUrl={returnUrl}
              onPaid={onPaid}
              guardaTarjeta={guardaTarjeta}
              prellenado={prellenado}
              alternativas={onAlternativa ? alternativas : []}
              onAlternativa={onAlternativa}
            />
          )}
        </Elements>
      )}
    </Modal>
  );
}

/** Va dentro de <Elements> porque los hooks de Stripe necesitan ese contexto. */
function StripeForm({
  accessToken,
  returnUrl,
  onPaid,
  onPending,
  guardaTarjeta,
  clientSecret,
  cuotas = null,
  cobro = null,
  facturacion = null,
  prellenado = null,
  alternativas = [],
  onAlternativa,
}: Pick<Props, "accessToken" | "returnUrl" | "onPaid" | "onPending" | "guardaTarjeta" | "cobro" | "prellenado" | "alternativas" | "onAlternativa"> & {
  /** Facturación completa: el formulario no la pide y va en la confirmación. */
  facturacion?: Facturacion | null;
  /** Solo con el formulario precargado: el cobro, que puede llegar después. */
  clientSecret?: string | null;
  /** Cobro en cuotas (Afterpay, Affirm, Klarna o Scalapay) en vez de tarjeta. */
  cuotas?: CuotasModo | null;
}) {
  const stripe = useStripe();
  const elements = useElements();
  const t = useTranslations("checkout");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  // El banco rechazó la tarjeta (fondos, CVC, bloqueo): se ofrecen las alternativas.
  const [rechazada, setRechazada] = useState(false);
  const precargado = clientSecret !== undefined;

  // Si el cliente toca "Pagar" antes de que el cobro esté creado, se espera a que llegue.
  const secretRef = useRef(clientSecret ?? null);
  const esperando = useRef<((s: string) => void) | null>(null);
  useEffect(() => {
    secretRef.current = clientSecret ?? null;
    if (clientSecret && esperando.current) {
      esperando.current(clientSecret);
      esperando.current = null;
    }
  }, [clientSecret]);
  const secretListo = () =>
    secretRef.current
      ? Promise.resolve(secretRef.current)
      : new Promise<string>((resolve) => (esperando.current = resolve));

  // No depende de ningún evento de submit: se dispara desde el onClick del botón, así el
  // cobro no puede quedar atado a un formulario (ni al que lo envuelva).
  const pagar = async () => {
    if (!stripe || !elements) {
      // Antes esto era un return mudo: el botón no hacía nada y no quedaba rastro.
      console.error("[Stripe] SDK no listo al intentar pagar", {
        stripe: Boolean(stripe),
        elements: Boolean(elements),
      });
      setError(t("stripe_error"));

      return;
    }

    setLoading(true);
    setError(null);

    let secret: string | undefined;
    if (precargado) {
      // Precargado: primero se validan los datos de la tarjeta, después se espera el cobro.
      const { error: datosError } = await elements.submit();
      if (datosError) {
        setError(datosError.message ?? t("stripe_error"));
        setLoading(false);
        return;
      }
      secret = await secretListo();
    }

    // redirect: "if_required" cobra sin salir de la página. El return_url solo se usa
    // si el método elegido exige redirección (algunos wallets), y ahí Stripe se va sola.
    const { error: stripeError, paymentIntent } = await stripe.confirmPayment({
      elements,
      ...(secret ? { clientSecret: secret } : {}),
      confirmParams: {
        return_url: returnUrl,
        ...(facturacion ? { payment_method_data: { billing_details: facturacion } } : {}),
      },
      redirect: "if_required",
    });

    if (stripeError) {
      setError(stripeError.message ?? t("stripe_error"));
      // Cualquier fallo que no sea un dato mal escrito (rechazo, 3D Secure no completado,
      // error del banco) ofrece pagar el mismo pedido con otro método del país, como OXXO.
      setRechazada(!cuotas && stripeError.type !== "validation_error");
      setLoading(false);
      return;
    }

    if (!paymentIntent) {
      setError(t("stripe_error"));
      setLoading(false);
      return;
    }

    // OXXO: Stripe mostró el voucher y el pago llega cuando el cliente paga en tienda (lo
    // confirma el webhook). El pedido queda pendiente: se lo lleva a su página de pedido.
    if (cuotas === "oxxo" && onPending && ["requires_action", "processing"].includes(paymentIntent.status)) {
      setLoading(false);
      onPending();
      return;
    }

    // Lo que diga el navegador no alcanza: el backend relee el intent desde Stripe y es
    // el que marca el pedido como pagado y descuenta el stock.
    try {
      const result = await confirmStripePayment(paymentIntent.id, accessToken);

      if (result.order?.payment_status === "paid") {
        onPaid(result);
        return;
      }

      setError(t("stripe_not_completed", { status: result.status ?? paymentIntent.status }));
    } catch (err: unknown) {
      const message = (err as { response?: { data?: { message?: string } } }).response?.data
        ?.message;
      setError(message ?? t("stripe_error"));
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="space-y-4">
      {/* Billeteras primero: en Safari/iPhone sale Apple Pay, en Chrome Google Pay, y
          Amazon Pay donde aplique. Stripe solo muestra las que el dispositivo admite. */}
      {/* Solo tarjeta: las billeteras tienen su propio recuadro en el checkout. Sin
          ellas el formulario no consulta Apple Pay / Google Pay y aparece al instante. */}
      <PaymentElement
        options={{
          layout: { type: "tabs", defaultCollapsed: false },
          paymentMethodOrder: cuotas ? [TIPO_STRIPE[cuotas]] : ["card"],
          wallets: { applePay: "never", googlePay: "never" },
          // Los datos ya están en el checkout: no se piden dos veces.
          ...(facturacion
            ? { fields: { billingDetails: { name: "never", email: "never", phone: "never", address: "never" } } }
            : {}),
          // Tarjeta: país y código postal ya escritos en el checkout, no los que Stripe adivina.
          ...(!facturacion && prellenado ? { defaultValues: { billingDetails: valoresIniciales(prellenado) } } : {}),
        }}
      />

      {cuotas === "afterpay" && <p className="text-xs leading-snug text-brand-muted">{t("afterpay_note")}</p>}
      {cuotas && cuotas !== "afterpay" && (
        <p className="text-xs leading-snug text-brand-muted">
          {LOCALES_MODOS.includes(cuotas) ? t(`local_${cuotas}_note`) : t("cuotas_note", { name: t(`cuotas_${cuotas}_name`) })}
        </p>
      )}
      {/* Scalapay, Klarna Europa y Bizum cobran en euros; OXXO en pesos: el total exacto, al tipo de cambio de hoy. */}
      {cuotas && cobro && cobro.currency !== "USD" && (
        <p className="rounded-xl border border-brand-gold/30 bg-brand-gold/5 p-3 text-xs leading-snug text-brand-white">
          {t("cuotas_eur_note", {
            name: t(`cuotas_${cuotas}_name`),
            amount: new Intl.NumberFormat(undefined, { style: "currency", currency: cobro.currency }).format(cobro.amount),
          })}
        </p>
      )}

      {error && (
        <p className="rounded-xl border border-brand-red/40 bg-brand-red/10 p-3 text-sm text-brand-white">
          {error}
        </p>
      )}

      {/* Tarjeta rechazada: el mismo pedido se paga con otro método del país, en un toque. */}
      {rechazada && onAlternativa && alternativas.length > 0 && (
        <div className="space-y-2 rounded-xl border border-brand-gold/40 bg-brand-gold/5 p-3">
          <p className="text-sm font-semibold text-brand-white">{t("decline_alt_title")}</p>
          <div className="grid gap-2 sm:grid-cols-2">
            {alternativas.map((a) => (
              <Button key={a.id} type="button" variant="gold" className="w-full" onClick={() => onAlternativa(a.id)}>
                {t("decline_alt_pay_with", { name: a.nombre })}
              </Button>
            ))}
          </div>
          <p className="text-xs leading-snug text-brand-muted">{t("decline_alt_note")}</p>
        </div>
      )}

      <Button type="button" variant="primary" className="w-full" loading={loading} onClick={pagar}>
        {cuotas === "afterpay"
          ? t("afterpay_title")
          : cuotas
            ? t("cuotas_title", { name: t(`cuotas_${cuotas}_name`) })
            : t("stripe_pay")}
      </Button>

      <p className="flex items-center justify-center gap-1.5 text-xs text-brand-muted">
        <ShieldCheck size={14} className="text-cat-boots" /> {t("ssl_secure")}
      </p>

      {/* Aviso obligatorio al guardar la tarjeta: se usa solo para la oferta posterior a
          la compra, con el cliente presente y tocando él el botón. */}
      {guardaTarjeta && (
        <p className="text-center text-[11px] leading-snug text-brand-muted">{t("stripe_save_card")}</p>
      )}
    </div>
  );
}

/**
 * Billeteras: los botones de Apple Pay, Google Pay y Amazon Pay (Express Checkout de
 * Stripe). Un toque y Face ID / huella; el cobro se confirma igual que con tarjeta.
 */
function WalletForm({
  accessToken,
  returnUrl,
  onPaid,
  guardaTarjeta,
}: Pick<Props, "accessToken" | "returnUrl" | "onPaid" | "guardaTarjeta">) {
  const stripe = useStripe();
  const elements = useElements();
  const t = useTranslations("checkout");
  const [estado, setEstado] = useState<"cargando" | "listo" | "sin_billetera">("cargando");
  const [error, setError] = useState<string | null>(null);

  const alEstarListo = (e: StripeExpressCheckoutElementReadyEvent) => {
    // Sin ninguna billetera en este dispositivo/navegador, se dice claro y se sugiere tarjeta.
    setEstado(e.availablePaymentMethods ? "listo" : "sin_billetera");
  };

  const confirmar = async () => {
    if (!stripe || !elements) {
      setError(t("stripe_error"));
      return;
    }
    setError(null);

    const { error: stripeError, paymentIntent } = await stripe.confirmPayment({
      elements,
      confirmParams: { return_url: returnUrl },
      redirect: "if_required",
    });

    if (stripeError || !paymentIntent) {
      setError(stripeError?.message ?? t("stripe_error"));
      return;
    }

    try {
      const result = await confirmStripePayment(paymentIntent.id, accessToken);
      if (result.order?.payment_status === "paid") {
        onPaid(result);
        return;
      }
      setError(t("stripe_not_completed", { status: result.status ?? paymentIntent.status }));
    } catch (err: unknown) {
      const message = (err as { response?: { data?: { message?: string } } }).response?.data?.message;
      setError(message ?? t("stripe_error"));
    }
  };

  return (
    <div className="space-y-4">
      {estado === "cargando" && <p className="text-sm text-brand-muted">{t("stripe_preparing")}</p>}

      {estado === "sin_billetera" && (
        <p className="rounded-xl border border-white/10 bg-white/5 p-3 text-sm text-brand-white">
          {t("wallet_unavailable")}
        </p>
      )}

      <ExpressCheckoutElement
        onReady={alEstarListo}
        onConfirm={() => void confirmar()}
        options={{
          paymentMethodOrder: ["apple_pay", "google_pay", "amazon_pay"],
          // Solo billeteras: PayPal y Link no van en este recuadro.
          paymentMethods: { applePay: "always", googlePay: "always", amazonPay: "auto", link: "never", paypal: "never" },
          buttonHeight: 48,
          buttonType: { applePay: "buy", googlePay: "buy" },
        }}
      />

      {error && (
        <p className="rounded-xl border border-brand-red/40 bg-brand-red/10 p-3 text-sm text-brand-white">{error}</p>
      )}

      <p className="flex items-center justify-center gap-1.5 text-xs text-brand-muted">
        <ShieldCheck size={14} className="text-cat-boots" /> {t("ssl_secure")}
      </p>

      {guardaTarjeta && (
        <p className="text-center text-[11px] leading-snug text-brand-muted">{t("stripe_save_card")}</p>
      )}
    </div>
  );
}
