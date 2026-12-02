<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use App\Models\ReviewImage;
use App\Support\CorreosDeVentas;
use App\Support\FotoDeResena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lo que abren los correos de ventas@ sin iniciar sesión, con el token del pedido:
 * - rehacer el carrito de un pedido que no se pagó (recuperación),
 * - reseñar los productos de un pedido pagado (compra verificada),
 * - darse de baja de esos correos (enlace firmado).
 */
class VentasController extends Controller
{
    /** Productos del pedido para volver a cargarlos en el carrito de la web. */
    public function restaurarCarrito(Request $request, Order $order): JsonResponse
    {
        $this->autorizar($request, $order);

        $order->load(['items.variant.product' => fn ($q) => $q->with(['brand', 'category', 'images', 'variants'])]);

        $lineas = $order->items
            ->filter(fn ($item) => $item->variant?->product?->is_active)
            ->map(fn ($item) => [
                'product' => new ProductResource($item->variant->product),
                'variant_id' => $item->variant->id,
                'quantity' => (int) $item->quantity,
                'visor' => $item->visor_color_id ? ['id' => $item->visor_color_id, 'name' => $item->visor_color] : null,
            ])
            ->values();

        return response()->json(['data' => $lineas]);
    }

    /** Productos del pedido que se pueden reseñar y cuáles ya se reseñaron. */
    public function productosParaResenar(Request $request, Order $order): JsonResponse
    {
        $this->autorizar($request, $order, pagado: true);
        $order->load(['items.variant.product']);

        $hechas = Review::query()->where('order_id', $order->id)->pluck('product_id')
            ->merge($order->user_id
                ? Review::query()->where('user_id', $order->user_id)->pluck('product_id')
                : [])
            ->unique()->all();

        $productos = $order->items
            ->filter(fn ($item) => $item->variant?->product !== null)
            ->unique(fn ($item) => $item->variant->product->id)
            ->map(fn ($item) => [
                'id' => $item->variant->product->id,
                'name' => $item->variant->product->name,
                'slug' => $item->variant->product->slug,
                'image' => $item->variant->product->primary_image,
                'reviewed' => in_array($item->variant->product->id, $hechas, true),
            ])
            ->values();

        return response()->json([
            'data' => [
                'order_number' => $order->order_number,
                'first_name' => CorreosDeVentas::nombre($order),
                'products' => $productos,
            ],
        ]);
    }

    /** Reseña desde el enlace del correo: queda pendiente de aprobación, como todas. */
    public function resenar(Request $request, Order $order): JsonResponse
    {
        $this->autorizar($request, $order, pagado: true);

        $data = $request->validate([
            'product_id' => ['required', 'uuid'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
            ...FotoDeResena::reglas(),
        ]);

        $order->load(['items.variant', 'address', 'user']);
        $delPedido = $order->items->contains(fn ($item) => $item->variant?->product_id === $data['product_id']);
        if (! $delPedido) {
            return response()->json(['message' => 'Ese producto no es de este pedido.', 'code' => 'not_in_order'], 422);
        }

        $yaExiste = Review::query()->where('product_id', $data['product_id'])
            ->where(fn ($q) => $q->where('order_id', $order->id)
                ->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id)))
            ->exists();
        if ($yaExiste) {
            return response()->json(['message' => 'Ya reseñaste este producto.', 'code' => 'already_reviewed'], 422);
        }

        $guardadas = [];
        try {
            $review = DB::transaction(function () use ($request, $order, $data, &$guardadas) {
                $review = Review::create([
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'author_name' => $this->autor($order),
                    'author_country' => strtoupper((string) ($order->address?->country ?? $order->country)) ?: null,
                    'product_id' => $data['product_id'],
                    'rating' => $data['rating'],
                    'title' => $data['title'] ?? null,
                    'comment' => $data['comment'] ?? null,
                    'is_approved' => false,
                ]);

                foreach (array_values($request->file('photos', [])) as $orden => $archivo) {
                    $foto = FotoDeResena::guardarPendiente($archivo, "photos.{$orden}");
                    $guardadas[] = $foto;
                    $review->images()->create([...$foto, 'sort_order' => $orden, 'status' => ReviewImage::PENDIENTE]);
                }

                return $review;
            });
        } catch (\Throwable $e) {
            FotoDeResena::borrarPendientes($guardadas);

            throw $e;
        }

        return (new ReviewResource($review->load('user')))->response()->setStatusCode(201);
    }

    /** Baja de los correos de ventas@ (GET muestra la confirmación; POST = un clic). */
    public function baja(Request $request, Order $order)
    {
        CorreosDeVentas::darDeBaja($order);

        if ($request->isMethod('post')) {
            return response()->noContent();
        }

        return response()->view('popup-baja', ['idioma' => $order->idioma(), 'ventas' => true]);
    }

    private function autorizar(Request $request, Order $order, bool $pagado = false): void
    {
        $token = $request->query('t') ?? Order::tokenFromRequest($request);
        if (! $order->isAccessibleBy($request->user('sanctum'), is_string($token) ? $token : null)) {
            abort(403, 'Enlace no válido.');
        }
        if ($pagado && $order->payment_status !== 'paid') {
            abort(403, 'Este pedido no está pagado.');
        }
    }

    /** "Juan P." a partir de la cuenta o de la dirección de envío. */
    private function autor(Order $order): ?string
    {
        $nombre = trim((string) ($order->user?->full_name ?: $order->address?->full_name));
        if ($nombre === '' || $nombre === Order::DATO_PENDIENTE) {
            return null;
        }
        $partes = preg_split('/\s+/', $nombre);
        $inicial = isset($partes[1]) ? ' '.mb_strtoupper(mb_substr($partes[1], 0, 1)).'.' : '';

        return mb_substr($partes[0].$inicial, 0, 60);
    }
}
