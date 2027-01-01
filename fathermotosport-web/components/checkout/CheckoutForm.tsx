"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { useLocale, useTranslations } from "next-intl";
import { Link, useRouter } from "@/lib/i18n/navigation";
import { Mail, ShieldCheck, Tag, Truck, Store } from "lucide-react";
import { Input } from "@/components/ui/Input";
import { Button } from "@/components/ui/Button";
import { PaymentMethods } from "./PaymentMethods";
import { quoteSalesTax } from "@/lib/api/tax";
import { helmetBundleDiscount, helmetsMissing } from "@/lib/promoCascos";
import { AfterpaySpotlight } from "./AfterpaySpotlight";
import { CuotasOpciones } from "./CuotasOpciones";
import { readUtm } from "@/lib/utm";
import { PaypalButton } from "./PaypalButton";
import { StripePaymentModal, type Facturacion } from "./StripePaymentModal";
import { OrderSummary } from "./OrderSummary";
import { useCartStore, cartWeightKg } from "@/store/cartStore";
import { useAuthStore } from "@/store/authStore";
import { createOrder, createExpressOrder } from "@/lib/api/orders";
import { createMercadoPagoPreference, createPaypalOrder, createStripeIntent, getStripeConfig, type CuotasModo } from "@/lib/api/payments";
import { validateCoupon } from "@/lib/api/coupons";
import { useCartPricesOnShow, useSyncCartPrices } from "@/lib/hooks/useCartPrices";
import { calculateShipping } from "@/lib/api/shipping";
import {
  SHIPPING_COUNTRIES,
  WEB_EXCLUDED_COUNTRIES,
  countryFlag,
  shippingCountryName,
} from "@/lib/data/shippingCountries";
import {
  CUOTAS_MODOS,
  LOCALES_MODOS,
  MODOS_CON_APROBACION,
  ENABLED_PAYMENT_METHODS,
  METODO_DE_CUOTAS,
  cuotasDeMetodo,
  isCuotasAvailable,
  isManualPaymentMethod,
  manualMethodsForCountry,
} from "@/lib/data/paymentMethods";
import { whatsappUrl } from "@/lib/api/storeSettings";
import { useStoreSettings } from "@/components/layout/StoreSettingsProvider";
import { validateCheckout, hasErrors, isEmail, codigoPostalObligatorio, type FieldErrors } from "@/lib/validators";
import { phoneWithCountryPrefix } from "@/lib/personalData";
import { cn, formatPrice } from "@/lib/utils";
import { christmasDeadline, deliveryRange, formatDeliveryDate } from "@/lib/utils/deliveryDates";
import { getPreferredShipCountry, setPreferredShipCountry } from "@/lib/utils/shipCountry";
import { CheckoutTrust } from "@/components/checkout/CheckoutTrust";
import { GiftVisorPicker } from "@/components/checkout/GiftVisorPicker";
import type { Order, PaymentMethod, ShippingQuote } from "@/lib/types";
import toast from "react-hot-toast";

/** Fecha de la versión vigente de Términos y Privacidad (se guarda con cada aceptación). */
const TERMS_VERSION = "2026-11-27";

/** Destinos que no se venden por la web (ver WEB_EXCLUDED_COUNTRIES). */
const PAISES_FUERA_DE_LA_WEB = WEB_EXCLUDED_COUNTRIES;

/** Nombre del método de envío en el idioma del cliente (en la base está en español). */
const METODOS_TRADUCIBLES: Record<string, string> = { "Estándar": "method_standard" };
import {
  identifyCustomer,
  trackAddPaymentInfo,
  trackInitiateCheckout,
  trackWhatsappClick,
} from "@/lib/analytics/events";

/** Lo único que el checkout necesita de un pedido recién creado. */
type PedidoCreado = Pick<Order, "id" | "order_number" | "access_token">;

export function CheckoutForm() {
  const t = useTranslations("checkout");
  const storeSettings = useStoreSettings();
  const whatsappHref = whatsappUrl(storeSettings.whatsappDigits);
  // Transferencia / cripto / PayPal manual: solo los que el panel tiene configurados
  // (y, más abajo, solo los que sirven en el país de envío elegido).
  const manualConfigurados = storeSettings.manualPaymentMethods;
  // Mercado Pago aparece aparte, para todos los países, solo si la API tiene sus credenciales.
  const pasarelas = useMemo<readonly PaymentMethod[]>(
    () => (storeSettings.mercadopago ? [...ENABLED_PAYMENT_METHODS, "mercadopago"] : ENABLED_PAYMENT_METHODS),
    [storeSettings.mercadopago]
  );
  const tAuth = useTranslations("auth");
  const tCart = useTranslations("cart");
  const tCountries = useTranslations("countries");
  const locale = useLocale();
  const router = useRouter();
  const items = useCartStore((s) => s.items);
  const clearCart = useCartStore((s) => s.clearCart);
  // Visera extra de regalo (3.er correo de recuperación): solo con un casco en el carrito.
  const giftVisor = useCartStore((s) => s.giftVisor);
  const setGiftVisor = useCartStore((s) => s.setGiftVisor);
  const [giftColor, setGiftColor] = useState<string | null>(null);
  const [giftError, setGiftError] = useState(false);
  const cascoDelCarrito = items.find(
    (i) => !!i.visorColorId || (i.categoryId != null && Number(i.categoryId) === (storeSettings.helmetBundle?.categoryId ?? 1))
  );
  const conCasco = !!cascoDelCarrito;
  const regaloActivo = !!giftVisor && conCasco;
  const pendingCoupon = useCartStore((s) => s.pendingCoupon);
  const setPendingCoupon = useCartStore((s) => s.setPendingCoupon);
  const user = useAuthStore((s) => s.user);
  const isAuth = useAuthStore((s) => s.isAuth);
  const sincronizarPrecios = useSyncCartPrices();
  // Precios de hoy al abrir el checkout (el carrito guarda los de cuando se agregó).
  useCartPricesOnShow();

  // Inicio de checkout: una sola vez por visita a la página, con el carrito que trae.
  const checkoutRegistrado = useRef(false);
  useEffect(() => {
    if (checkoutRegistrado.current || !items.length) return;
    checkoutRegistrado.current = true;
    trackInitiateCheckout(items);
  }, [items]);

  const [form, setForm] = useState({
    first_name: "",
    last_name: "",
    email: "",
    phone: "",
    // Código ISO, igual que el selector de países del registro.
    country: "US" as string,
    state: "",
    city: "",
    address_line: "",
    reference: "",
    postal_code: "",
  });
  // Arranca en tarjeta; en un iPhone/Mac con Apple Pay listo, en la billetera (ver abajo).
  const [method, setMethod] = useState<PaymentMethod>(
    ENABLED_PAYMENT_METHODS.includes("stripe") ? "stripe" : ENABLED_PAYMENT_METHODS[0] ?? "paypal"
  );
  useEffect(() => {
    try {
      const applePay = (window as unknown as { ApplePaySession?: { canMakePayments?: () => boolean } }).ApplePaySession;
      if (ENABLED_PAYMENT_METHODS.includes("stripe_wallet") && applePay?.canMakePayments?.()) {
        setMethod((actual) => (actual === "stripe" ? "stripe_wallet" : actual));
      }
    } catch {
      // Sin Apple Pay: queda tarjeta.
    }
  }, []);
  const [coupon, setCoupon] = useState("");
  const [couponDiscount, setDiscount] = useState(0);
  // Promo "2 o más cascos" (panel): no se suma al cupón, gana el descuento mayor (igual que la API).
  const promoCascos = helmetBundleDiscount(items, storeSettings.helmetBundle);
  const discount = Math.max(couponDiscount, promoCascos);
  const descuentoEsPromo = promoCascos > 0 && promoCascos >= couponDiscount;
  const faltanCascos = helmetsMissing(items, storeSettings.helmetBundle);
  const [errors, setErrors] = useState<FieldErrors>({});
  const [loading, setLoading] = useState(false);
  const [shipping, setShipping] = useState<ShippingQuote | null>(null);
  // Aceptación de Términos y Privacidad (obligatoria, nunca premarcada).
  const [shippingLoading, setShippingLoading] = useState(false);
  const [optionId, setOptionId] = useState<number | null>(null);
  // Pedido creado y todavía sin pagar (solo tarjeta). Sobrevive al cierre del modal para
  // que reintentar no cree un segundo pedido por la misma compra.
  const [pedidoEnCurso, setPedidoEnCurso] = useState<PedidoCreado | null>(null);
  // Se decide al tocar "Confirmar" y no cambia con el modal abierto (cambiarlo reiniciaría
  // el formulario mientras el cliente escribe la tarjeta).
  const [precargarTarjeta, setPrecargarTarjeta] = useState(true);
  // Mientras haya client_secret el modal está abierto. El carrito NO se vacía hasta que
  // el pago esté confirmado: cerrar el modal no debe obligar a rearmar la compra.
  const [stripeSecret, setStripeSecret] = useState<string | null>(null);
  const [stripeAbierto, setStripeAbierto] = useState(false);
  // Monto con el que se precarga el formulario de tarjeta; al crearse el pedido, el real.
  const [montoCobro, setMontoCobro] = useState<number | null>(null);
  const [setupCobro, setSetupCobro] = useState<"on_session" | "off_session" | null | undefined>(undefined);
  // Monto y moneda del cobro en cuotas (Scalapay cobra en euros: se le muestra al cliente).
  const [cobroCuotas, setCobroCuotas] = useState<{ amount: number; currency: string } | null>(null);
  // Configuración "solo tarjeta": se pide al entrar al checkout para precargar el formulario.
  const [configTarjeta, setConfigTarjeta] = useState<string | null>(null);
  useEffect(() => {
    if (!ENABLED_PAYMENT_METHODS.includes("stripe")) return;
    getStripeConfig().then((c) => setConfigTarjeta(c.card_configuration)).catch(() => setConfigTarjeta(null));
  }, []);

  // Lista fija de 40 destinos (América y Europa), con el nombre en el idioma activo
  // y ordenada según ese idioma. El registro sigue usando la lista completa del mundo.
  const countries = useMemo(
    () =>
      SHIPPING_COUNTRIES.filter((c) => !PAISES_FUERA_DE_LA_WEB.includes(c.code))
        .map((c) => ({ code: c.code, label: tCountries(c.code) }))
        .sort((a, b) =>
        a.label.localeCompare(b.label, locale)
      ),
    [tCountries, locale]
  );
  // Nombre traducido para lo que ve el cliente.
  const countryLabel = useMemo(
    () => countries.find((c) => c.code === form.country)?.label ?? form.country,
    [countries, form.country]
  );
  // Nombre canónico en español: es lo que se guarda en la dirección del pedido,
  // para que el panel no reciba el país en tres idiomas distintos.
  const countryName = shippingCountryName(form.country) ?? form.country;

  const nombreMetodo = (nombre: string) =>
    METODOS_TRADUCIBLES[nombre] ? t(METODOS_TRADUCIBLES[nombre]) : nombre;

  // Cada comprador ve solo los pagos que le sirven en su país (ej. Mercado Pago MXN solo
  // en México, transferencia de EE. UU. solo en EE. UU.). La API valida lo mismo.
  const manualDisponibles = useMemo(
    () => manualMethodsForCountry(manualConfigurados, form.country),
    [manualConfigurados, form.country]
  );
  // Si cambia de país y el método elegido ya no sirve ahí, vuelve a tarjeta.
  useEffect(() => {
    if (isManualPaymentMethod(method) && !manualDisponibles.includes(method)) {
      setMethod(ENABLED_PAYMENT_METHODS.includes("stripe") ? "stripe" : ENABLED_PAYMENT_METHODS[0] ?? "paypal");
    }
  }, [method, manualDisponibles]);

  // Afterpay (4 cuotas): solo envíos a EE. UU. y dentro de su límite de monto.
  const subtotalCarrito = useCartStore((s) => s.subtotal());
  const envioAfterpay = parseFloat(shipping?.options?.find((o) => o.id === optionId)?.price ?? "0") || 0;

  // Sales tax de EE. UU. (Stripe Tax): solo hay en los estados donde la tienda está
  // registrada. Se consulta con el código postal y se muestra en el resumen.
  const [salesTax, setSalesTax] = useState(0);
  useEffect(() => {
    const zip = form.postal_code.trim();
    if (form.country !== "US" || zip.length < 5) {
      setSalesTax(0);
      return;
    }
    let vigente = true;
    const id = setTimeout(() => {
      quoteSalesTax({
        amount: Math.max(0, subtotalCarrito - discount),
        shipping: envioAfterpay,
        country: "US",
        state: form.state.trim(),
        city: form.city.trim(),
        postalCode: zip,
      })
        .then((v) => vigente && setSalesTax(v))
        .catch(() => vigente && setSalesTax(0));
    }, 600);
    return () => {
      vigente = false;
      clearTimeout(id);
    };
  }, [form.country, form.postal_code, form.state, form.city, subtotalCarrito, discount, envioAfterpay]);

  const totalAfterpay = Math.max(0, subtotalCarrito - discount) + envioAfterpay + salesTax;
  // Cuotas con financieras aliadas de Stripe que sirven para este país y este total.
  const [modosStripe, setModosStripe] = useState<readonly CuotasModo[]>([]);
  useEffect(() => {
    getStripeConfig().then((c) => setModosStripe(c.modos)).catch(() => setModosStripe([]));
  }, []);
  const modosDisponibles = useMemo(
    () =>
      CUOTAS_MODOS.filter(
        (m) =>
          isCuotasAvailable(m, form.country, totalAfterpay) &&
          (!MODOS_CON_APROBACION.includes(m) || modosStripe.includes(m))
      ),
    [form.country, totalAfterpay, modosStripe]
  );
  // Financieras en cuotas, y aparte los métodos locales (OXXO, Bizum, cripto).
  const cuotasDisponibles = useMemo(() => modosDisponibles.filter((m) => !LOCALES_MODOS.includes(m)), [modosDisponibles]);
  const localesDisponibles = useMemo(() => modosDisponibles.filter((m) => LOCALES_MODOS.includes(m)), [modosDisponibles]);
  const afterpayOk = cuotasDisponibles.includes("afterpay");
  const hayCuotas = cuotasDisponibles.length > 0;
  const pasarelasPais = useMemo<readonly PaymentMethod[]>(
    () => [...pasarelas, ...modosDisponibles.map((m) => METODO_DE_CUOTAS[m])],
    [modosDisponibles, pasarelas]
  );
  const cuotasElegidas = cuotasDeMetodo(method);
  useEffect(() => {
    if (cuotasElegidas && !modosDisponibles.includes(cuotasElegidas)) setMethod("stripe");
  }, [cuotasElegidas, modosDisponibles]);

  const isManual = isManualPaymentMethod(method);
  const methodEnabled = pasarelasPais.includes(method) || (isManual && manualDisponibles.includes(method));
  const isMercadoPago = method === "mercadopago";

  // Si el banco rechaza la tarjeta, el modal ofrece los otros métodos del país (en México:
  // OXXO en efectivo y Mercado Pago). Al elegir uno se cambia el método y se confirma solo.
  const alternativasTarjeta = useMemo(() => {
    const lista: { id: PaymentMethod; nombre: string }[] = [];
    if (pasarelasPais.includes("stripe_oxxo" as PaymentMethod)) lista.push({ id: "stripe_oxxo" as PaymentMethod, nombre: t("decline_alt_oxxo") });
    if (pasarelasPais.includes("mercadopago")) lista.push({ id: "mercadopago", nombre: "Mercado Pago" });
    else if (manualDisponibles.includes("mercadopago_mx")) lista.push({ id: "mercadopago_mx" as PaymentMethod, nombre: "Mercado Pago" });
    return lista;
  }, [pasarelasPais, manualDisponibles, t]);
  const formRef = useRef<HTMLFormElement>(null);
  // Botón fijo de pago en celular: se esconde cuando el botón real del resumen está a la vista.
  const botonPagoRef = useRef<HTMLDivElement>(null);
  const [botonPagoVisible, setBotonPagoVisible] = useState(false);
  useEffect(() => {
    const el = botonPagoRef.current;
    if (!el || typeof IntersectionObserver === "undefined") return;
    const obs = new IntersectionObserver(([e]) => setBotonPagoVisible(e.isIntersecting), { threshold: 0.1 });
    obs.observe(el);
    return () => obs.disconnect();
  });
  const [reintentarCon, setReintentarCon] = useState<PaymentMethod | null>(null);
  useEffect(() => {
    if (!reintentarCon || method !== reintentarCon || stripeAbierto) return;
    setReintentarCon(null);
    formRef.current?.requestSubmit();
  }, [reintentarCon, method, stripeAbierto]);
  // PayPal no usa el formulario de datos: la dirección la elige el cliente en PayPal.
  const isPaypal = method === "paypal";
  // Billetera y tarjeta son las dos Stripe; cambia solo qué se muestra para pagar.
  const isStripe = method === "stripe" || method === "stripe_wallet" || cuotasElegidas !== null;
  const stripeModo = method === "stripe_wallet" ? "wallet" : cuotasElegidas ?? "card";

  /**
   * URL absoluta de respaldo para Stripe, usada solo si el método elegido exige salir de
   * la página. Se deriva de la ruta actual (que es .../checkout) en vez de armarla con el
   * locale, porque el prefijo es "as-needed" y el idioma por defecto no lleva ninguno.
   */
  const returnUrlStripe = useMemo(() => {
    if (typeof window === "undefined") return "";

    const base = window.location.origin + window.location.pathname.replace(/\/checkout\/?$/, "/checkout/success");

    return pedidoEnCurso
      ? `${base}?order=${pedidoEnCurso.id}&number=${pedidoEnCurso.order_number}` +
          (pedidoEnCurso.access_token ? `&t=${pedidoEnCurso.access_token}` : "")
      : base;
  }, [pedidoEnCurso]);
  const weightKg = useMemo(() => cartWeightKg(items), [items]);
  const options = shipping?.options ?? [];
  const selectedOption = options.find((o) => o.id === optionId) ?? null;
  const shippingCost = selectedOption ? parseFloat(selectedOption.price) : null;

  // Recalcula el envío cada vez que cambian el país destino o los items del carrito.
  useEffect(() => {
    if (!form.country || !items.length) {
      setShipping(null);
      return;
    }
    let cancelled = false;
    setShippingLoading(true);
    calculateShipping({
      countryCode: form.country,
      items: items.map((i) => ({ variantId: i.variantId, quantity: i.quantity })),
      weightKg,
    })
      .then((quote) => {
        if (cancelled) return;
        setShipping(quote);
        // Queda elegida la opción más barata; si la anterior sigue disponible, se respeta.
        setOptionId((current) =>
          quote.options.some((o) => o.id === current) ? current : quote.options[0]?.id ?? null
        );
      })
      .catch(() => {
        if (cancelled) return;
        setShipping(null);
        setOptionId(null);
      })
      .finally(() => {
        if (!cancelled) setShippingLoading(false);
      });

    return () => {
      cancelled = true;
    };
  }, [form.country, items, weightKg]);

  // País inicial: el que eligió en la ficha/carrito, el de su IP o el del navegador
  // (es-MX → México); EE. UU. si no se reconoce. El teléfono toma su prefijo.
  useEffect(() => {
    const disponibles = new Set(countries.map((c) => c.code));
    const region = getPreferredShipCountry() ?? undefined;
    setForm((f) => {
      const pais = region && disponibles.has(region) ? region : disponibles.has(f.country) ? f.country : "US";
      return { ...f, country: pais, phone: phoneWithCountryPrefix(f.phone, f.country, pais) };
    });
    // Solo al entrar: después manda lo que elija el cliente.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);


  // Autocompleta datos si el usuario está logueado.
  useEffect(() => {
    if (user) {
      setForm((f) => ({
        ...f,
        first_name: [user.first_name, user.last_name].filter(Boolean).join(" "),
        email: user.email,
        phone: user.phone || f.phone,
      }));
    }
  }, [user]);

  // Cupón llegado por enlace (?cupon= en el carrito) o por el popup: se precarga y, con
  // sesión (o si es un cupón WEB- sin dueño) y un método que admite cupón (no PayPal),
  // se aplica solo una vez.
  const cuponAutoAplicado = useRef<string | null>(null);
  useEffect(() => {
    if (!pendingCoupon) return;
    setCoupon((actual) => actual || pendingCoupon);
    // Los cupones del popup (WEB-) no tienen dueño: se aplican también sin sesión.
    const sinDueno = pendingCoupon.startsWith("WEB-");
    if ((!isAuth && !sinDueno) || isPaypal || cuponAutoAplicado.current === pendingCoupon) return;
    cuponAutoAplicado.current = pendingCoupon;
    void applyCoupon(pendingCoupon);
    // applyCoupon cambia en cada render; solo importan el código, la sesión y el método.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [pendingCoupon, isAuth, isPaypal]);

  const showWelcomeCoupon = useMemo(
    () => isAuth && user && !user.loyalty_discount_used,
    [isAuth, user]
  );

  const applyCoupon = async (codigo: string = coupon) => {
    if (!codigo.trim()) return;
    // Del store y no del render: tras refrescar precios el subtotal ya es otro.
    const res = await validateCoupon(
      codigo.trim(),
      useCartStore.getState().subtotal(),
      useCartStore.getState().items.map((i) => ({ price: i.price, quantity: i.quantity }))
    );
    if (res.valid) {
      setDiscount(res.discount);
      toast.success(tCart("coupon_applied", { amount: res.discount }));
    } else {
      setDiscount(0);
      toast.error(res.message || tCart("coupon_error"));
    }
  };

  /**
   * Antes de crear el pedido se piden los precios de hoy. Si alguno cambió (venció un
   * descuento, empezó otro), se frena para que el cliente vea el total nuevo antes de
   * pagar; el cupón se recalcula sobre ese total. true = se puede seguir.
   */
  const preciosAlDia = async (): Promise<boolean> => {
    if (!(await sincronizarPrecios())) return true;
    if (couponDiscount > 0) await applyCoupon();
    toast.error(t("prices_changed"));
    return false;
  };

  /** Lo que el cliente está viendo, para que el servidor confirme que coincide. */
  const subtotalMostrado = () => useCartStore.getState().subtotal().toFixed(2);

  /**
   * El servidor rechazó el pedido porque los precios cambiaron entre que se vieron y se
   * confirmó: se refrescan y se avisa. true si era ese caso.
   */
  const preciosCambiaronAlPedir = async (err: unknown): Promise<boolean> => {
    const errores = (err as { response?: { data?: { errors?: Record<string, unknown> } } }).response?.data?.errors;
    if (!errores?.expected_subtotal) return false;

    await sincronizarPrecios();
    if (couponDiscount > 0) await applyCoupon();
    toast.error(t("prices_changed"));
    return true;
  };

  /**
   * PayPal Express: el pedido se crea con los items, el envío elegido y el email al que
   * avisarle. El nombre y la dirección los aporta PayPal al capturar el pago, igual que
   * su propio email, que el backend guarda aparte como verificado sin pisar este.
   */
  const pagarConPaypal = async () => {
    if (!isEmail(form.email)) {
      setErrors((previos) => ({ ...previos, email: t("express_email_invalid") }));
      toast.error(t("express_email_invalid"));
      document.querySelector<HTMLElement>('[name="express_email"]')?.focus();
      return;
    }

    if (!selectedOption) {
      toast.error(t("shipping_unavailable", { country: countryLabel }));
      return;
    }

    setLoading(true);
    try {
      if (!(await preciosAlDia())) {
        setLoading(false);
        return;
      }

      const { order } = await createExpressOrder({
        items: items.map((i) => ({ variant_id: i.variantId, quantity: i.quantity, visor_color_id: i.visorColorId ?? undefined })),
        shipping_country_code: form.country,
        shipping_option_id: selectedOption.id,
        email: form.email.trim(),
        expected_subtotal: subtotalMostrado(),
        locale,
      });

      const paypal = await createPaypalOrder(order.id, order.access_token ?? undefined);
      if (!paypal.approval_url) throw new Error(t("paypal_no_approval_url"));

      // El pedido ya existe y el stock quedó reservado: el carrito se vacía acá,
      // antes de salir del sitio hacia PayPal.
      clearCart();
      toast.success(t("redirecting_paypal"));
      window.location.href = paypal.approval_url;
    } catch (err: unknown) {
      if (await preciosCambiaronAlPedir(err)) {
        setLoading(false);
        return;
      }
      const message =
        (err as { response?: { data?: { message?: string } } }).response?.data?.message ??
        t("order_error");
      toast.error(message);
      setLoading(false);
    }
  };

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!items.length) {
      toast.error(t("empty_cart_error"));
      return;
    }

    // Eligió método y confirmó. El email y el teléfono viajan solo como hash.
    identifyCustomer(isAuth ? user?.email : form.email, form.phone);
    trackAddPaymentInfo(items, method);

    if (isPaypal) {
      await pagarConPaypal();
      return;
    }

    const validation = validateCheckout({
      first_name: form.first_name,
      last_name: form.last_name,
      // Con sesión iniciada el email sale de la cuenta y no se valida acá.
      email: isAuth ? undefined : form.email,
      phone: form.phone,
      country: form.country,
      city: form.city,
      address_line: form.address_line,
      postal_code: form.postal_code,
    }, (k) => t(k));
    setErrors(validation);
    if (hasErrors(validation)) {
      // Mensaje del primer campo que falta, en vez del genérico: antes el cliente
      // veía "revisá los campos" sin saber cuál.
      const primerError = Object.values(validation).find(Boolean);
      toast.error(primerError ?? t("form_errors"));
      document.querySelector<HTMLElement>(`[name="${Object.keys(validation)[0]}"]`)?.focus();
      return;
    }
    if (!items.length) {
      toast.error(t("empty_cart_error"));
      return;
    }
    if (regaloActivo && !giftColor) {
      setGiftError(true);
      toast.error(t("gift_visor_required"));
      document.getElementById("gift-visor")?.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }

    setLoading(true);
    if (isStripe) {
      // El formulario de pago se abre y empieza a cargar YA, en paralelo con la creación
      // del pedido y del cobro: es lo que más tardaba. Con tarjeta se puede escribir
      // enseguida; el cobro se usa recién al tocar "Pagar".
      setSetupCobro(undefined);
      setPrecargarTarjeta(form.country !== "MX" && !pedidoEnCurso);
      setMontoCobro(
        Math.max(0, useCartStore.getState().subtotal() - discount + (shippingCost ?? 0)) || null
      );
      setStripeAbierto(true);
    }
    try {
      // Si ya se creó el pedido en un intento anterior que no llegó a pagarse, se reusa:
      // volver a apretar "Confirmar" no debe dejar dos pedidos por la misma compra.
      // El pedido de un intento con tarjeta no se reutiliza para transferencia / cripto:
      // tiene otro método y no trae cotización. Ese queda pendiente y vence solo.
      const previo = isManual ? null : pedidoEnCurso;
      if (!previo && !(await preciosAlDia())) {
        setStripeAbierto(false);
        return;
      }
      const pedido = previo ?? (await crearPedido()).order;
      // El cupón se consume al crear el pedido: el que llegó por enlace ya no hace falta.
      if (!previo && coupon.trim() && coupon.trim().toUpperCase() === pendingCoupon) setPendingCoupon(null);

      if (isStripe) {
        setPedidoEnCurso(pedido);
        // El monto real del pedido (con envío y cupón ya calculados por el servidor).
        if ("total" in pedido && pedido.total) setMontoCobro(parseFloat(String(pedido.total)));
        // El cobro sigue en el modal; el carrito queda intacto hasta confirmarlo.
        // Afterpay no guarda tarjeta (no hay oferta en un toque después).
        const intent = await createStripeIntent(pedido.id, pedido.access_token ?? undefined, false, stripeModo);
        setSetupCobro(intent.setup_future_usage ?? null);
        setCobroCuotas(intent.amount && intent.currency ? { amount: intent.amount, currency: intent.currency } : null);
        setStripeSecret(intent.client_secret);

        return;
      }

      // Mercado Pago: el servidor cotiza el total en MXN al tipo de cambio del día y
      // devuelve el checkout de Mercado Pago. El carrito se vacía antes de salir.
      if (isMercadoPago) {
        const mp = await createMercadoPagoPreference(pedido.id, pedido.access_token ?? undefined);
        if (!mp.init_point) throw new Error(t("order_error"));
        clearCart();
        toast.success(t("redirecting_mercadopago"));
        window.location.href = mp.init_point;
        return;
      }

      // Transferencia / cripto: el cliente paga por fuera. Va a la página de pago del
      // pedido, con el monto exacto cotizado, los datos y el QR (sirve también sin cuenta).
      if (isManual) {
        clearCart();
        router.push(`/checkout/pay/${pedido.id}` + (pedido.access_token ? `?t=${pedido.access_token}` : ""));
        return;
      }

      // El pedido ya existe, pero todavía no está pagado: el stock se descuenta cuando
      // el pago se confirma, no acá.
      // (PayPal no pasa por acá: usa pagarConPaypal con el endpoint Express.)
      clearCart();

      toast.success(t("order_created"));
      irAExito(pedido);
    } catch (err: unknown) {
      // Si falló al preparar el cobro, el modal no queda abierto en "Preparando…".
      setStripeAbierto(false);
      if (await preciosCambiaronAlPedir(err)) return;
      // El regalo ya no vale (vencido, usado o sin casco): se quita y el cliente sigue.
      if ((err as { response?: { data?: { errors?: Record<string, unknown> } } }).response?.data?.errors?.gift_visor) {
        setGiftVisor(null);
      }
      const message =
        (err as { response?: { data?: { message?: string } } }).response?.data?.message ??
        t("order_error");
      toast.error(message);
    } finally {
      setLoading(false);
    }
  };

  /**
   * Actualiza un campo y, si ese campo estaba marcado en rojo, limpia su error en cuanto
   * el valor pasa a ser válido: antes el rojo quedaba pegado hasta reenviar el formulario.
   *
   * Solo limpia, nunca agrega errores nuevos mientras se escribe — marcar "email inválido"
   * en la primera letra sería regañar al cliente por algo que todavía está tipeando. Los
   * campos que falten siguen apareciendo al enviar.
   */
  const actualizar = (campo: keyof typeof form, valor: string) => {
    const nuevos = { ...form, [campo]: valor };
    // Al cambiar de país, el teléfono arranca con su prefijo (nunca pisa un número escrito).
    if (campo === "country") {
      nuevos.phone = phoneWithCountryPrefix(form.phone, form.country, valor);
      // El país elegido aquí también manda en la ficha y el carrito (fecha de llegada).
      setPreferredShipCountry(valor);
    }
    setForm(nuevos);

    setErrors((previos) => {
      if (!previos[campo]) return previos;

      const recalculado = validateCheckout({
        first_name: nuevos.first_name,
        last_name: nuevos.last_name,
        // Con sesión iniciada el email sale de la cuenta y no se valida; salvo en
        // PayPal Express, donde el cliente lo puede cambiar.
        email: isAuth && !isPaypal ? undefined : nuevos.email,
        phone: nuevos.phone,
        country: nuevos.country,
        city: nuevos.city,
        address_line: nuevos.address_line,
        postal_code: nuevos.postal_code,
      }, (k) => t(k));

      // Sigue inválido: se conserva el mensaje que ya estaba.
      if (recalculado[campo]) return previos;

      const restantes = { ...previos };
      delete restantes[campo];

      return restantes;
    });
  };

  /** Crea el pedido con los datos del formulario. */
  const crearPedido = () =>
    createOrder({
      guest_email: isAuth ? undefined : form.email,
      items: items.map((i) => ({ variant_id: i.variantId, quantity: i.quantity, visor_color_id: i.visorColorId ?? undefined })),
      address: {
        // Un solo campo "Nombre del destinatario" (formato del proveedor).
        full_name: form.first_name.trim(),
        phone: form.phone,
        // La dirección guarda el nombre del país (como hasta ahora); el código ISO
        // solo se usa para calcular el envío.
        country: countryName,
        state: form.state || undefined,
        city: form.city,
        address_line: form.address_line,
        reference: form.reference || undefined,
        postal_code: form.postal_code.trim() || undefined,
      },
      // La billetera es Stripe: el backend solo conoce la pasarela.
      payment_method: method === "stripe_wallet" || cuotasElegidas ? "stripe" : method,
      shipping_option_id: selectedOption?.id,
      shipping_country_code: selectedOption ? form.country : undefined,
      // De dónde llegó (UTM guardado en su primera visita): mide qué cuenta trae ventas.
      attribution: Object.keys(readUtm()).length ? readUtm() : undefined,
      coupon_code: coupon.trim() || undefined,
      gift_visor:
        regaloActivo && giftVisor && giftColor
          ? { from_order: giftVisor.orderId, signature: giftVisor.signature, visor_color_id: giftColor }
          : undefined,
      expected_subtotal: subtotalMostrado(),
      locale,
      // Tocar «Comprar y pagar» es la aceptación: el aviso está justo encima del botón.
      terms_accepted: true,
      terms_version: TERMS_VERSION,
    });

  /** Pantalla de éxito, con el token para que un invitado pueda ver su pedido. */
  const irAExito = (pedido: PedidoCreado) =>
    router.push(
      `/checkout/success?order=${pedido.id}&number=${pedido.order_number}` +
        (pedido.access_token ? `&t=${pedido.access_token}` : "")
    );

  /**
   * Lo que el cliente ya escribió: con cuotas va directo a Stripe (no se vuelve a pedir);
   * con tarjeta, como valores iniciales del formulario (país y código postal correctos).
   */
  const datosFacturacion: Facturacion = {
    name: form.first_name.trim(),
    email: (isAuth ? user?.email : form.email)?.trim() ?? "",
    phone: form.phone,
    address: {
      line1: form.address_line.trim(),
      line2: form.reference.trim(),
      city: form.city.trim(),
      state: form.state.trim(),
      postal_code: form.postal_code.trim(),
      country: form.country,
    },
  };

  const textoBotonPago =
    cuotasElegidas === "afterpay"
      ? t("afterpay_continue")
      : cuotasElegidas
        ? t("cuotas_continue", { name: t(`cuotas_${cuotasElegidas}_name`) })
        : isStripe
          ? t("stripe_continue")
          : isManual
            ? t("manual_continue")
            : t("confirm_order");
  const totalPantalla = Math.max(0, subtotalCarrito - discount) + (shippingCost ?? 0) + salesTax;
  const mostrarBotonFijo = methodEnabled && !isPaypal && !stripeAbierto && !botonPagoVisible;

  return (
    <form ref={formRef} onSubmit={submit} className="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
      <div className="space-y-6">
        {/* Sin sesión: se ofrece entrar o registrarse antes de pagar, así el pedido
            queda asociado a la cuenta. Con sesión iniciada no aparece nada. */}
        {!isAuth && (
          <p className="rounded-xl border border-white/10 bg-brand-card px-4 py-3 text-sm text-brand-muted">
            {t("account_have_account")}{" "}
            <Link
              href={`/login?redirect=/checkout`}
              className="font-semibold text-brand-red transition hover:brightness-125"
            >
              {t("account_login_link")}
            </Link>
            {" · "}
            <Link
              href={`/register?redirect=/checkout`}
              className="font-semibold text-brand-white transition hover:text-brand-red"
            >
              {t("account_register_link")}
            </Link>
          </p>
        )}





        {/* Brasil no se vende por la web (canal Mercado Livre): se avisa a quien entra en portugués. */}
        {locale === "pt" && (
          <div className="flex items-start gap-3 rounded-xl border border-brand-gold/30 bg-brand-gold/5 p-4">
            <Store size={18} className="mt-0.5 shrink-0 text-brand-gold" aria-hidden />
            <div className="text-sm">
              <p className="font-semibold text-brand-gold">{t("brazil_ml_title")}</p>
              <p className="mt-1 text-brand-muted">{t("brazil_ml_text")}</p>
              {whatsappHref && (
                <a
                  href={whatsappHref}
                  onClick={() => trackWhatsappClick("checkout")}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110"
                >
                  {t("write_whatsapp")}
                </a>
              )}
            </div>
          </div>
        )}

        {/* Contacto: a este correo llegan la confirmación y el comprobante. */}
        {!isPaypal && (
        <section>
          <h3 className="mb-3 text-lg font-bold text-brand-white">{t("contact")}</h3>
          <Input
            label={tAuth("email")}
            name="email"
            type="email"
            autoComplete="email"
            inputMode="email"
            className={cn(isAuth && "cursor-not-allowed opacity-70")}
            value={form.email}
            onChange={(e) => actualizar("email", e.target.value)}
            readOnly={isAuth}
            hint={isAuth ? t("email_from_account") : t("email_hint")}
            error={errors.email}
          />
        </section>
        )}

        {/* Datos del destinatario en el orden que pide el proveedor para despachar:
            nombre, dirección, ciudad, provincia/estado, código postal, país y teléfono. */}
        {!isPaypal && (
        <section>
          <h3 className="mb-3 text-lg font-bold text-brand-white">{t("shipping_address")}</h3>
          <div className="grid grid-cols-1 gap-3">
            <Input
              label={t("recipient_name")}
              name="first_name"
              autoComplete="name"
              value={form.first_name}
              onChange={(e) => actualizar("first_name", e.target.value)}
              error={errors.first_name}
            />
            <Input
              label={t("address")}
              name="address_line"
              autoComplete="street-address"
              placeholder={t("address_placeholder")}
              value={form.address_line}
              onChange={(e) => actualizar("address_line", e.target.value)}
              error={errors.address_line}
            />
            <Input
              label={t("reference")}
              name="reference"
              placeholder={t("reference_placeholder")}
              value={form.reference}
              onChange={(e) => actualizar("reference", e.target.value)}
            />
            <Input
              label={t("city")}
              name="city"
              autoComplete="address-level2"
              value={form.city}
              onChange={(e) => actualizar("city", e.target.value)}
              error={errors.city}
            />
            <Input
              label={t("state")}
              name="state"
              autoComplete="address-level1"
              value={form.state}
              onChange={(e) => actualizar("state", e.target.value)}
              error={errors.state}
            />
            <Input
              label={codigoPostalObligatorio(form.country) ? t("postal_code") : t("postal_code_optional")}
              name="postal_code"
              autoComplete="postal-code"
              value={form.postal_code}
              onChange={(e) => actualizar("postal_code", e.target.value)}
              error={errors.postal_code}
            />
            <div>
            <label className="mb-1.5 block text-sm font-medium text-brand-white" htmlFor="checkout-country">
              {t("country")}
            </label>
            <select
              id="checkout-country"
              name="country"
              autoComplete="country"
              value={form.country}
              onChange={(e) => actualizar("country", e.target.value)}
              className="input-brand"
            >
              {countries.map((c) => (
                <option key={c.code} value={c.code}>
                  {countryFlag(c.code)} {c.label}
                </option>
              ))}
            </select>
            </div>
            <Input
              label={t("phone")}
              name="phone"
              type="tel"
              autoComplete="tel"
              inputMode="tel"
              value={form.phone}
              onChange={(e) => actualizar("phone", e.target.value)}
              hint={t("phone_hint")}
              error={errors.phone}
            />
          </div>
        </section>
        )}

        <section>
          <h3 className="mb-3 text-lg font-bold text-brand-white">{tCart("shipping")}</h3>

          {/* Con PayPal el país es el único dato que se pide aquí (la dirección la da PayPal). */}
          {isPaypal && (
          <div className="mb-3">
            <label className="mb-1.5 block text-sm font-medium text-brand-white" htmlFor="checkout-country-paypal">
              {t("express_country_question")}
            </label>
            <select
              id="checkout-country-paypal"
              name="country"
              value={form.country}
              onChange={(e) => actualizar("country", e.target.value)}
              className="input-brand"
            >
              {countries.map((c) => (
                <option key={c.code} value={c.code}>
                  {countryFlag(c.code)} {c.label}
                </option>
              ))}
            </select>
          </div>
          )}

          {shippingLoading ? (
            <p className="text-sm text-brand-muted">{t("shipping_calculating")}</p>
          ) : shipping?.available ? (
            <div className="space-y-2">
              <p className="text-xs text-brand-muted">
                {t("shipping_weight", { weight: shipping.weight_kg })}
              </p>
              {options.map((option) => {
                const selected = option.id === optionId;
                const price = parseFloat(option.price);
                return (
                  <label
                    key={option.id}
                    className={cn(
                      "flex cursor-pointer items-center gap-3 rounded-xl border p-4 transition",
                      selected
                        ? "border-brand-red bg-brand-red/5"
                        : "border-white/10 bg-brand-card hover:border-white/30"
                    )}
                  >
                    <input
                      type="radio"
                      name="shipping_option"
                      value={option.id}
                      checked={selected}
                      onChange={() => setOptionId(option.id)}
                      className="h-4 w-4 accent-brand-red"
                    />
                    <Truck size={18} className={selected ? "text-brand-red" : "text-brand-muted"} />
                    <span className="flex-1">
                      <span className="block text-sm font-semibold text-brand-white">
                        {nombreMetodo(option.method_name)}
                      </span>
                      {option.estimated_days_min !== null && option.estimated_days_max !== null ? (
                        (() => {
                          const rango = deliveryRange(
                            option.estimated_days_min,
                            option.estimated_days_max
                          );
                          return (
                            <span className="block text-xs text-brand-muted">
                              {t("shipping_days", {
                                from: formatDeliveryDate(rango.from, locale),
                                to: formatDeliveryDate(rango.to, locale),
                              })}
                              {christmasDeadline(option.estimated_days_max)?.arrives && (
                                <span className="mt-0.5 block font-semibold text-cat-boots">
                                  🎁 {t("xmas_arrives")}
                                </span>
                              )}
                            </span>
                          );
                        })()
                      ) : (
                        <span className="block text-xs text-brand-muted">
                          {t("shipping_days_unknown")}
                        </span>
                      )}
                    </span>
                    <span
                      className={cn(
                        "text-sm font-bold",
                        price > 0 ? "text-brand-white" : "text-cat-boots"
                      )}
                    >
                      {price > 0 ? formatPrice(option.price) : t("free")}
                    </span>
                  </label>
                );
              })}
              <p className="text-xs leading-relaxed text-brand-muted">{t("shipping_from_china")}</p>
              {/* Aviso de aduana en tono neutro: es información, no una alerta. En amarillo, justo
                  antes de pagar, se leía como un costo sorpresa. */}
              <div className="space-y-2 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-xs leading-relaxed text-brand-muted">
                <p>{t("import_duties", { country: countryLabel })}</p>
                {storeSettings.whatsappDigits && (
                  <a
                    href={whatsappUrl(storeSettings.whatsappDigits, t("customs_wa_message", { country: countryLabel })) ?? undefined}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={() => trackWhatsappClick("checkout_aduana")}
                    className="inline-flex items-center gap-1.5 font-semibold text-[#25D366] hover:brightness-125"
                  >
                    💬 {t("customs_wa_cta")}
                  </a>
                )}
              </div>
            </div>
          ) : (
            <div className="rounded-xl border border-brand-gold/30 bg-brand-gold/5 p-4">
              <p className="text-sm font-semibold text-brand-gold">
                {t("shipping_unavailable", { country: countryLabel })}
              </p>
              {whatsappHref && (
                <a
                  href={whatsappHref}
                  onClick={() => trackWhatsappClick("checkout")}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110"
                >
                  {t("write_whatsapp")}
                </a>
              )}
            </div>
          )}
        </section>

        {/* El pago va después de los datos y el envío: es el orden que más convierte. */}
        {regaloActivo && (
          <GiftVisorPicker
            helmetSlug={cascoDelCarrito?.slug ?? null}
            value={giftColor}
            onChange={(id) => {
              setGiftColor(id);
              setGiftError(false);
            }}
            error={giftError}
          />
        )}

        <section>
          <h3 className="mb-3 text-lg font-bold text-brand-white">
            {t("payment_method")}
          </h3>
          <PaymentMethods
            value={method}
            onChange={setMethod}
            enabled={pasarelasPais}
            manual={manualDisponibles}
            comingSoonLabel={t("payments_coming_soon")}
          />
          {!methodEnabled && (
            <div className="mt-3 rounded-xl border border-brand-gold/30 bg-brand-gold/5 p-4">
              <p className="text-sm font-semibold text-brand-gold">{t("coming_soon_whatsapp")}</p>
              {whatsappHref && (
                <a
                  href={whatsappHref}
                  onClick={() => trackWhatsappClick("checkout")}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#25D366] px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110"
                >
                  {t("write_whatsapp")}
                </a>
              )}
            </div>
          )}
          {isPaypal && (
            <p className="mt-3 text-xs text-brand-muted">{t("express_subtitle")}</p>
          )}
        </section>

        {/* Cuotas debajo de la tarjeta y plegadas: en celular empujaban la tarjeta (el método
            más usado) a más de dos pantallas. Se abren solas si el cliente ya eligió una.
            Afterpay destacado (EE. UU.) y las demás financieras del país (Affirm y Klarna en
            EE. UU.; Scalapay en España, Francia, Italia, Países Bajos y Portugal). */}
        {hayCuotas && (
          <details className="group rounded-2xl border border-white/10 bg-brand-card/40" open={Boolean(cuotasElegidas && !localesDisponibles.includes(cuotasElegidas))}>
            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-base font-bold text-brand-white [&::-webkit-details-marker]:hidden">
              <span>{t("afterpay_section")}</span>
              <span aria-hidden className="text-brand-muted transition group-open:rotate-180">▾</span>
            </summary>
            <div className="space-y-3 px-4 pb-4">
              {afterpayOk && (
                <AfterpaySpotlight
                  total={totalAfterpay}
                  selected={method === "stripe_afterpay"}
                  onSelect={() => setMethod("stripe_afterpay")}
                />
              )}
              <CuotasOpciones
                modos={cuotasDisponibles}
                selected={cuotasElegidas}
                onSelect={(m) => setMethod(METODO_DE_CUOTAS[m])}
              />
            </div>
          </details>
        )}

        {localesDisponibles.length > 0 && (
          <section>
            <h3 className="mb-3 text-lg font-bold text-brand-white">{t("local_section")}</h3>
            <CuotasOpciones
              local
              modos={localesDisponibles}
              selected={cuotasElegidas}
              onSelect={(m) => setMethod(METODO_DE_CUOTAS[m])}
            />
          </section>
        )}

        {/* Con PayPal, el único dato que se pide es adónde avisarle: nombre y dirección
            los aporta PayPal al pagar. Con sesión iniciada viene el de la cuenta, y se
            puede cambiar. */}
        {isPaypal && (
          <section>
            <h3 className="mb-3 text-lg font-bold text-brand-white">{t("express_email_title")}</h3>
            <div className="rounded-2xl border border-white/10 bg-brand-card p-4">
              <Input
                label={t("express_email_label")}
                name="express_email"
                type="email"
                autoComplete="email"
                inputMode="email"
                required
                leftIcon={<Mail size={16} />}
                value={form.email}
                onChange={(e) => actualizar("email", e.target.value)}
                hint={t("express_email_hint")}
                error={errors.email}
              />
            </div>
          </section>
        )}

        {/* El cupón no aplica al flujo de PayPal: no hay paso intermedio donde
            recalcular el total antes de mandar el monto a PayPal. */}
        {!isPaypal && (
        <section>
          <h3 className="mb-3 text-lg font-bold text-brand-white">{t("coupon")}</h3>
          {showWelcomeCoupon && (
            <p className="mb-2 flex items-center gap-1.5 text-sm text-brand-gold">
              <Tag size={14} /> {t("welcome_coupon")}
            </p>
          )}
          <div className="flex gap-2">
            <Input placeholder={tCart("coupon_placeholder")} value={coupon} onChange={(e) => setCoupon(e.target.value)} />
            <Button type="button" variant="glass" onClick={() => applyCoupon()}>
              {tCart("apply")}
            </Button>
          </div>
        </section>
        )}
      </div>

      <div className="lg:sticky lg:top-20 lg:self-start">
        <OrderSummary
          discount={discount}
          discountLabel={
            descuentoEsPromo && storeSettings.helmetBundle
              ? t("helmet_bundle_label", { percent: storeSettings.helmetBundle.percent, n: storeSettings.helmetBundle.minQty })
              : undefined
          }
          promoNote={
            faltanCascos && faltanCascos > 0 && storeSettings.helmetBundle
              ? t("helmet_bundle_hint", { missing: faltanCascos, percent: storeSettings.helmetBundle.percent })
              : undefined
          }
          shipping={shippingCost}
          tax={salesTax}
          giftLine={regaloActivo ? t("gift_visor_line") : undefined}
          shippingMethod={selectedOption ? nombreMetodo(selectedOption.method_name) : null}
          shippingNote={shippingLoading ? t("shipping_calculating") : t("shipping_to_coordinate")}
        >
          {methodEnabled ? (
            <>
              {isPaypal ? (
                <>
                  <PaypalButton
                    className="mt-4"
                    label={t("pay_with")}
                    ariaLabel={t("pay_with_paypal")}
                    loading={loading}
                    disabled={!selectedOption}
                  />
                  <p className="mt-2 text-center text-[11px] text-brand-muted">
                    {t("express_address_note")}
                  </p>
                </>
              ) : (
                <>
                <p className="mt-4 text-[11px] leading-relaxed text-brand-muted">
                    {t.rich("terms_notice", {
                    terms: (chunks) => (
                      <Link href="/terms" target="_blank" className="text-brand-white underline underline-offset-2 hover:text-brand-red">
                        {chunks}
                      </Link>
                    ),
                    privacy: (chunks) => (
                      <Link href="/privacy" target="_blank" className="text-brand-white underline underline-offset-2 hover:text-brand-red">
                        {chunks}
                      </Link>
                    ),
                    returns: (chunks) => (
                      <Link href="/returns-policy" target="_blank" className="text-brand-white underline underline-offset-2 hover:text-brand-red">
                        {chunks}
                      </Link>
                    ),
                  })}
                </p>
                <div ref={botonPagoRef}>
                  <Button type="submit" variant="primary" className="mt-3 w-full" loading={loading}>
                    {/* Con tarjeta el botón lleva al formulario de pago, no cierra la compra. */}
                    {textoBotonPago}
                  </Button>
                </div>
                </>
              )}
              <CheckoutTrust />
            </>
          ) : (
            <>
              {whatsappHref && (
                <a
                  href={whatsappHref}
                  onClick={() => trackWhatsappClick("checkout")}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="mt-4 flex w-full items-center justify-center rounded-xl bg-[#25D366] px-4 py-3 text-sm font-semibold text-white transition hover:brightness-110"
                >
                  {t("contact_whatsapp")}
                </a>
              )}
              <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-brand-muted">
                <ShieldCheck size={14} className="text-cat-boots" /> {t("payments_coming_soon")}
              </p>
            </>
          )}
        </OrderSummary>
      </div>

      {/* Celular: el botón de pago queda a casi 4 pantallas del inicio; esta barra lo deja
          siempre a mano con el total. Envía el mismo formulario que el botón del resumen. */}
      {mostrarBotonFijo && (
        <div className="fixed inset-x-0 bottom-0 z-[60] border-t border-white/10 bg-brand-black/95 px-4 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] pt-3 backdrop-blur-md lg:hidden">
          <div className="mx-auto flex max-w-lg items-center gap-3">
            <div className="min-w-0">
              <p className="text-[11px] uppercase tracking-wide text-brand-muted">{tCart("total")}</p>
              <p className="text-lg font-bold leading-tight text-brand-white">{formatPrice(totalPantalla)}</p>
            </div>
            <Button type="submit" variant="primary" className="flex-1" loading={loading}>
              {textoBotonPago}
            </Button>
          </div>
        </div>
      )}

      {/* Cobro con tarjeta. Cerrarlo deja el pedido pendiente y el carrito intacto: se
          puede reintentar, y el intent se reutiliza en vez de cobrar de nuevo. */}
      <StripePaymentModal
        open={stripeAbierto}
        clientSecret={stripeSecret}
        modo={stripeModo}
        // Envío a México: la tarjeta se cobra en pesos, cuyo monto exacto da el servidor.
        // El formulario espera ese cobro en vez de precargarse en USD (Stripe exige la misma
        // moneda). Tampoco se precarga al reusar un pedido en curso: pudo crearse con México.
        monto={stripeModo === "card" && precargarTarjeta ? montoCobro : null}
        setupFutureUsage={setupCobro}
        configuracionTarjeta={configTarjeta}
        cobro={cobroCuotas}
        facturacion={cuotasElegidas ? datosFacturacion : null}
        prellenado={datosFacturacion}
        accessToken={pedidoEnCurso?.access_token ?? undefined}
        returnUrl={returnUrlStripe}
        alternativas={stripeModo === "card" ? alternativasTarjeta : []}
        onAlternativa={(id) => {
          setStripeAbierto(false);
          setStripeSecret(null);
          setMethod(id as PaymentMethod);
          setReintentarCon(id as PaymentMethod);
        }}
        onClose={() => {
          setStripeAbierto(false);
          setStripeSecret(null);
        }}
        onPending={() => {
          // Voucher de OXXO generado: el pedido queda pendiente de pago en tienda.
          clearCart();
          setStripeAbierto(false);
          setStripeSecret(null);
          toast.success(t("local_oxxo_voucher_ok"));
          if (pedidoEnCurso) irAExito(pedidoEnCurso);
          setPedidoEnCurso(null);
        }}
        onPaid={() => {
          clearCart();
          setStripeAbierto(false);
          setStripeSecret(null);
          toast.success(t("order_created"));
          if (pedidoEnCurso) irAExito(pedidoEnCurso);
          setPedidoEnCurso(null);
        }}
      />
    </form>
  );
}
