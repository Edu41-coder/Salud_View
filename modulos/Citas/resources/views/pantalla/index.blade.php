{{--
    Pantalla de turnos para la TV del pasillo. Consulta el servidor local cada 3 segundos
    (sin WebSockets ni internet). Solo muestra números y consultorios, nunca nombres.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Turnos · {{ $centro->nombre }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-slate-900 text-white antialiased">
<div x-data="pantallaTurnos(@js(route('citas.pantalla.estado')))" x-init="iniciar()" class="flex h-full flex-col">
    <header class="flex items-center justify-between bg-teal-700 px-8 py-4">
        <h1 class="text-3xl font-semibold">{{ $centro->nombre }}</h1>
        <div class="flex items-center gap-6">
            <span x-show="! conectado" x-cloak class="rounded bg-red-600 px-3 py-1 text-lg">Sin conexión con el servidor</span>
            <button x-show="! sonido" @click="activarSonido()" class="rounded bg-white/20 px-4 py-2 text-lg hover:bg-white/30">🔊 Activar sonido</button>
            <span class="font-mono text-4xl" x-text="hora"></span>
        </div>
    </header>

    <main class="grid flex-1 grid-cols-3 gap-6 p-8">
        <section class="col-span-2 flex flex-col">
            <p class="mb-4 text-2xl uppercase tracking-widest text-teal-300">Llamando</p>
            <template x-if="llamados.length === 0">
                <p class="text-3xl text-slate-400">Espere a que su número aparezca aquí.</p>
            </template>
            <template x-if="llamados.length > 0">
                <div class="rounded-2xl bg-white p-10 text-center text-slate-900" :class="destello && 'animate-pulse'">
                    <p class="font-mono text-[10rem] font-bold leading-none text-teal-700" x-text="llamados[0].numero"></p>
                    <p class="mt-6 text-6xl font-semibold" x-text="llamados[0].consultorio"></p>
                    <p class="mt-2 text-3xl text-slate-500" x-text="llamados[0].servicio"></p>
                </div>
            </template>
        </section>

        <section class="flex flex-col gap-6">
            <div>
                <p class="mb-3 text-xl uppercase tracking-widest text-teal-300">Anteriores</p>
                <ul class="space-y-2">
                    <template x-for="turno in llamados.slice(1)" :key="turno.clave">
                        <li class="flex justify-between rounded-lg bg-slate-800 px-5 py-3 text-3xl">
                            <span class="font-mono font-bold" x-text="turno.numero"></span>
                            <span x-text="turno.consultorio"></span>
                        </li>
                    </template>
                </ul>
            </div>
            <div>
                <p class="mb-3 text-xl uppercase tracking-widest text-teal-300">En espera</p>
                <ul class="space-y-1 text-2xl">
                    <template x-for="(cantidad, servicio) in enEspera" :key="servicio">
                        <li class="flex justify-between"><span x-text="servicio"></span><span class="font-mono" x-text="cantidad"></span></li>
                    </template>
                </ul>
            </div>
        </section>
    </main>
</div>

<script>
    function pantallaTurnos(url) {
        return {
            hora: '', llamados: [], enEspera: {}, conectado: true, sonido: false, destello: false,
            vistos: null,

            iniciar() {
                this.actualizar();
                setInterval(() => this.actualizar(), 3000);
            },

            async actualizar() {
                try {
                    const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (! respuesta.ok || respuesta.redirected) throw new Error('respuesta ' + respuesta.status);
                    const datos = await respuesta.json();

                    const nuevos = datos.llamados.filter(t => this.vistos !== null && ! this.vistos.has(t.clave));
                    this.vistos = new Set(datos.llamados.map(t => t.clave));
                    this.hora = datos.hora;
                    this.llamados = datos.llamados;
                    this.enEspera = datos.en_espera;
                    this.conectado = true;

                    if (nuevos.length) this.anunciar(nuevos.reverse());
                } catch (e) {
                    this.conectado = false;
                }
            },

            activarSonido() {
                // Los navegadores solo permiten sonido después de un clic.
                this.sonido = true;
                this.timbre();
            },

            anunciar(turnos) {
                this.destello = true;
                setTimeout(() => this.destello = false, 4000);
                if (! this.sonido) return;

                this.timbre();
                const voz = this.vozLocal();
                if (! voz) return;
                turnos.forEach(t => {
                    const mensaje = new SpeechSynthesisUtterance(t.anuncio);
                    mensaje.voice = voz;
                    mensaje.lang = voz.lang;
                    mensaje.rate = 0.9;
                    speechSynthesis.speak(mensaje);
                });
            },

            // Solo voces instaladas en el equipo: las voces "en línea" del navegador necesitan internet.
            vozLocal() {
                if (! ('speechSynthesis' in window)) return null;
                const voces = speechSynthesis.getVoices().filter(v => v.lang.toLowerCase().startsWith('es') && v.localService);
                return voces.find(v => /bo|419|mx|us/i.test(v.lang)) ?? voces[0] ?? null;
            },

            // Timbre de dos tonos generado en el navegador (sin archivos de audio externos).
            timbre() {
                const contexto = new (window.AudioContext || window.webkitAudioContext)();
                [[880, 0], [660, 0.35]].forEach(([frecuencia, inicio]) => {
                    const oscilador = contexto.createOscillator();
                    const volumen = contexto.createGain();
                    oscilador.frequency.value = frecuencia;
                    volumen.gain.setValueAtTime(0.3, contexto.currentTime + inicio);
                    volumen.gain.exponentialRampToValueAtTime(0.001, contexto.currentTime + inicio + 0.6);
                    oscilador.connect(volumen).connect(contexto.destination);
                    oscilador.start(contexto.currentTime + inicio);
                    oscilador.stop(contexto.currentTime + inicio + 0.6);
                });
            },
        };
    }
</script>
</body>
</html>
