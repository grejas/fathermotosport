<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Agrega un video (con poster) como primer medio de un producto existente.
 * Uso: products:agregar-video {slug} {video} {poster} [--apply]
 * video/poster = nombres dentro de database/seed-assets/videos/. Idempotente.
 */
class AgregarVideoProducto extends Command
{
    protected $signature = 'products:agregar-video {slug} {video} {poster} {--apply} {--replace}';

    protected $description = 'Agrega un video como primer medio de un producto.';

    public function handle(): int
    {
        $p = Product::where('slug', $this->argument('slug'))->first();
        if (! $p) {
            $this->error('Producto no encontrado.');

            return self::FAILURE;
        }
        $url = 'products/videos/'.$this->argument('video');
        $poster = 'products/videos/'.$this->argument('poster');
        if ($p->images()->where('url', $url)->exists()) {
            if ($this->option('replace') && $this->option('apply')) {
                $disco = Storage::disk('public');
                $disco->put($url, file_get_contents(database_path('seed-assets/videos/'.$this->argument('video'))));
                $disco->put($poster, file_get_contents(database_path('seed-assets/videos/'.$this->argument('poster'))));
                $this->info('Archivos del video reemplazados.');

                return self::SUCCESS;
            }
            $this->info('Ya tiene ese video; nada que hacer.');

            return self::SUCCESS;
        }
        $this->info("Se agregará {$url} a {$p->slug} (".$p->images()->count().' medios actuales).');
        if (! $this->option('apply')) {
            $this->warn('Dry-run: sin cambios.');

            return self::SUCCESS;
        }
        DB::transaction(function () use ($p, $url, $poster) {
            $disco = Storage::disk('public');
            foreach ([$this->argument('video') => $url, $this->argument('poster') => $poster] as $src => $dest) {
                $disco->put($dest, file_get_contents(database_path('seed-assets/videos/'.$src)));
            }
            $p->images()->increment('sort_order');
            $p->images()->create(['url' => $url, 'poster_url' => $poster, 'sort_order' => 0, 'is_primary' => false, 'with_sound' => true]);
        });
        $this->info('Video agregado.');

        return self::SUCCESS;
    }
}
