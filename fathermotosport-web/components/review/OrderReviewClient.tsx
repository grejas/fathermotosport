"use client";

import { useEffect, useMemo, useState } from "react";
import Image from "next/image";
import { useSearchParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { CheckCircle2, Star } from "lucide-react";
import { isAxiosError } from "axios";
import { Button } from "@/components/ui/Button";
import { Link } from "@/lib/i18n/navigation";
import { PhotoPicker, type FotoElegida } from "@/components/product/ReviewForm";
import { getReviewItems, submitOrderReview, type ProductoParaResenar } from "@/lib/api/ventas";
import { cn, getImageUrl } from "@/lib/utils";

/**
 * Página de reseña del correo «¿Qué te pareció?»: un bloque por producto del pedido con
 * estrellas, comentario y fotos. Si el clic vino de una estrella del correo
 * (?producto=&estrellas=), ese producto ya trae la puntuación elegida y va primero.
 */
export function OrderReviewClient({ orderId }: { orderId: string }) {
  const t = useTranslations("order_review");
  const params = useSearchParams();
  const token = params.get("t") ?? "";
  const productoInicial = params.get("producto");
  const estrellasIniciales = Number(params.get("estrellas") ?? 0);

  const [estado, setEstado] = useState<"cargando" | "listo" | "error">("cargando");
  const [nombre, setNombre] = useState<string | null>(null);
  const [productos, setProductos] = useState<ProductoParaResenar[]>([]);

  useEffect(() => {
    if (!token) {
      setEstado("error");
      return;
    }
    getReviewItems(orderId, token)
      .then((d) => {
        setNombre(d.first_name);
        setProductos(d.products);
        setEstado("listo");
      })
      .catch(() => setEstado("error"));
  }, [orderId, token]);

  const ordenados = useMemo(
    () => [...productos].sort((a, b) => Number(b.id === productoInicial) - Number(a.id === productoInicial)),
    [productos, productoInicial]
  );
  const pendientes = ordenados.filter((p) => !p.reviewed).length;

  if (estado === "cargando") {
    return <div className="h-64 animate-pulse rounded-2xl bg-white/5" />;
  }

  if (estado === "error") {
    return (
      <div className="rounded-2xl border border-white/10 bg-brand-card p-6 text-center">
        <h1 className="text-xl font-bold text-brand-white">{t("invalid_title")}</h1>
        <p className="mt-2 text-sm text-brand-muted">{t("invalid_body")}</p>
        <Link href="/" className="mt-5 inline-block">
          <Button variant="primary">{t("back_store")}</Button>
        </Link>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs font-bold uppercase tracking-[0.2em] text-brand-red">{t("eyebrow")}</p>
        <h1 className="mt-2 text-3xl font-black text-brand-white">
          {nombre ? t("title_name", { name: nombre }) : t("title")}
        </h1>
        <p className="mt-2 text-sm leading-relaxed text-brand-muted">{t("intro")}</p>
      </div>

      {ordenados.map((p) => (
        <ProductoResena
          key={p.id}
          enviarResena={(r) => submitOrderReview(orderId, token, { ...r, productId: p.id })}
          producto={p}
          estrellasIniciales={p.id === productoInicial ? estrellasIniciales : 0}
          onHecha={() => setProductos((ps) => ps.map((x) => (x.id === p.id ? { ...x, reviewed: true } : x)))}
        />
      ))}

      {pendientes === 0 && (
        <div className="rounded-2xl border border-cat-boots/30 bg-cat-boots/10 p-5 text-center">
          <CheckCircle2 className="mx-auto text-cat-boots" size={28} aria-hidden />
          <p className="mt-2 font-bold text-brand-white">{t("all_done_title")}</p>
          <p className="mt-1 text-sm text-brand-muted">{t("all_done_body")}</p>
          <Link href="/catalog" className="mt-4 inline-block">
            <Button variant="primary">{t("see_catalog")}</Button>
          </Link>
        </div>
      )}
    </div>
  );
}

export interface ResenaEnviada {
  rating: number;
  title?: string;
  comment?: string;
  photos: File[];
}

/** Bloque de reseña de un producto (estrellas, título, comentario y fotos). */
export function ProductoResena({
  producto,
  estrellasIniciales,
  onHecha,
  enviarResena,
}: {
  producto: Pick<ProductoParaResenar, "id" | "name" | "image" | "reviewed">;
  estrellasIniciales: number;
  onHecha: () => void;
  enviarResena: (r: ResenaEnviada) => Promise<void>;
}) {
  const t = useTranslations("order_review");
  const tReviews = useTranslations("reviews");
  const [rating, setRating] = useState(estrellasIniciales >= 1 && estrellasIniciales <= 5 ? estrellasIniciales : 0);
  const [hover, setHover] = useState(0);
  const [titulo, setTitulo] = useState("");
  const [comentario, setComentario] = useState("");
  const [fotos, setFotos] = useState<FotoElegida[]>([]);
  const [errorFotos, setErrorFotos] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [enviando, setEnviando] = useState(false);

  if (producto.reviewed) {
    return (
      <div className="flex items-center gap-4 rounded-2xl border border-white/10 bg-brand-card p-4">
        <Miniatura producto={producto} />
        <div className="min-w-0">
          <p className="truncate font-semibold text-brand-white">{producto.name}</p>
          <p className="mt-1 flex items-center gap-1.5 text-sm text-cat-boots">
            <CheckCircle2 size={16} aria-hidden /> {t("thanks_product")}
          </p>
        </div>
      </div>
    );
  }

  const enviar = async () => {
    if (rating < 1) {
      setError(tReviews("select_rating_error"));
      return;
    }
    setError(null);
    setEnviando(true);
    try {
      await enviarResena({
        rating,
        title: titulo.trim() || undefined,
        comment: comentario.trim() || undefined,
        photos: fotos.map((f) => f.file),
      });
      onHecha();
    } catch (e) {
      const code = isAxiosError(e) ? (e.response?.data as { code?: string } | undefined)?.code : undefined;
      const status = isAxiosError(e) ? e.response?.status : undefined;
      if (code === "already_reviewed") onHecha();
      else if (status === 429) setError(tReviews("too_many_requests"));
      else if (status === 422) setError(tReviews("photos_rejected"));
      else setError(tReviews("submit_error"));
    } finally {
      setEnviando(false);
    }
  };

  const activo = hover || rating;

  return (
    <div className="rounded-2xl border border-white/10 bg-brand-card p-5">
      <div className="flex items-center gap-4">
        <Miniatura producto={producto} />
        <div className="min-w-0">
          <p className="font-semibold text-brand-white">{producto.name}</p>
          <div className="mt-1 flex" role="radiogroup" aria-label={t("rate_label")} onMouseLeave={() => setHover(0)}>
            {[1, 2, 3, 4, 5].map((n) => (
              <button
                key={n}
                type="button"
                role="radio"
                aria-checked={rating === n}
                aria-label={tReviews("rating_label", { rating: n })}
                onMouseEnter={() => setHover(n)}
                onClick={() => setRating(n)}
                className="p-0.5"
              >
                <Star
                  size={30}
                  className={cn("transition", n <= activo ? "fill-brand-gold text-brand-gold" : "text-white/25")}
                />
              </button>
            ))}
          </div>
        </div>
      </div>

      <div className="mt-4 space-y-3">
        <input
          value={titulo}
          onChange={(e) => setTitulo(e.target.value)}
          maxLength={255}
          placeholder={tReviews("title_placeholder")}
          className="input-brand w-full"
        />
        <textarea
          value={comentario}
          onChange={(e) => setComentario(e.target.value)}
          maxLength={2000}
          rows={4}
          placeholder={t("comment_placeholder")}
          className="input-brand w-full resize-y"
        />
        <p className="text-xs font-semibold text-brand-gold">{t("photo_hint")}</p>
        <PhotoPicker fotos={fotos} onChange={setFotos} onError={setErrorFotos} disabled={enviando} />
        {(errorFotos || error) && <p className="text-sm text-brand-red">{error ?? errorFotos}</p>}
        <Button variant="primary" className="w-full" onClick={enviar} loading={enviando}>
          {tReviews("submit")}
        </Button>
      </div>
    </div>
  );
}

function Miniatura({ producto }: { producto: Pick<ProductoParaResenar, "name" | "image"> }) {
  return (
    <div className="relative h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-white">
      {producto.image && (
        <Image src={getImageUrl(producto.image)} alt={producto.name} fill sizes="64px" className="object-contain" />
      )}
    </div>
  );
}
