<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'translations',
        'cover_image',
        'author_id',
        'status',
        'published_at',
    ];

    /** Campos con traducción escrita a mano en `translations[idioma][campo]`. */
    public const CAMPOS_TRADUCIBLES = ['title', 'excerpt', 'content'];

    protected $casts = [
        'published_at' => 'datetime',
        'translations' => 'array',
    ];

    protected static function booted(): void
    {
        // Autogenera el slug desde el título si no viene definido, garantizando
        // unicidad (igual criterio que el SKU autogenerado de Product).
        static::creating(function (Post $post) {
            if (blank($post->slug)) {
                $post->slug = static::generarSlugUnico($post->title);
            }
        });
    }

    protected static function generarSlugUnico(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $intento = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$intento}";
            $intento++;
        }

        return $slug;
    }

    // Relaciones
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // Scopes
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * Convierte una ruta relativa del disco público en URL absoluta.
     * Idempotente: si ya es una URL (http) la devuelve sin cambios.
     */
    public static function publicUrl(?string $path): ?string
    {
        if (empty($path)) {
            return $path;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.ltrim($path, '/'));
    }

    /**
     * Un campo en el idioma pedido: la traducción guardada si existe y no está vacía,
     * si no el valor en español (igual que Product::traducido).
     */
    public function traducido(string $campo, ?string $idioma = null): mixed
    {
        $idioma ??= app()->getLocale();
        $original = $this->getAttribute($campo);
        if ($idioma === 'es' || ! in_array($campo, self::CAMPOS_TRADUCIBLES, true)) {
            return $original;
        }
        $valor = $this->translations[$idioma][$campo] ?? null;

        return ($valor === null || $valor === '') ? $original : $valor;
    }

    /**
     * Título y descripción para Google (`translations[idioma][seo_title|seo_description]`),
     * escritos a mano por idioma, el español incluido. Sin valor: null, y la web usa el título
     * y el resumen del artículo.
     */
    public function seo(string $campo, ?string $idioma = null): ?string
    {
        $idioma ??= app()->getLocale();
        $valor = $this->translations[$idioma][$campo] ?? null;

        return is_string($valor) && trim($valor) !== '' ? $valor : null;
    }

    /** Si el artículo tiene título y contenido escritos en ese idioma (o es español). */
    public function tieneTraduccion(?string $idioma = null): bool
    {
        $idioma ??= app()->getLocale();

        return $idioma === 'es'
            || (! empty($this->translations[$idioma]['title']) && ! empty($this->translations[$idioma]['content']));
    }
}
