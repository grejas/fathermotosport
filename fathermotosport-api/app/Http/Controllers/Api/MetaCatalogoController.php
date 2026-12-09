<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lista de productos para Meta Commerce Manager (catálogo de Facebook, Instagram y
 * WhatsApp Business), en el CSV que Meta lee por "programación de feed".
 *
 * Una fila por producto activo con al menos una foto:
 *   - id = UUID del producto, el mismo content_id que mandan el Pixel y la API de
 *     Conversiones (lib/analytics/events.ts, MetaConversions): así Meta une ventas y catálogo.
 *   - precio de lista en price y, si hay descuento, el precio final en sale_price
 *     (el mismo que cobra el checkout, PrecioFinal).
 *   - availability según el stock de las variantes activas.
 *   - fotos: la principal en image_link y las demás en additional_image_link (sin
 *     videos ni GIF, que el catálogo no acepta ahí).
 *
 * Nada se inventa: todo sale de la base. config('services.meta_catalogo') permite dejar
 * fuera marcas enteras (META_CATALOGO_EXCLUIR_MARCAS).
 */
class MetaCatalogoController extends Controller
{
    /** Columnas en el orden en que se escriben; los nombres son los que espera Meta. */
    public const COLUMNAS = [
        'id', 'title', 'description', 'availability', 'condition', 'price', 'sale_price',
        'link', 'image_link', 'additional_image_link', 'brand', 'product_type', 'inventory',
    ];

    /** Meta admite hasta 20 fotos adicionales; WhatsApp muestra 10 en total. */
    private const MAX_FOTOS_ADICIONALES = 9;

    private const MAX_DESCRIPCION = 5000;

    private const CACHE_CLAVE = 'feeds.meta_catalogo.csv';

    private const CACHE_SEGUNDOS = 600;

    public function csv(): Response
    {
        $csv = Cache::remember(self::CACHE_CLAVE, self::CACHE_SEGUNDOS, fn () => $this->generar());

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="fathermotosport-meta.csv"',
            'Cache-Control' => 'public, max-age='.self::CACHE_SEGUNDOS,
        ]);
    }

    public function generar(): string
    {
        $excluidas = collect(config('services.meta_catalogo.excluir_marcas', []))
            ->map(fn ($m) => Str::lower(trim((string) $m)))
            ->filter()
            ->all();

        $salida = fopen('php://temp', 'r+');
        fputcsv($salida, self::COLUMNAS);

        Product::query()
            ->active()
            ->with(['brand', 'category', 'images', 'variants'])
            ->orderBy('name')
            ->chunk(100, function ($productos) use ($salida, $excluidas) {
                foreach ($productos as $producto) {
                    $fila = $this->fila($producto, $excluidas);
                    if ($fila !== null) {
                        fputcsv($salida, array_map(fn ($c) => $fila[$c] ?? '', self::COLUMNAS));
                    }
                }
            });

        rewind($salida);
        $csv = stream_get_contents($salida);
        fclose($salida);

        return $csv;
    }

    /** @param  list<string>  $excluidas  marcas en minúsculas */
    private function fila(Product $producto, array $excluidas): ?array
    {
        $marca = trim((string) $producto->brand?->name);
        if ($marca !== '' && in_array(Str::lower($marca), $excluidas, true)) {
            return null;
        }

        $fotos = $this->fotos($producto);
        if ($fotos === []) {
            return null; // Meta rechaza un producto sin imagen.
        }

        $lista = (float) $producto->price;
        $final = (float) $producto->final_price;
        $titulo = Str::limit(trim(preg_replace('/\s+/u', ' ', $producto->name)), 200, '');

        return [
            'id' => (string) $producto->id,
            'title' => $titulo,
            'description' => $this->descripcion($producto) ?: $titulo,
            'availability' => $producto->is_in_stock ? 'in stock' : 'out of stock',
            'condition' => 'new',
            'price' => self::monto($lista),
            'sale_price' => $final > 0 && $final < $lista ? self::monto($final) : '',
            'link' => $this->enlace($producto),
            'image_link' => $fotos[0],
            'additional_image_link' => implode(',', array_slice($fotos, 1, self::MAX_FOTOS_ADICIONALES)),
            'brand' => $this->marca($marca),
            'product_type' => (string) ($producto->category?->name ?? ''),
            'inventory' => (string) max(0, $producto->total_stock),
        ];
    }

    /**
     * Solo imágenes fijas: primero la principal (la misma que muestran tarjetas y
     * carrito) y después el resto en el orden de la galería.
     *
     * @return list<string>
     */
    private function fotos(Product $producto): array
    {
        $galeria = $producto->images
            ->filter(fn (ProductImage $m) => $m->esImagen() && filled($m->url))
            ->sortBy([['is_primary', 'desc'], ['sort_order', 'asc'], ['id', 'asc']]);

        return $galeria
            ->map(fn (ProductImage $m) => ProductImage::publicUrl($m->url))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Texto plano: la descripción de la web viene en HTML. */
    private function descripcion(Product $producto): string
    {
        $html = $producto->description ?: $producto->short_description;
        if (blank($html)) {
            return '';
        }

        $texto = preg_replace('/<\s*(br|\/p|\/li|\/h\d)\s*\/?>/i', "\n", (string) $html);
        $texto = preg_replace('/<\s*li[^>]*>/i', '• ', $texto);
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace('/[ \t\x{00A0}]+/u', ' ', $texto);
        $texto = preg_replace('/\s*\n\s*/u', "\n", trim($texto));

        return Str::limit($texto, self::MAX_DESCRIPCION, '…');
    }

    /** Ficha del producto en la web, con UTM para saber qué ventas vienen del catálogo. */
    private function enlace(Product $producto): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');

        return $base.'/product/'.rawurlencode($producto->slug).'?'.http_build_query([
            'utm_source' => 'meta',
            'utm_medium' => 'catalogo',
            'utm_campaign' => 'catalogo_meta',
        ]);
    }

    /** "Compatible" no es una marca: esos productos van como genéricos, no como de AGV o Shoei. */
    private function marca(string $marca): string
    {
        $genericas = collect(config('services.meta_catalogo.marcas_genericas', []))
            ->map(fn ($m) => Str::lower(trim((string) $m)));

        if ($marca === '' || $genericas->contains(Str::lower($marca))) {
            return (string) config('services.meta_catalogo.marca_generica', 'Genérico');
        }

        return $marca;
    }

    private static function monto(float $valor): string
    {
        return number_format($valor, 2, '.', '').' USD';
    }
}
