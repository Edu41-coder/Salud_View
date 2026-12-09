<x-layouts.app titulo="Validar cita con QR">
    <x-encabezado titulo="Validar cita con QR" subtitulo="Escanea el QR con el lector o la cámara, o escribe el código corto (XXXX-XXXX).">
        <x-boton :href="route('citas.ventanilla.index')" variante="secundario">← Ventanilla</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <div class="grid gap-6 lg:grid-cols-2" x-data="lectorQrCamara(@js(\Illuminate\Support\Facades\Vite::asset('modulos/Citas/resources/js/lector-qr.js')))">
        <form x-ref="formulario" method="POST" action="{{ route('citas.qr.validar') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <div>
                <label for="codigo" class="block text-sm font-medium text-slate-700">QR o código corto</label>
                {{-- El lector USB funciona como un teclado: escribe el contenido del QR y pulsa Enter. --}}
                <input id="codigo" x-ref="codigo" name="codigo" autofocus autocomplete="off" required maxlength="200"
                       placeholder="Escanea ahora o escribe ABCD-1234"
                       class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-3 font-mono text-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="flex gap-2">
                <x-boton>Validar</x-boton>
                <button type="button" @click="activa ? detener() : iniciar()"
                        class="inline-flex items-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50"
                        x-text="activa ? 'Cerrar cámara' : 'Usar cámara'">Usar cámara</button>
            </div>
            <p x-show="error" x-cloak x-text="error" class="text-sm text-red-700"></p>
            <p class="text-xs text-slate-500">
                La validación no necesita internet: la firma del QR se comprueba con la clave de este centro.
            </p>
        </form>

        <div x-show="activa" x-cloak class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
            <div id="camara-qr"></div>
        </div>
    </div>

    <script>
        function lectorQrCamara(urlModulo) {
            return {
                activa: false, error: '', lector: null,

                async iniciar() {
                    this.error = '';
                    if (! window.isSecureContext) {
                        this.error = 'El navegador solo permite la cámara en el mismo equipo del servidor (localhost) o con https. Usa el lector USB o el código corto.';
                        return;
                    }
                    try {
                        await import(urlModulo);
                        this.lector = window.SaludLectorQr.crear('camara-qr');
                        this.activa = true;
                        await this.lector.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, texto => {
                            this.detener();
                            this.$refs.codigo.value = texto;
                            this.$refs.formulario.submit();
                        }, () => {});
                    } catch (e) {
                        this.activa = false;
                        this.error = 'No se pudo abrir la cámara (' + e + ').';
                    }
                },

                async detener() {
                    if (this.lector && this.activa) {
                        try { await this.lector.stop(); } catch (e) {}
                    }
                    this.activa = false;
                },
            };
        }
    </script>
</x-layouts.app>
