"use client";

import { useEffect, useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { Link, useRouter } from "@/lib/i18n/navigation";
import { useQuery } from "@tanstack/react-query";
import { LayoutGrid, List, Filter, ChevronLeft } from "lucide-react";
import { getProducts } from "@/lib/api/products";
import { getBrands } from "@/lib/api/catalog";
import { ProductGrid } from "@/components/product/ProductGrid";
import { Promo1212Strip } from "@/components/marketing/Promo1212Strip";
import { PistaPartsLink } from "@/components/marketing/PistaPartsLink";
import { CatalogFilters, type CatalogFilterState } from "@/components/product/CatalogFilters";
import { Drawer } from "@/components/ui/Drawer";
import { Button } from "@/components/ui/Button";
import { cn } from "@/lib/utils";
import { CATALOGO_POR_PAGINA, claveCatalogo, hrefCatalogo, paginaDeUrl, type CatalogoInicial } from "@/lib/catalogoInicial";
import type { ProductFilters } from "@/lib/types";

const emptyFilters: CatalogFilterState = {
  type: "todos",
  brands: [],
  minPrice: "",
  maxPrice: "",
  certifications: [],
};

// Recuerda si el usuario colapsó el sidebar de filtros en desktop, entre visitas.
const SIDEBAR_COLLAPSED_KEY = "fms_catalog_sidebar_collapsed";

/**
 * `inicial`: el listado que ya leyó el servidor (null si no se pudo o es una búsqueda).
 * `nombresCategorias`: id → nombre traducido, para que el H1 diga la categoría activa.
 */
export function CatalogClient({
  inicial,
  nombresCategorias = {},
}: {
  inicial: CatalogoInicial | null;
  nombresCategorias?: Record<string, string>;
}) {
  const t = useTranslations("catalog");
  const router = useRouter();
  const params = useSearchParams();
  const [view, setView] = useState<"grid" | "list">("grid");
  const [sort, setSort] = useState<ProductFilters["sort"]>("recommended");
  const [filters, setFilters] = useState<CatalogFilterState>(emptyFilters);
  const [mobileFiltersOpen, setMobileFiltersOpen] = useState(false);
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [sidebarHydrated, setSidebarHydrated] = useState(false);

  // Lee la preferencia guardada recién en el cliente (evita mismatch de
  // hidratación); el efecto de escritura de abajo espera a que esto termine
  // para no pisar el valor leído con el default.
  useEffect(() => {
    const stored = localStorage.getItem(SIDEBAR_COLLAPSED_KEY);
    if (stored === "true") setSidebarCollapsed(true);
    setSidebarHydrated(true);
  }, []);

  useEffect(() => {
    if (!sidebarHydrated) return;
    localStorage.setItem(SIDEBAR_COLLAPSED_KEY, String(sidebarCollapsed));
  }, [sidebarCollapsed, sidebarHydrated]);

  const category = params.get("category") ?? undefined;
  const search = params.get("search") ?? undefined;
  const onSale = params.get("on_sale") === "1";

  // La página arranca en la de la URL (?page=3). Al cambiar de categoría, búsqueda u ofertas
  // se vuelve a la que diga la URL nueva, no a la que quedó de la categoría anterior.
  const paginaUrl = paginaDeUrl(params.get("page"));
  const [page, setPage] = useState(paginaUrl);
  const claveUrl = [category, search, onSale, paginaUrl].join("|");
  const [claveVista, setClaveVista] = useState(claveUrl);
  if (claveUrl !== claveVista) {
    setClaveVista(claveUrl);
    setPage(paginaUrl);
  }

  const queryFilters: ProductFilters = useMemo(
    () => ({
      category,
      search,
      on_sale: onSale || undefined,
      brand: filters.brands[0],
      min_price: filters.minPrice ? Number(filters.minPrice) : undefined,
      max_price: filters.maxPrice ? Number(filters.maxPrice) : undefined,
      sort,
      page,
      per_page: CATALOGO_POR_PAGINA,
    }),
    [category, search, onSale, filters, sort, page]
  );

  // El listado del servidor sirve solo para la vista que leyó: sin filtros ni otro orden. Se
  // marca como viejo (updatedAt 0): igual se vuelve a pedir al montar, con stock y precio al día.
  const sinFiltros = !search && sort === "recommended" && !filters.brands.length && !filters.minPrice && !filters.maxPrice;
  const datosIniciales =
    sinFiltros && inicial?.clave === claveCatalogo({ category, onSale, page }) ? inicial.datos : undefined;

  const { data, isLoading } = useQuery({
    queryKey: ["catalog", queryFilters],
    queryFn: () => getProducts(queryFilters),
    staleTime: 30000,
    refetchOnMount: true,
    refetchOnWindowFocus: true,
    ...(datosIniciales ? { initialData: datosIniciales, initialDataUpdatedAt: 0 } : {}),
  });

  const { data: brands } = useQuery({ queryKey: ["brands"], queryFn: getBrands });

  const products = data?.data ?? [];
  const meta = data?.meta;

  const clearFilters = () => {
    setFilters(emptyFilters);
    setPage(1);
    router.push("/catalog");
  };

  const handleFiltersChange = (f: CatalogFilterState) => {
    setFilters(f);
    setPage(1);
  };

  return (
    <div className="mx-auto flex max-w-7xl flex-col gap-8 px-4 pb-16 pt-24 sm:px-6 lg:flex-row lg:items-start">
      {/* Sidebar de filtros — solo desktop, colapsable. En mobile se accede
          vía el botón "Filtros" + Drawer más abajo. */}
      <div
        className={cn(
          "hidden shrink-0 transition-all duration-300 lg:block",
          sidebarCollapsed ? "lg:w-12" : "lg:w-[220px]"
        )}
      >
        <button
          onClick={() => setSidebarCollapsed((v) => !v)}
          className={cn(
            "mb-4 flex w-full items-center rounded-lg border border-white/10 bg-white/5 p-2.5 text-brand-muted transition hover:border-brand-red/40 hover:text-brand-white",
            sidebarCollapsed ? "justify-center" : "justify-between px-3"
          )}
          aria-label={sidebarCollapsed ? t("expand_filters") : t("collapse_filters")}
          aria-expanded={!sidebarCollapsed}
        >
          {!sidebarCollapsed && <span className="text-sm font-semibold text-brand-white">{t("filters")}</span>}
          <ChevronLeft
            size={18}
            className={cn("shrink-0 transition-transform duration-300", sidebarCollapsed && "rotate-180")}
          />
        </button>

        {!sidebarCollapsed && (
          <CatalogFilters
            brands={brands ?? []}
            value={filters}
            onChange={handleFiltersChange}
            onClear={clearFilters}
          />
        )}
      </div>

      <div className="flex-1">
        <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="text-2xl font-bold text-brand-white">
              {search
                ? t("results_for", { search })
                : (category && nombresCategorias[category]) || t("title")}
            </h1>
            <p className="text-sm text-brand-muted">
              {meta?.total ?? 0} {t("products")}
            </p>
          </div>

          <div className="flex items-center gap-3">
            <button
              onClick={() => setMobileFiltersOpen(true)}
              className="flex items-center gap-2 rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm font-semibold text-brand-white transition hover:border-brand-red/40 lg:hidden"
            >
              <Filter size={16} /> {t("filters")}
            </button>

            <select
              value={sort}
              onChange={(e) => setSort(e.target.value as ProductFilters["sort"])}
              className="input-brand w-auto px-3 py-2 text-sm"
            >
              <option value="recommended">{t("recommended")}</option>
              <option value="newest">{t("newest")}</option>
              <option value="price_asc">{t("price_asc")}</option>
              <option value="price_desc">{t("price_desc")}</option>
              <option value="name_asc">{t("name_az")}</option>
              <option value="popular">{t("popular")}</option>
            </select>

            <div className="flex rounded-lg border border-white/10">
              <button
                onClick={() => setView("grid")}
                className={`p-2 ${view === "grid" ? "text-brand-red" : "text-brand-muted"}`}
                aria-label={t("grid_view")}
              >
                <LayoutGrid size={18} />
              </button>
              <button
                onClick={() => setView("list")}
                className={`p-2 ${view === "list" ? "text-brand-red" : "text-brand-muted"}`}
                aria-label={t("list_view")}
              >
                <List size={18} />
              </button>
            </div>
          </div>
        </div>

        {onSale && <Promo1212Strip />}
        {category === "10" && <PistaPartsLink className="mb-6" />}
        <ProductGrid products={products} loading={isLoading} animar={!datosIniciales} />

        {meta && meta.last_page > 1 && (
          <nav aria-label={t("pagination")} data-sin-progreso className="mt-10 flex flex-wrap justify-center gap-2">
            {/* Enlaces reales para que Google llegue a todos los productos; el clic normal
                cambia de página sin recargar y conserva los filtros elegidos. */}
            {Array.from({ length: meta.last_page }).map((_, i) => (
              <Link
                key={i}
                href={hrefCatalogo({ category, onSale, page: i + 1 }, search)}
                prefetch={false}
                aria-current={meta.current_page === i + 1 ? "page" : undefined}
                onClick={(e) => {
                  if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                  e.preventDefault();
                  setPage(i + 1);
                }}
                className={`flex h-9 w-9 items-center justify-center rounded-lg text-sm font-semibold transition ${
                  meta.current_page === i + 1
                    ? "bg-brand-red text-white"
                    : "border border-white/10 text-brand-muted hover:text-brand-white"
                }`}
              >
                {i + 1}
              </Link>
            ))}
          </nav>
        )}
      </div>

      <Drawer
        open={mobileFiltersOpen}
        onClose={() => setMobileFiltersOpen(false)}
        title={t("filters")}
        footer={
          <Button variant="primary" className="w-full" onClick={() => setMobileFiltersOpen(false)}>
            {t("apply_filters")}
          </Button>
        }
      >
        <CatalogFilters brands={brands ?? []} value={filters} onChange={handleFiltersChange} onClear={clearFilters} />
      </Drawer>
    </div>
  );
}
