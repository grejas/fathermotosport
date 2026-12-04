<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use App\Support\Paises;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Invitación a reseñar un producto para quien lo compró fuera de la web (WhatsApp o
 * TikTok). El equipo la crea en el panel solo para clientes que de verdad lo compraron;
 * por eso la reseña sale como compra verificada. Un enlace, una reseña; vence a los
 * DIAS_VIGENCIA días.
 */
class ReviewInvitation extends Model
{
    use HasUuid;

    public const DIAS_VIGENCIA = 60;

    public const CANALES = ['whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok', 'otro' => 'Otro'];

    protected $fillable = [
        'product_id',
        'customer_name',
        'customer_country',
        'customer_phone',
        'channel',
        'incentivized',
        'locale',
        'note',
        'created_by',
        'expires_at',
    ];

    protected $casts = [
        'used_at' => 'datetime',
        'expires_at' => 'datetime',
        'incentivized' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReviewInvitation $inv) {
            $inv->token ??= Str::random(24);
            $inv->expires_at ??= now()->addDays(self::DIAS_VIGENCIA);
            $inv->customer_country = $inv->customer_country ? strtoupper($inv->customer_country) : null;
            $inv->locale = in_array($inv->locale, ['es', 'en', 'pt'], true) ? $inv->locale : 'es';
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function vigente(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }

    public function estado(): string
    {
        return match (true) {
            $this->used_at !== null => 'usada',
            $this->expires_at->isPast() => 'vencida',
            default => 'pendiente',
        };
    }

    /** Enlace corto para mandar: fathermotosport.com/r/{token} (en/pt con su prefijo). */
    public function link(): string
    {
        $base = rtrim((string) config('app.frontend_url'), '/');
        $prefijo = $this->locale === 'es' ? '' : '/'.$this->locale;

        return "{$base}{$prefijo}/r/{$this->token}";
    }

    /** "Juan P." a partir del nombre que cargó el equipo. */
    public function autor(): string
    {
        $partes = preg_split('/\s+/', trim($this->customer_name)) ?: [''];
        $inicial = isset($partes[1]) ? ' '.mb_strtoupper(mb_substr($partes[1], 0, 1)).'.' : '';

        return mb_substr(Str::ucfirst($partes[0]).$inicial, 0, 60);
    }

    public function primerNombre(): string
    {
        return Str::ucfirst(preg_split('/\s+/', trim($this->customer_name))[0] ?? '');
    }

    /** Mensaje listo para WhatsApp, en el idioma del cliente. */
    public function mensaje(): string
    {
        $nombre = $this->primerNombre();
        $producto = $this->product?->name ?? '';
        $link = $this->link();

        return match ($this->locale) {
            'en' => "Hi {$nombre}! This is FatherMotoSport 🏍️ Thank you for trusting us with your {$producto}.\n\n"
                ."Could you rate it? It takes 1 minute, and you can add a photo if you like:\n{$link}\n\n"
                .'Your opinion helps other riders choose well. Thank you!',
            'pt' => "Olá, {$nombre}! Aqui é a FatherMotoSport 🏍️ Obrigado por confiar em nós com o seu {$producto}.\n\n"
                ."Pode avaliá-lo? Leva 1 minuto e, se quiser, você pode adicionar uma foto:\n{$link}\n\n"
                .'Sua opinião ajuda outros motociclistas a escolher bem. Obrigado!',
            default => "¡Hola, {$nombre}! Te escribimos de FatherMotoSport 🏍️ Gracias por confiar en nosotros con tu {$producto}.\n\n"
                ."¿Nos ayudas calificándolo? Toma 1 minuto y, si quieres, puedes sumar una foto:\n{$link}\n\n"
                .'Tu opinión ayuda a otros motociclistas a elegir bien. ¡Gracias!',
        };
    }

    /** wa.me con el mensaje cargado; sin teléfono, WhatsApp pide elegir el chat. */
    public function enlaceWhatsapp(): string
    {
        $tel = Paises::telefonoDesdeDireccion($this->customer_phone, $this->customer_country)
            ?? Paises::telefonoInternacional($this->customer_phone);
        $digitos = preg_replace('/\D/', '', (string) $tel);

        return 'https://wa.me/'.($digitos ?: '').'?text='.rawurlencode($this->mensaje());
    }
}
