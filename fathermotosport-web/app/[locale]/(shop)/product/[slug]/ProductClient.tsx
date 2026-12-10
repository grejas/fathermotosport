"use client";

import { useCallback, useRef, useState } from "react";
import { useTranslations } from "next-intl";
import { Eye } from "lucide-react";
import { useRouter } from "@/lib/i18n/navigation";
import { useProduct } from "@/lib/hooks/useProducts";
import { ProductGallery } from "@/components/product/ProductGallery";
import { Product3DGallery } from "@/components/product/Product3DGallery";
import { SpinGallery } from "@/components/product/SpinGallery";
import { ProductInfo } from "@/components/product/ProductInfo";
import { ProductTabs } from "@/components/product/ProductTabs";
import { RelatedProducts } from "@/components/product/RelatedProducts";
import { ProductFlashPromo } from "@/components/product/ProductFlashPromo";
import { ProductSalePromo } from "@/components/product/ProductSalePromo";
import { Skeleton } from "@/components/ui/Skeleton";
import { Button } from "@/components/ui/Button";
import { VisorColorsModal } from "@/components/3d/VisorColorsModal";
import { isHelmet } from "@/lib/utils";
import { variantImage } from "@/lib/utils/variantImage";
import type { ShippingReturnsSummary } from "@/lib/shippingReturns";
import type { Product } from "@/lib/types";

export function ProductClient({
  slug,
  shippingReturns,
  inicial,
}: {
  slug: string;
  shippingReturns: ShippingReturnsSummary;
  /** El producto leído en el servidor (null si no se pudo): se pinta sin esperar al fetch. */
  inicial?: Product | null;
}) {
  const t = useTranslations("product");
  const router = useRouter();
  const { data: product, isLoading, isError } = useProduct(slug, inicial);
  const [showVisorModal, setShowVisorModal] = useState(false);
  const [option, setOption] = useState<string | null>(null);
  // Con un video como primer elemento, la galería abre en el video: la opción que la ficha
  // preselecciona sola no mueve la foto; solo lo hace una elección del cliente.
  const [opcionElegida, setOpcionElegida] = useState(false);
  const opcionInicial = useRef<string | null | undefined>(undefined);
  const handleOptionChange = useCallback((o: string | null) => {
    setOption(o);
    if (opcionInicial.current === undefined) opcionInicial.current = o;
    else if (o !== opcionInicial.current) setOpcionElegida(true);
  }, []);
  // Foto elegida en la galería → la opción (modelo y color) que le corresponde.
  const [requested, setRequested] = useState<{ value: string; n: number } | null>(null);
  const handleImageSelect = useCallback(
    (imageId: string) => {
      const opciones = [...new Set((product?.variants ?? []).filter((v) => v.is_active).map((v) => v.size))];
      const o = opciones.find((s) => s && variantImage(product?.images, s)?.id === imageId);
      if (o) setRequested((r) => ({ value: o, n: (r?.n ?? 0) + 1 }));
    },
    [product]
  );

  // Si el usuario llegó navegando desde el catálogo, router.back() lo devuelve
  // exactamente a esa página conservando filtros/orden/página (estado local
  // de CatalogClient), a diferencia de un <Link href="/catalog"> que siempre
  // remonta el catálogo desde cero. Si no hay historial previo en la pestaña
  // (entrada directa al producto), cae a /catalog en vez de no hacer nada.
  const handleBackToCatalog = () => {
    if (typeof window !== "undefined" && window.history.length > 1) {
      router.back();
    } else {
      router.push("/catalog");
    }
  };
  if (isLoading) {
    return (
      <div className="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 pb-16 pt-16 sm:px-6 sm:pt-20 lg:grid-cols-2 lg:gap-10 lg:pt-24">
        <Skeleton className="aspect-square w-full rounded-2xl" />
        <div className="space-y-4">
          <Skeleton className="h-4 w-1/4" />
          <Skeleton className="h-8 w-3/4" />
          <Skeleton className="h-6 w-1/3" />
          <Skeleton className="h-12 w-full" />
        </div>
      </div>
    );
  }

  if (isError || !product) {
    return (
      <div className="flex min-h-[60vh] items-center justify-center text-brand-muted">
        {t("not_found")}
      </div>
    );
  }

  const helmet = isHelmet(product);
  // Nombre, descripción y ficha ya llegan en el idioma de la página (traducciones guardadas en la API).
  const displayProduct = product;

  return (
    <div className="mx-auto max-w-7xl px-4 pb-28 pt-16 sm:px-6 sm:pt-20 lg:pb-16 lg:pt-24">
      <button
        onClick={handleBackToCatalog}
        className="mb-6 inline-flex items-center rounded-lg border border-white/10 bg-white/5 px-4 py-2 text-sm font-semibold text-brand-white transition-all duration-300 hover:border-brand-red/40 hover:bg-white/10 hover:text-brand-red"
      >
        {t("back_to_catalog")}
      </button>

      <ProductSalePromo product={product} />

      <ProductFlashPromo categoryId={product.category?.id} categorySlug={product.category?.slug} />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-10">
        <div>
          {product.spin_url ? (
            <SpinGallery
              spinUrl={product.spin_url}
              images={product.images ?? []}
              name={displayProduct.name}
            />
          ) : product.has_3d_model && product.model_3d ? (
            <Product3DGallery
              modelUrl={product.model_3d.file_glb_url}
              images={product.images ?? []}
              name={displayProduct.name}
              showVisorColors={helmet}
            />
          ) : (
            <ProductGallery
              images={product.images ?? []}
              name={displayProduct.name}
              focusImageId={!opcionElegida && product.images?.[0]?.type === "video" ? undefined : variantImage(product.images, option)?.id}
              onImageSelect={handleImageSelect}
            />
          )}
          {helmet && (
            <Button
              variant="glass"
              size="sm"
              icon={<Eye size={16} />}
              className="mt-4 w-full sm:w-auto"
              onClick={() => setShowVisorModal(true)}
            >
              {t("view_visors")}
            </Button>
          )}
        </div>
        <ProductInfo product={displayProduct} shippingReturns={shippingReturns} onOptionChange={handleOptionChange} requestedOption={requested} />
      </div>

      <ProductTabs product={displayProduct} />
      <RelatedProducts categoryId={product.category?.id} currentSlug={product.slug} />

      {helmet && (
        <VisorColorsModal
          open={showVisorModal}
          onClose={() => setShowVisorModal(false)}
          productVisorColors={product.visor_colors}
        />
      )}
    </div>
  );
}
