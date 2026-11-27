import QRCode from 'qrcode';

/**
 * Dibuja el código QR de la página pública de la mascota.
 * Lee la dirección desde data-url del <canvas id="pet-qr">.
 */
const canvas = document.getElementById('pet-qr');

if (canvas) {
    QRCode.toCanvas(canvas, canvas.dataset.url, { width: 260, margin: 2, errorCorrectionLevel: 'M' })
        .catch((error) => console.error('No se pudo generar el código QR', error));
}
