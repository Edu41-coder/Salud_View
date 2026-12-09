/**
 * Convierte un SVG del servidor en un PNG y lo descarga, todo en el navegador
 * (sin librerías ni servicios externos). Si el navegador no lo permite, abre el SVG
 * para que la persona lo guarde o le saque una captura.
 */
export default (url, nombre) => ({
    cargando: false,

    async descargar() {
        this.cargando = true;
        try {
            const respuesta = await fetch(url, { credentials: 'same-origin' });
            if (!respuesta.ok) throw new Error('respuesta ' + respuesta.status);
            const urlSvg = URL.createObjectURL(new Blob([await respuesta.text()], { type: 'image/svg+xml' }));

            const imagen = new Image();
            await new Promise((listo, fallo) => {
                imagen.onload = listo;
                imagen.onerror = fallo;
                imagen.src = urlSvg;
            });

            const escala = 2; // nitidez en pantallas de alta densidad
            const lienzo = document.createElement('canvas');
            lienzo.width = imagen.width * escala;
            lienzo.height = imagen.height * escala;
            const contexto = lienzo.getContext('2d');
            contexto.fillStyle = '#ffffff';
            contexto.fillRect(0, 0, lienzo.width, lienzo.height);
            contexto.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
            URL.revokeObjectURL(urlSvg);

            const png = await new Promise((listo) => lienzo.toBlob(listo, 'image/png'));
            const enlace = document.createElement('a');
            enlace.href = URL.createObjectURL(png);
            enlace.download = nombre;
            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();
            setTimeout(() => URL.revokeObjectURL(enlace.href), 2000);
        } catch {
            window.location.href = url;
        } finally {
            this.cargando = false;
        }
    },
});
