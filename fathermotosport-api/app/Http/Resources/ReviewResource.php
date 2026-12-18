<?php

namespace App\Http\Resources;

use App\Models\ReviewImage;
use App\Support\UrlPublica;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'title' => $this->title,
            'comment' => $this->comment,
            'is_approved' => $this->is_approved,
            // Recibió un beneficio (cupón) por opinar: la web lo dice en la reseña.
            'incentivized' => (bool) $this->incentivized,
            // Canal de la compra cuando no fue en la web (p. ej. tiktok_live): la web lo muestra.
            'source' => $this->source,
            // Compra verificada: escrita desde el enlace de un pedido pagado de la web o desde
            // una invitación que el equipo creó para quien lo compró por WhatsApp/TikTok.
            'verified' => $this->order_id !== null || $this->review_invitation_id !== null,
            // Reseña escrita desde el correo por quien compró sin cuenta: el nombre y el
            // país que quedaron guardados en la reseña ("Juan P.").
            'user' => $this->user_id === null
                ? ($this->author_name ? [
                    'id' => null,
                    'name' => $this->author_name,
                    'avatar' => null,
                    'country' => $this->author_country,
                ] : null)
                : $this->whenLoaded('user', fn () => $this->user ? [
                    'id' => $this->user->id,
                    'name' => $this->user->full_name,
                    'avatar' => $this->user->avatar,
                    'country' => $this->user->country,
                ] : null),

            'product' => $this->whenLoaded('product', fn () => [
                'id' => $this->product->id,
                'name' => $this->product->traducido('name'),
                'slug' => $this->product->slug,
            ]),
            // Solo las aprobadas (relación approvedImages); las pendientes no tienen URL pública.
            'images' => $this->whenLoaded('approvedImages', fn () => $this->approvedImages->map(fn (ReviewImage $foto) => [
                'id' => $foto->id,
                'url' => UrlPublica::deStorage($foto->path),
                'thumb_url' => UrlPublica::deStorage($foto->thumb_path),
                'width' => $foto->width,
                'height' => $foto->height,
            ])->values()),
            'created_at' => $this->created_at,
        ];
    }
}
