<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewInvitationResource\Pages;
use App\Models\Product;
use App\Models\ReviewInvitation;
use App\Support\PaisesDatos;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Pedir reseñas por WhatsApp a quien compró fuera de la web: el equipo elige el producto
 * y el cliente, y el panel arma el enlace único y el mensaje listo para enviar.
 * Solo para clientes que de verdad compraron ese producto: la reseña sale como compra
 * verificada.
 */
class ReviewInvitationResource extends Resource
{
    protected static ?string $model = ReviewInvitation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    protected static ?string $navigationGroup = 'Clientes';

    protected static ?string $navigationLabel = 'Pedir reseñas (WhatsApp)';

    protected static ?string $modelLabel = 'pedido de reseña';

    protected static ?string $pluralModelLabel = 'Pedidos de reseña por WhatsApp';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isStaff();
    }

    /** Productos activos; los que no tienen reseñas aprobadas, primero y marcados. */
    public static function opcionesDeProducto(): array
    {
        return Product::query()
            ->where('is_active', true)
            ->withCount(['reviews as aprobadas_count' => fn ($q) => $q->where('is_approved', true)])
            ->orderBy('name')
            ->get(['id', 'name'])
            ->sortBy(fn (Product $p) => $p->aprobadas_count > 0 ? 1 : 0)
            ->mapWithKeys(fn (Product $p) => [
                $p->id => $p->name.($p->aprobadas_count > 0 ? " · {$p->aprobadas_count} reseñas" : ' · sin reseñas'),
            ])
            ->all();
    }

    public static function opcionesDePais(): array
    {
        return collect(PaisesDatos::PAISES)
            ->map(fn (array $datos) => $datos[1][1] ?? $datos[1][0])
            ->sort()
            ->all();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('aviso')
                ->hiddenLabel()
                ->content(new HtmlString('Solo para clientes que <b>compraron este producto</b> (por WhatsApp, TikTok o en persona). '
                    .'La reseña se publica como <b>compra verificada</b> y queda pendiente hasta que la apruebes en <b>Reseñas</b>.'))
                ->columnSpanFull(),
            Forms\Components\Select::make('product_id')
                ->label('Producto que compró')
                ->options(fn () => static::opcionesDeProducto())
                ->searchable()
                ->required()
                ->columnSpanFull(),
            Forms\Components\TextInput::make('customer_name')
                ->label('Nombre y apellido del cliente')
                ->helperText('En la reseña sale como "Juan P.".')
                ->required()
                ->maxLength(60),
            Forms\Components\TextInput::make('customer_phone')
                ->label('WhatsApp del cliente')
                ->helperText('Opcional. Con o sin código de país.')
                ->tel()
                ->maxLength(30),
            Forms\Components\Select::make('customer_country')
                ->label('País')
                ->options(fn () => static::opcionesDePais())
                ->searchable()
                ->live()
                ->afterStateUpdated(fn (?string $state, Forms\Set $set) => $set('locale', match ($state) {
                    'BR', 'PT' => 'pt',
                    'US', 'CA', 'GB', 'IE', 'AU', 'NZ' => 'en',
                    default => 'es',
                })),
            Forms\Components\Select::make('locale')
                ->label('Idioma del mensaje')
                ->options(['es' => 'Español', 'pt' => 'Portugués', 'en' => 'Inglés'])
                ->default('es')
                ->required()
                ->selectablePlaceholder(false),
            Forms\Components\Select::make('channel')
                ->label('Dónde compró')
                ->options(ReviewInvitation::CANALES)
                ->default('whatsapp')
                ->required()
                ->selectablePlaceholder(false),
            Forms\Components\Toggle::make('incentivized')
                ->label('Con cupón de $5 por opinar')
                ->helperText('Márcalo si a este cliente le ofreciste un cupón por dejar su reseña: la web mostrará "Recibió un cupón de $5 por opinar" (obligatorio en EE. UU. y Reino Unido). El cupón se da por cualquier reseña honesta, buena o mala.')
                ->default(false)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('note')
                ->label('Nota interna')
                ->helperText('Opcional: nº de pedido, fecha, vendedor…')
                ->maxLength(255),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.name')->label('Producto')->searchable()->wrap()->limit(50),
                Tables\Columns\TextColumn::make('customer_name')->label('Cliente')->searchable()
                    ->description(fn (ReviewInvitation $r) => $r->customer_phone),
                Tables\Columns\TextColumn::make('estado')->label('Estado')->badge()
                    ->state(fn (ReviewInvitation $r) => $r->estado())
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'usada' => 'Reseñó', 'vencida' => 'Vencido', default => 'Esperando',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'usada' => 'success', 'vencida' => 'gray', default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('link')->label('Enlace')
                    ->state(fn (ReviewInvitation $r) => $r->link())
                    ->copyable()->copyMessage('Enlace copiado')
                    ->limit(36)->color('gray'),
                Tables\Columns\TextColumn::make('channel')->label('Canal')
                    ->formatStateUsing(fn (string $state) => ReviewInvitation::CANALES[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('creator.full_name')->label('Creó')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('Creado')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(['pendiente' => 'Esperando', 'usada' => 'Reseñó', 'vencida' => 'Vencido'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'usada' => $query->whereNotNull('used_at'),
                        'vencida' => $query->whereNull('used_at')->where('expires_at', '<=', now()),
                        'pendiente' => $query->whereNull('used_at')->where('expires_at', '>', now()),
                        default => $query,
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')
                    ->label('Enviar por WhatsApp')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->url(fn (ReviewInvitation $r) => $r->enlaceWhatsapp(), shouldOpenInNewTab: true)
                    ->visible(fn (ReviewInvitation $r) => $r->vigente()),
                Tables\Actions\Action::make('mensaje')
                    ->label('Ver mensaje')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->modalHeading('Mensaje para el cliente')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar')
                    ->modalContent(fn (ReviewInvitation $r) => new HtmlString(
                        '<p class="text-sm text-gray-500 mb-2">Cópialo si lo vas a mandar por otro medio (TikTok, Instagram…).</p>'
                        .'<textarea readonly rows="9" onclick="this.select()" class="w-full rounded-lg border-gray-300 text-sm dark:bg-gray-900 dark:border-gray-700">'
                        .e($r->mensaje()).'</textarea>'
                    )),
                Tables\Actions\DeleteAction::make()->visible(fn (ReviewInvitation $r) => $r->used_at === null),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Todavía no pediste reseñas')
            ->emptyStateDescription('Toca "Nuevo pedido de reseña", elige el producto y el cliente, y envíale el enlace por WhatsApp.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageReviewInvitations::route('/'),
        ];
    }
}
