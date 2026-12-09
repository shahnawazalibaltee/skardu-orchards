/**
 * Normalizes Pakistani & international phone strings (e.g. "+92 (0) 349 5362692",
 * "0349-5362692", "00923495362692") into valid WhatsApp wa.me international digits.
 */
export function normalizeWhatsAppNumber(raw) {
    let digits = String(raw || '').replace(/\D+/g, '');
    if (!digits) return null;

    if (digits.startsWith('00')) {
        digits = digits.slice(2);
    }

    if (digits.startsWith('920') && digits.length >= 12) {
        digits = '92' + digits.slice(3);
    } else if (digits.startsWith('0') && digits.length >= 10 && digits.length <= 11) {
        digits = '92' + digits.slice(1);
    } else if (digits.startsWith('3') && digits.length === 10) {
        digits = '92' + digits;
    }

    return digits.length >= 10 ? digits : null;
}

export function buildWhatsAppUrl(rawNumber, message = '') {
    const digits = normalizeWhatsAppNumber(rawNumber);
    if (!digits) return null;
    if (!message) return `https://wa.me/${digits}`;
    return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}
