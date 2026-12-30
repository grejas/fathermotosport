<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pedido de Gerson (30-dic-2026): publicar "Bear Divinity Pullover Hoodie" (tallas M a XL)
 * con la foto enviada y el video de presentación, copiando de la plantilla (Arcángel 10)
 * categoría, marca, precio, costo y demás. Solo cambia nombre, color, SKU, tallas y galería.
 * Idempotente: si el slug ya existe, no hace nada.
 */
class CrearBearDivinity extends Command
{
    protected $signature = 'products:crear-bear-divinity
                            {--apply : Aplica los cambios (sin este flag solo muestra qué haría)}
                            {--stock=3 : Stock por talla}
                            {--template=sudadera-con-capucha-divinity-arcangel-10 : Slug del producto plantilla}';

    protected $description = 'Crea el producto Bear Divinity Pullover Hoodie (M-XL) con foto y video.';

    private const NOMBRE = 'Bear Divinity Pullover Hoodie';

    private const COLOR = 'Negro, rojo y azul';

    private const TALLAS = ['M', 'L', 'XL'];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $slug = Str::slug(self::NOMBRE);
        $this->info($apply ? 'Modo APPLY.' : 'Modo DRY-RUN.');

        $plantilla = Product::with('variants')->where('slug', $this->option('template'))->first();
        if (! $plantilla) {
            $this->error('No encontré la plantilla.');

            return self::FAILURE;
        }
        $this->line("Plantilla: {$plantilla->name} · precio {$plantilla->price} · costo ".($plantilla->cost ?? '—').' · tallas '
            .$plantilla->variants->map(fn ($v) => "{$v->size}:{$v->stock}")->implode(' '));
        $this->line('Traducciones plantilla: '.json_encode($plantilla->translations, JSON_UNESCAPED_UNICODE));
        $this->line('Descripción plantilla: '.Str::limit((string) $plantilla->description, 300));

        if (Product::withTrashed()->where('slug', $slug)->exists()) {
            $this->warn("YA EXISTE $slug: no se hace nada.");

            return self::SUCCESS;
        }
        if (! $apply) {
            $prev = is_array($plantilla->translations) ? $this->reemplazarEnArbol($plantilla, $plantilla->translations) : [];
            foreach (['en', 'pt'] as $l) {
                $this->line("PREV $l: ".($prev[$l]['name'] ?? '—').' | '.($prev[$l]['color'] ?? '—').' | '.Str::limit(strip_tags((string) ($prev[$l]['description'] ?? '')), 500));
            }
            $this->line('PREV es: '.Str::limit(strip_tags($this->reemplazar($plantilla, (string) $plantilla->description)), 500));
            $this->info("Se crearía $slug con tallas ".implode('/', self::TALLAS).' stock '.$this->option('stock').'.');

            return self::SUCCESS;
        }

        $stock = (int) $this->option('stock');
        $producto = DB::transaction(function () use ($plantilla, $slug, $stock) {
            $p = $plantilla->replicate(['sku', 'slug', 'name', 'color', 'description', 'translations', 'spin_url']);
            $p->name = self::NOMBRE;
            $p->slug = $slug;
            $p->color = self::COLOR;
            $p->sku = $this->skuUnico();
            $p->description = $this->reemplazar($plantilla, (string) $plantilla->description);
            $trad = $plantilla->translations;
            if (is_array($trad)) {
                $trad = $this->reemplazarEnArbol($plantilla, $trad);
            }
            $p->translations = $trad;
            $p->save();

            $molde = $plantilla->variants->first();
            foreach (self::TALLAS as $t) {
                $p->variants()->create([
                    'size' => $t,
                    'finish' => $molde?->finish,
                    'sku' => ProductVariant::skuFor($p->sku, $t),
                    'stock' => $stock,
                    'is_active' => true,
                ]);
            }

            $disco = Storage::disk('public');
            $disco->put($f = 'products/'.uniqid().'_bear_divinity_1.jpg', file_get_contents(database_path('seed-assets/bear-divinity/1.jpg')));
            $disco->put('products/videos/bear-divinity.mp4', file_get_contents(database_path('seed-assets/videos/bear-divinity.mp4')));
            $disco->put('products/videos/bear-divinity-poster.jpg', file_get_contents(database_path('seed-assets/videos/bear-divinity-poster.jpg')));

            // Video primero, foto principal después (la portada del catálogo sigue siendo la foto).
            $p->images()->create([
                'url' => 'products/videos/bear-divinity.mp4',
                'poster_url' => 'products/videos/bear-divinity-poster.jpg',
                'sort_order' => 0,
                'is_primary' => false,
                'with_sound' => false,
            ]);
            $p->images()->create(['url' => $f, 'sort_order' => 1, 'is_primary' => true]);

            return $p;
        });

        $this->info("Creado: {$producto->slug} (SKU {$producto->sku}).");

        return self::SUCCESS;
    }

    private function nombreBase(Product $plantilla): array
    {
        $completo = $plantilla->name;
        $corto = Str::after($completo, 'Sudadera con Capucha ');

        return array_values(array_unique(array_filter([$completo, $corto])));
    }

    private const COLORES = [
        'es' => ['Negro, rojo y azul', ['negro y blanco', 'blanco y negro', 'blanco y negro']],
        'en' => ['black, red and blue', ['black and white', 'white and black']],
        'pt' => ['preto, vermelho e azul', ['preto e branco', 'branco e preto']],
    ];

    private function reemplazar(Product $plantilla, string $texto, string $loc = 'es'): string
    {
        [$color, $viejos] = self::COLORES[$loc] ?? self::COLORES['es'];
        $nombres = $this->nombreBase($plantilla);
        // "X Hoodie" -> el nombre ya termina en Hoodie: se evita "Hoodie Hoodie".
        foreach ($nombres as $n) {
            $texto = str_ireplace($n.' Hoodie', self::NOMBRE, $texto);
        }
        $texto = str_ireplace($nombres, self::NOMBRE, $texto);
        $texto = str_ireplace(array_filter([$plantilla->color]), 'Negro, rojo y azul', $texto);

        return str_ireplace($viejos, $color, $texto);
    }

    private function reemplazarEnArbol(Product $plantilla, array $arbol, string $loc = 'es'): array
    {
        foreach ($arbol as $k => $v) {
            $l = in_array($k, ['en', 'pt', 'es'], true) ? $k : $loc;
            $arbol[$k] = is_array($v) ? $this->reemplazarEnArbol($plantilla, $v, $l) : (is_string($v) ? $this->reemplazar($plantilla, $v, $loc) : $v);
        }

        return $arbol;
    }

    private function skuUnico(): string
    {
        do {
            $sku = 'FMS-BEARDIVINITY-'.Str::upper(Str::random(6));
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }
}
