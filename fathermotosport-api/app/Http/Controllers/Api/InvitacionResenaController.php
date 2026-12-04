<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Models\ReviewInvitation;
use App\Support\FotoDeResena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reseña desde el enlace que el equipo manda por WhatsApp (fathermotosport.com/r/{token})
 * a quien compró fuera de la web. Sin cuenta; un enlace, una reseña. Queda pendiente de
 * aprobación, como todas.
 */
class InvitacionResenaController extends Controller
{
    public function show(string $token): JsonResponse
    {
        $inv = $this->buscar($token);

        return response()->json([
            'data' => [
                'first_name' => $inv->primerNombre(),
                'status' => $inv->estado(),
                'product' => [
                    'id' => $inv->product->id,
                    'name' => $inv->product->traducido('name'),
                    'slug' => $inv->product->slug,
                    'image' => $inv->product->primary_image,
                ],
            ],
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
            ...FotoDeResena::reglas(),
        ]);

        $guardadas = [];
        try {
            $review = DB::transaction(function () use ($request, $token, $data, &$guardadas) {
                // Bloqueo de la fila: dos envíos a la vez no generan dos reseñas.
                $inv = ReviewInvitation::query()->where('token', $token)->lockForUpdate()->first();
                abort_if($inv === null, 404, 'Enlace no válido.');
                if (! $inv->vigente()) {
                    abort(response()->json([
                        'message' => $inv->used_at ? 'Ya usaste este enlace.' : 'Este enlace venció.',
                        'code' => $inv->used_at ? 'already_reviewed' : 'expired',
                    ], 422));
                }

                $review = Review::create([
                    'review_invitation_id' => $inv->id,
                    'author_name' => $inv->autor(),
                    'author_country' => $inv->customer_country,
                    'product_id' => $inv->product_id,
                    'rating' => $data['rating'],
                    'title' => $data['title'] ?? null,
                    'comment' => $data['comment'] ?? null,
                    'is_approved' => false,
                    // Invitación con cupón por opinar: la reseña lo muestra (FTC/DMCC).
                    'incentivized' => (bool) $inv->incentivized,
                ]);

                foreach (array_values($request->file('photos', [])) as $orden => $archivo) {
                    $foto = FotoDeResena::guardarPendiente($archivo, "photos.{$orden}");
                    $guardadas[] = $foto;
                    $review->images()->create([...$foto, 'sort_order' => $orden, 'status' => ReviewImage::PENDIENTE]);
                }

                $inv->forceFill(['used_at' => now()])->save();

                return $review;
            });
        } catch (\Throwable $e) {
            FotoDeResena::borrarPendientes($guardadas);

            throw $e;
        }

        return (new ReviewResource($review))->response()->setStatusCode(201);
    }

    private function buscar(string $token): ReviewInvitation
    {
        $inv = ReviewInvitation::query()->with('product')->where('token', $token)->first();
        abort_if($inv === null || $inv->product === null, 404, 'Enlace no válido.');

        return $inv;
    }
}
