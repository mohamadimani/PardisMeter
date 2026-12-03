/*
 * The floating phone button on desktops (partials/floating-contact).
 *
 * On a phone, tel: opens the dialler and nothing here interferes. On a
 * desktop — a fine pointer that can hover — tel: usually has nothing to open,
 * so a click opens a card instead: the number, a copy button, and a QR code
 * that dials the number when scanned with a phone. The QR library is only
 * downloaded the first time the card opens.
 */

const root = document.querySelector('[data-phone-card-root]');

if (root) {
    const trigger = root.querySelector('[data-phone-trigger]');
    const card = root.querySelector('[data-phone-card]');
    const qrBox = card.querySelector('[data-phone-qr]');
    const isDesktop = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    let qrDrawn = false;

    const drawQr = async () => {
        if (qrDrawn) return;
        qrDrawn = true;

        try {
            const { default: qrcode } = await import('qrcode-generator');
            const qr = qrcode(0, 'M');
            qr.addData(qrBox.dataset.tel);
            qr.make();
            qrBox.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
        } catch (error) {
            // Without the QR the card still shows the number and the copy button.
            qrBox.remove();
        }
    };

    const open = () => {
        card.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        drawQr();
    };

    const close = () => {
        card.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    };

    trigger.addEventListener('click', (e) => {
        if (!isDesktop()) return;
        e.preventDefault();
        card.hidden ? open() : close();
    });

    card.querySelector('[data-phone-close]').addEventListener('click', close);

    document.addEventListener('click', (e) => {
        if (!card.hidden && !root.contains(e.target)) close();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !card.hidden) {
            close();
            trigger.focus();
        }
    });

    // One copy button per number when the setting holds several.
    card.querySelectorAll('[data-phone-copy]').forEach((copyButton) => copyButton.addEventListener('click', async () => {
        const number = copyButton.dataset.number;
        const label = copyButton.textContent;

        try {
            await navigator.clipboard.writeText(number);
        } catch (error) {
            // Older browsers, or a page not served over https.
            const field = document.createElement('textarea');
            field.value = number;
            field.style.cssText = 'position:fixed;opacity:0;';
            document.body.appendChild(field);
            field.select();
            document.execCommand('copy');
            field.remove();
        }

        copyButton.textContent = copyButton.dataset.copied;
        setTimeout(() => (copyButton.textContent = label), 2000);
    }));
}
