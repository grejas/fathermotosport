<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->resource->traducido('title'),
            'slug' => $this->slug,
            'excerpt' => $this->resource->traducido('excerpt'),
            'content' => $this->resource->traducido('content'),
            // Título y descripción para Google en este idioma, si se escribieron a mano (o null).
            'seo_title' => $this->resource->seo('seo_title'),
            'seo_description' => $this->resource->seo('seo_description'),
            // true: el texto ya viene escrito en el idioma pedido; la web no lo pasa por Google.
            'translated' => $this->resource->tieneTraduccion(),
            'cover_image' => Post::publicUrl($this->cover_image),
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => $this->author->full_name,
            ]),
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
        ];
    }
}
