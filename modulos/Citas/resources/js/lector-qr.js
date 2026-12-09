// Lector de QR con la cámara (html5-qrcode, Apache-2.0), servido desde el propio servidor.
// La página lo importa solo cuando se pulsa "Usar cámara".
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

window.SaludLectorQr = {
    crear(elementoId) {
        return new Html5Qrcode(elementoId, {
            formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
            verbose: false,
        });
    },
};
