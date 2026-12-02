(function () {
    "use strict";

    const timer = document.querySelector("[data-pix-timer]");
    const expiryForm = document.querySelector("[data-pix-expiry-form]");
    if (!timer || !expiryForm) return;

    const expiresAt = Number(timer.dataset.expiresAt);
    const serverNow = Number(timer.dataset.serverNow);
    const deadline = Date.now() + Math.max(0, expiresAt - serverNow);
    const copyButton = document.querySelector("[data-pix-copy]");
    const copyMessage = document.querySelector("[data-pix-copy-message]");
    const qrImage = document.querySelector("[data-pix-qr]");
    let expirySubmitted = false;

    function updateTimer() {
        const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        timer.textContent = String(minutes).padStart(2, "0") + ":" + String(seconds).padStart(2, "0");

        if (remaining === 0 && !expirySubmitted) {
            expirySubmitted = true;
            expiryForm.requestSubmit();
        }
    }

    updateTimer();
    window.setInterval(updateTimer, 250);

    function parseTlv(value) {
        const fields = {};
        const bytes = new TextEncoder().encode(value);
        const decoder = new TextDecoder();
        let offset = 0;
        while (offset < bytes.length) {
            if (offset + 4 > bytes.length) return null;
            const tag = String.fromCharCode(bytes[offset], bytes[offset + 1]);
            const length = Number(String.fromCharCode(bytes[offset + 2], bytes[offset + 3]));
            const start = offset + 4;
            const end = start + length;
            if (!Number.isInteger(length) || end > bytes.length) return null;
            fields[tag] = decoder.decode(bytes.slice(start, end));
            offset = end;
        }
        return fields;
    }

    function crc16(value) {
        let crc = 0xffff;
        const bytes = new TextEncoder().encode(value);
        for (let index = 0; index < bytes.length; index += 1) {
            crc ^= bytes[index] << 8;
            for (let bit = 0; bit < 8; bit += 1) {
                crc = (crc & 0x8000) !== 0 ? ((crc << 1) ^ 0x1021) & 0xffff : (crc << 1) & 0xffff;
            }
        }
        return crc.toString(16).toUpperCase().padStart(4, "0");
    }

    function isValidStaticPixPayload(payload) {
        const checksumTag = payload.lastIndexOf("6304");
        if (checksumTag < 0 || checksumTag + 8 !== payload.length) return false;
        if (crc16(payload.slice(0, checksumTag + 4)) !== payload.slice(checksumTag + 4)) return false;

        const fields = parseTlv(payload.slice(0, checksumTag));
        if (!fields || fields["00"] !== "01" || fields["53"] !== "986" || fields["58"] !== "BR" || fields["54"]) return false;
        let merchantAccount = "";
        for (let tag = 26; tag <= 51 && !merchantAccount; tag += 1) {
            merchantAccount = fields[String(tag).padStart(2, "0")] || "";
        }
        const merchantFields = merchantAccount ? parseTlv(merchantAccount) : null;
        return Boolean(merchantFields && merchantFields["00"] === "br.gov.bcb.pix");
    }

    function showCopyFailure(message) {
        if (copyMessage) copyMessage.textContent = message;
    }

    async function copyPayload(payload) {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(payload);
            return;
        }

        const temporaryInput = document.createElement("textarea");
        temporaryInput.value = payload;
        temporaryInput.setAttribute("readonly", "");
        temporaryInput.style.position = "fixed";
        temporaryInput.style.opacity = "0";
        document.body.appendChild(temporaryInput);
        let copied;
        try {
            temporaryInput.focus();
            temporaryInput.select();
            copied = document.execCommand("copy");
        } finally {
            temporaryInput.remove();
        }
        if (!copied) throw new Error("Clipboard unavailable");
    }

    async function enableValidatedCopy() {
        if (!qrImage || !copyButton || !("BarcodeDetector" in window)) {
            showCopyFailure("A cópia não está disponível neste navegador. Utilize o QR Code.");
            return;
        }

        try {
            await qrImage.decode();
            const detector = new window.BarcodeDetector({ formats: ["qr_code"] });
            const codes = await detector.detect(qrImage);
            const payload = codes.length ? codes[0].rawValue : "";
            if (!payload || !isValidStaticPixPayload(payload)) {
                showCopyFailure("Não foi possível validar o conteúdo Pix para cópia. Utilize o QR Code.");
                return;
            }

            copyButton.hidden = false;
            copyButton.addEventListener("click", async function () {
                try {
                    await copyPayload(payload);
                    copyButton.textContent = "Código Pix copiado";
                    if (copyMessage) copyMessage.textContent = "Código Pix copiado para a área de transferência.";
                } catch (error) {
                    showCopyFailure("Não foi possível copiar o código Pix neste navegador.");
                }
            });
        } catch (error) {
            showCopyFailure("Não foi possível validar o conteúdo Pix para cópia. Utilize o QR Code.");
        }
    }

    enableValidatedCopy();
}());
