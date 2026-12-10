export function nombreDesdeCabecera(header, fallback = 'informe.xlsx') {
    if (!header) return fallback;

    const utf8 = /filename\*=UTF-8''([^;]+)/i.exec(header);
    if (utf8?.[1]) {
        try {
            return decodeURIComponent(utf8[1]);
        } catch (error) {
            return fallback;
        }
    }

    const simple = /filename="?([^";]+)"?/i.exec(header);
    return simple?.[1] || fallback;
}

export function descargarBlob(blob, nombre) {
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = nombre;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
    URL.revokeObjectURL(url);
}
