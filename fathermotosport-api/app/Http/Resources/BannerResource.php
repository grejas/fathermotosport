<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use App\Support\UrlPublica;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class BannerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $esVideo = $this->media_type === 'video';

        return [
            'id' => $this->id,
            // Opcionales: solo los usa "Debajo de categorías" (el hero tiene textos fijos).
            'title' => filled($this->title) ? $this->title : null,
            'subtitle' => filled($this->subtitle) ? $this->subtitle : null,
            // La DB guarda la ruta relativa (banners/xxx.png); el frontend
            // necesita la URL pública absoluta. Se reutiliza el mismo helper
            // que las imágenes de producto para mantener una sola convención.
            'image_url' => ProductImage::publicUrl($this->image_url),
            'link_url' => $this->link_url,
            'button_text' => $this->button_text,
            'position' => $this->position,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            // Video subido desde el panel. URLs absolutas, en https y codificadas: van
            // directo a un <video>, y un nombre con espacios no puede romperlo.
            'media_type' => $esVideo ? 'video' : 'image',
            'video_url' => $esVideo ? UrlPublica::deStorage($this->video_path) : null,
            'video_mobile_url' => $esVideo ? UrlPublica::deStorage($this->video_mobile_path) : null,
            'poster_url' => $esVideo ? UrlPublica::deStorage($this->poster_path) : null,
            'video_with_sound' => $esVideo && (bool) $this->video_with_sound,
            // Adelanto liviano del modo VSL (primeros segundos, sin audio), si existe junto
            // al video: «banners/videos/x.mp4» → «banners/videos/x-adelanto.mp4». La web
            // repite este clip y pide el video entero recién al tocar «con sonido».
            'video_preview_url' => $esVideo ? self::adelanto($this->video_path) : null,
            'video_mobile_preview_url' => $esVideo ? self::adelanto($this->video_mobile_path) : null,
        ];
    }

    private static function adelanto(?string $ruta): ?string
    {
        if (! filled($ruta) || ! str_ends_with(strtolower($ruta), '.mp4')) {
            return null;
        }
        $clip = substr($ruta, 0, -4).'-adelanto.mp4';

        return Storage::disk('public')->exists($clip) ? UrlPublica::deStorage($clip) : null;
    }
}
