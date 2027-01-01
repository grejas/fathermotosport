<?php

use App\Http\Controllers\Api\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BajaController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\FlashPromoController;
use App\Http\Controllers\Api\InvitacionResenaController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PerfilPendienteController;
use App\Http\Controllers\Api\PopupLeadController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ShippingController;
use App\Http\Controllers\Api\ShippingReturnsController;
use App\Http\Controllers\Api\StockAlertController;
use App\Http\Controllers\Api\StoreSettingsController;
use App\Http\Controllers\Api\TaxController;
use App\Http\Controllers\Api\UpsellController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VentasController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Controllers\Api\VisorColorController;
use App\Http\Controllers\Api\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Rutas públicas (sin autenticación)
    |--------------------------------------------------------------------------
    */

    // Catálogo
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/featured', [ProductController::class, 'featured']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);

    Route::get('/brands', [BrandController::class, 'index']);

    // Costo de envío según país y peso del pedido
    Route::get('/shipping/calculate', [ShippingController::class, 'calculate']);
    // Sales tax de EE. UU. (Stripe Tax) para el resumen del checkout.
    Route::post('/tax/quote', [TaxController::class, 'quote'])->middleware('throttle:30,1');

    // Banners (home / hero / sidebar / footer)
    Route::get('/banners', [BannerController::class, 'index']);
    Route::get('/banners/{position}', [BannerController::class, 'byPosition']);

    // Colores de visor para cascos
    Route::get('/visor-colors', [VisorColorController::class, 'index']);

    // Promoción flash recurrente (estado de la ventana actual)
    Route::get('/flash-promo', [FlashPromoController::class, 'show']);

    // Textos de envío y devoluciones editables desde el panel (?locale=es|pt|en)
    Route::get('/store/shipping-returns', [ShippingReturnsController::class, 'show']);

    // Contacto y redes de "Configuración de la tienda" (lista cerrada, sin credenciales)
    Route::get('/store/settings', [StoreSettingsController::class, 'show']);

    // Baja de promociones por enlace firmado: GET consulta, POST da de baja (botón de la
    // web y List-Unsubscribe-Post de un clic).
    Route::middleware('throttle:20,1')->group(function () {
        Route::get('/promos/unsubscribe', [BajaController::class, 'estado']);
        Route::post('/promos/unsubscribe', [BajaController::class, 'confirmar']);
    });

    // Blog (artículos publicados)
    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/{slug}', [PostController::class, 'show']);

    // Reseñas (globales, de todos los productos)
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/reviews/summary', [ReviewController::class, 'summary']);

    // Autenticación (rate limiting: 5 intentos por minuto y por IP, contra fuerza bruta)
    Route::middleware('throttle:5,1')->group(function () {
        // Registro en dos pasos: envía un código de 6 dígitos y luego lo verifica.
        Route::post('/auth/send-verification-code', [AuthController::class, 'sendVerificationCode']);
        Route::post('/auth/verify-and-register', [AuthController::class, 'verifyAndRegister']);
        // Cuenta creada desde un pedido de invitado ya pagado. Autoriza el token
        // del pedido (X-Order-Token), no el order_id.
        Route::post('/auth/register-from-order', [AuthController::class, 'registerFromOrder']);
        Route::post('/auth/login', [AuthController::class, 'login']);
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Google OAuth (Socialite). El callback real es /api/v1/auth/google/callback:
    // ese es el URI que debe registrarse en Google Cloud Console y en GOOGLE_REDIRECT_URL.
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle']);
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

    // Carrito (guest por session_id)
    Route::get('/cart', [CartController::class, 'show']);
    // Precio final de hoy de las variantes del carrito de la web (no usa sesión).
    Route::post('/cart/prices', [CartController::class, 'prices'])->middleware('throttle:60,1');
    // Escrituras del carrito: 60 por minuto y por IP (limitador «carrito»).
    Route::middleware('throttle:carrito')->group(function () {
        Route::post('/cart/items', [CartController::class, 'addItem']);
        Route::put('/cart/items/{id}', [CartController::class, 'updateItem']);
        Route::delete('/cart/items/{id}', [CartController::class, 'removeItem']);
        Route::delete('/cart', [CartController::class, 'clear']);
    });

    // Pedidos (guest checkout): 10 por minuto y por IP (limitador «pedidos»).
    Route::middleware('throttle:pedidos')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
        // PayPal Express: pedido creado desde el carrito, sin formulario previo.
        Route::post('/orders/paypal-express', [OrderController::class, 'storeExpress']);
    });
    Route::get('/orders/{id}', [OrderController::class, 'show']);

    // Venta cruzada post-compra. Van antes de nada que capture /orders/{id}/*, y se
    // autorizan con el access_token del pedido, como los pagos.
    Route::get('/orders/{id}/upsell', [UpsellController::class, 'index']);
    // Crea un pedido nuevo (la venta cruzada): mismo límite que los pedidos.
    Route::post('/orders/{id}/upsell', [UpsellController::class, 'store'])->middleware('throttle:pedidos');
    Route::post('/orders/{id}/upsell/dismiss', [UpsellController::class, 'dismiss']);

    // PayPal ACTIVO. Va antes del catch-all de abajo porque Laravel resuelve las rutas
    // por orden de registro: estas dos pasan y el resto de /payments/* sigue bloqueado.
    // El modo (sandbox o live) y las credenciales salen del .env del servidor.
    // throttle: cada petición llama a la API de PayPal.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/payments/paypal/create', [PaymentController::class, 'paypalCreate']);
        // {paypalOrderId} es el id de la orden de PayPal (el ?token= de la URL de retorno),
        // no el id de nuestro pedido.
        Route::post('/payments/paypal/capture/{paypalOrderId}', [PaymentController::class, 'paypalCapture']);

        // Stripe ACTIVO en modo Test. Mismo patrón que PayPal: van antes del catch-all
        // y las credenciales (sk_test_* / pk_test_*) salen del .env del servidor.
        // El webhook (abajo, /webhooks/stripe) también está conectado: necesita
        // STRIPE_WEBHOOK_SECRET o rechaza todo evento con 400.
        Route::post('/payments/stripe/intent', [PaymentController::class, 'stripeIntent']);
        Route::post('/payments/stripe/confirm', [PaymentController::class, 'stripeConfirm']);
        // Venta cruzada en un toque, con la tarjeta del pedido original.
        Route::post('/payments/stripe/saved-card', [PaymentController::class, 'stripeSavedCard']);
        // Id de la configuración "solo tarjeta" (pública: precarga del formulario).
        Route::get('/payments/stripe/config', [PaymentController::class, 'stripeConfig']);
    });

    // Tipo de cambio USD→MXN (el mismo del cobro con tarjeta y OXXO): la web muestra los
    // precios en pesos a los visitantes de México. Público y cacheado 5 minutos.
    Route::get('/fx/mxn', [PaymentController::class, 'tipoDeCambio'])->middleware('throttle:60,1');

    // Mercado Pago México: cobra en MXN con el tipo de cambio del día. Sin Access Token
    // en el .env responde 503 y la web no muestra el botón.
    Route::post('/payments/mercadopago/create', [PaymentController::class, 'mercadopagoCreate'])
        ->middleware('throttle:10,1');

    // Resto de pagos — DESHABILITADOS.
    // Devuelven un 503 limpio dirigiendo al cliente a WhatsApp.
    Route::any('payments/{any}', function () {
        return response()->json([
            'success' => false,
            'message' => 'Pagos no disponibles aún. Contactanos por WhatsApp.',
            'whatsapp' => '+59168736384',
        ], 503);
    })->where('any', '.*');

    // Cupones
    // 20 validaciones por minuto y por IP (limitador «cupones»): frena a quien adivina códigos.
    Route::post('/coupons/validate', [CouponController::class, 'validate'])->middleware('throttle:cupones');

    // «Desistir de una compra» (derecho de desistimiento, art. 11a Directiva 2011/83 / CDC art. 49).
    Route::post('/withdrawals', [WithdrawalController::class, 'store'])->middleware('throttle:5,1');

    // «Avísame cuando esté disponible» en productos agotados.
    Route::post('/products/{slug}/stock-alert', [StockAlertController::class, 'store'])->middleware('throttle:6,1');

    // Popup de la web: email (+ WhatsApp) a cambio de un cupón de 10–25 %.
    // De dónde llega cada visita (una por sesión; la reenvía /api/visit de la web).
    Route::post('/visits', [VisitController::class, 'store'])->middleware('throttle:visits');

    Route::post('/popup/spin', [PopupLeadController::class, 'spin'])->middleware('throttle:20,1');
    Route::post('/popup/lead', [PopupLeadController::class, 'store'])->middleware('throttle:6,1');
    // Correos de ventas@ (recuperación de carrito y pedido de reseña): se abren sin
    // cuenta, con el token del pedido (?t=). La baja va firmada, como la del popup.
    Route::get('/cart/restore/{order}', [VentasController::class, 'restaurarCarrito'])->middleware('throttle:30,1');
    Route::get('/orders/{order}/review-items', [VentasController::class, 'productosParaResenar'])->middleware('throttle:30,1');
    Route::post('/orders/{order}/reviews', [VentasController::class, 'resenar'])->middleware('throttle:10,1');
    // Reseña desde el enlace que el equipo manda por WhatsApp a quien compró fuera de la web.
    Route::get('/review-invitations/{token}', [InvitacionResenaController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{16,40}')->middleware('throttle:30,1');
    Route::post('/review-invitations/{token}', [InvitacionResenaController::class, 'store'])
        ->where('token', '[A-Za-z0-9]{16,40}')->middleware('throttle:10,1');
    Route::match(['get', 'post'], '/ventas/unsubscribe/{order}', [VentasController::class, 'baja'])
        ->middleware(['signed', 'throttle:20,1'])
        ->name('ventas.unsubscribe');

    // Baja de los correos del popup (enlace firmado; GET confirma, POST = un clic de Gmail/Yahoo).
    Route::match(['get', 'post'], '/popup/unsubscribe/{lead}', [PopupLeadController::class, 'unsubscribe'])
        ->middleware(['signed', 'throttle:20,1'])
        ->name('popup.unsubscribe');

    // Webhooks de pasarelas
    Route::post('/webhooks/paypal', [PaymentController::class, 'paypalWebhook']);
    Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook']);
    Route::post('/webhooks/mercadopago', [PaymentController::class, 'mercadopagoWebhook']);

    /*
    |--------------------------------------------------------------------------
    | Rutas autenticadas (Sanctum)
    |--------------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Perfil y cuenta
        Route::get('/user/profile', [UserController::class, 'profile']);
        Route::put('/user/profile', [UserController::class, 'updateProfile']);
        Route::get('/user/orders', [UserController::class, 'orders']);
        Route::get('/user/orders/{id}', [OrderController::class, 'show']);
        Route::get('/user/favorites', [UserController::class, 'favorites']);
        Route::post('/user/favorites/{productId}', [UserController::class, 'toggleFavorite']);
        Route::get('/user/addresses', [UserController::class, 'addresses']);
        Route::post('/user/addresses', [UserController::class, 'storeAddress']);
        Route::delete('/user/addresses/{id}', [UserController::class, 'deleteAddress']);
        Route::get('/user/coupon', [UserController::class, 'myCoupon']);

        // Seguridad de la cuenta
        Route::put('/user/password', [UserController::class, 'changePassword']);
        Route::put('/user/email', [UserController::class, 'changeEmail']);
        Route::post('/user/dismiss-security-reminder', [UserController::class, 'dismissSecurityReminder']);

        // "Completa tus datos" (una vez, sin bloquear compras) y verificación del correo
        // de cuentas existentes. Los códigos: 5 por minuto y por usuario.
        Route::post('/user/complete-profile', [PerfilPendienteController::class, 'completar']);
        Route::post('/user/profile-prompt/dismiss', [PerfilPendienteController::class, 'cerrarVentana']);
        Route::put('/user/locale', [PerfilPendienteController::class, 'idioma']);
        Route::middleware('throttle:5,1')->group(function () {
            Route::post('/user/email/send-code', [PerfilPendienteController::class, 'enviarCodigo']);
            Route::post('/user/email/verify', [PerfilPendienteController::class, 'verificarCodigo']);
        });

        // Carrito autenticado
        Route::post('/cart/merge', [CartController::class, 'merge'])->middleware('throttle:carrito');

        // Reseñas (con fotos: 5 envíos por minuto y por usuario)
        Route::post('/products/{product:slug}/reviews', [ReviewController::class, 'store'])
            ->middleware('throttle:5,1');

        /*
        |----------------------------------------------------------------------
        | Admin o Empleado (role:admin,employee)
        |----------------------------------------------------------------------
        */
        Route::middleware('role:admin,employee')->prefix('admin')->group(function () {
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::put('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
        });

        /*
        |----------------------------------------------------------------------
        | Solo Administrador (role:admin)
        |----------------------------------------------------------------------
        */
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
            Route::get('/dashboard/sales-chart', [DashboardController::class, 'salesChart']);
            Route::get('/dashboard/top-products', [DashboardController::class, 'topProducts']);

            Route::put('/orders/{id}/tracking', [AdminOrderController::class, 'updateTracking']);

            Route::get('/customers', [AdminCustomerController::class, 'index']);

            Route::post('/products', [AdminProductController::class, 'store']);
            Route::put('/products/{product}', [AdminProductController::class, 'update']);
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);
        });
    });
});
