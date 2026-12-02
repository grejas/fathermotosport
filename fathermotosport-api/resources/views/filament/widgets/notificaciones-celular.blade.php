<x-filament-widgets::widget>
    <x-filament::section>
        <div x-data="fmsPushWidget()" x-init="iniciar()" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl" style="background: rgba(232,0,29,.12); color: #E8001D;">
                    <x-filament::icon icon="heroicon-o-bell-alert" class="h-6 w-6" />
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">Notificaciones en este dispositivo</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="mensaje"></p>
                </div>
            </div>

            @if ($configurado)
                <div class="flex shrink-0 gap-2">
                    <x-filament::button x-show="estado === 'listo'" x-cloak x-on:click="activar()" icon="heroicon-m-bell" x-bind:disabled="ocupado">
                        Activar
                    </x-filament::button>
                    <x-filament::button x-show="estado === 'activo'" x-cloak x-on:click="probar()" color="gray" icon="heroicon-m-paper-airplane" x-bind:disabled="ocupado">
                        Probar
                    </x-filament::button>
                    <x-filament::button x-show="estado === 'activo'" x-cloak x-on:click="desactivar()" color="gray" outlined x-bind:disabled="ocupado">
                        Desactivar
                    </x-filament::button>
                </div>
            @endif
        </div>
    </x-filament::section>

    <script>
        function fmsPushWidget() {
            return {
                estado: 'cargando',
                mensaje: 'Revisando…',
                ocupado: false,
                configurado: @js($configurado),

                async iniciar() {
                    const P = window.fmsPush;
                    if (!this.configurado) return this.poner('off', 'Falta configurar las claves del servidor (push:vapid).');
                    if (!P || !P.soportado()) {
                        return P && P.esIOS() && !P.instalada()
                            ? this.poner('ios', 'En iPhone: Compartir → «Agregar a inicio» y abre el panel desde ese ícono.')
                            : this.poner('off', 'Este navegador no admite notificaciones.');
                    }
                    if (Notification.permission === 'denied') {
                        return this.poner('off', 'Están bloqueadas: habilítalas en los ajustes del navegador para este sitio.');
                    }
                    const sub = await P.suscripcion();
                    sub ? this.poner('activo', 'Activadas ✓ Te aviso de pedidos nuevos y pagos.')
                        : this.poner('listo', 'Recibe al instante cada pedido nuevo y cada pago.');
                },

                poner(e, m) { this.estado = e; this.mensaje = m; },

                async activar() {
                    this.ocupado = true;
                    try {
                        await window.fmsPush.activar();
                        this.poner('activo', 'Activadas ✓ Te aviso de pedidos nuevos y pagos.');
                    } catch (e) {
                        const propio = e && e.fms;
                        this.poner(Notification.permission === 'denied' ? 'off' : 'listo',
                            propio ? e.message : 'No se pudo activar en este navegador. Prueba de nuevo o usa Chrome/Safari actualizado.');
                        console.warn('fmsPush', e);
                    }
                    this.ocupado = false;
                },

                async probar() {
                    this.ocupado = true;
                    try {
                        await window.fmsPush.probar();
                        this.mensaje = 'Prueba enviada: debería llegarte en unos segundos.';
                    } catch (e) { this.mensaje = e.message || 'No se pudo enviar la prueba.'; }
                    this.ocupado = false;
                },

                async desactivar() {
                    this.ocupado = true;
                    await window.fmsPush.desactivar();
                    this.poner('listo', 'Desactivadas en este dispositivo.');
                    this.ocupado = false;
                },
            };
        }
    </script>
</x-filament-widgets::widget>
