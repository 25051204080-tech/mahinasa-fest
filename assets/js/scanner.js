const csrfToken = document.getElementById("scanner").dataset.csrf;

// Jika library gagal dimuat, input manual tetap berfungsi.
const scanner = window.Html5Qrcode ? new Html5Qrcode("reader") : null;

let scannerRunning = false;
let processing = false;

async function startScanner() {
    if (scannerRunning) return;

    if (!scanner) {
        showResult(false, "Pemindai tidak bisa dimuat. Gunakan input kode manual.");
        return;
    }

    try {
        const cameras = await Html5Qrcode.getCameras();

        if (!cameras || cameras.length === 0) {
            showResult(false, "Kamera tidak ditemukan. Gunakan input kode manual.");
            return;
        }

        const backCamera = cameras.find(camera =>
            /back|rear|environment/i.test(camera.label)
        );

        const cameraId = backCamera ? backCamera.id : cameras[0].id;

        await scanner.start(
            cameraId,
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1
            },
            async (decodedText) => {
                if (processing) return;

                processing = true;

                await stopScanner();

                await validateTicket(decodedText);
            },
            () => {}
        );

        scannerRunning = true;

    } catch (error) {
        console.error("Scanner error:", error);

        showResult(
            false,
            "Kamera tidak dapat dibuka. Izinkan akses kamera atau gunakan input kode manual."
        );
    }
}

async function stopScanner() {
    if (!scannerRunning) return;

    try {
        await scanner.stop();
        scannerRunning = false;
    } catch (error) {
        console.error("Gagal menghentikan kamera:", error);
    }
}

async function validateManual() {
    const code = document.getElementById("manualCode").value.trim();

    if (!code) {
        showResult(false, "Masukkan kode tiket terlebih dahulu.");
        return;
    }

    if (processing) return;

    processing = true;
    await stopScanner();

    await validateTicket(code);
}

async function validateTicket(code) {
    try {
        const formData = new FormData();

        formData.append("action", "scan");
        formData.append("ticket_code", code.trim());
        formData.append("csrf_token", csrfToken);

        const response = await fetch("scan-ticket.php", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        let detail = "";

        if (data.participant) {
            detail += `<p><strong>Peserta:</strong> ${escapeHtml(data.participant)}</p>`;
        }

        if (data.event) {
            detail += `<p><strong>Acara:</strong> ${escapeHtml(data.event)}</p>`;
        }

        if (data.ticket_type) {
            detail += `<p><strong>Jenis Tiket:</strong> ${escapeHtml(data.ticket_type)}</p>`;
        }

        if (data.ticket_code) {
            detail += `<p><strong>Kode Tiket:</strong> ${escapeHtml(data.ticket_code)}</p>`;
        }

        if (data.quantity) {
            detail += `<p><strong>Jumlah orang masuk:</strong> ${Number(data.quantity)}</p>`;
        }

        document.getElementById("ticketDetail").innerHTML = detail;

        showResult(data.success, data.message);

    } catch (error) {
        console.error("Validation error:", error);

        showResult(
            false,
            "Gagal menghubungi server. Periksa koneksi dan coba kembali."
        );

    } finally {
        processing = false;
    }
}

function showResult(success, message) {
    const result = document.getElementById("result");

    result.hidden = false;
    result.classList.toggle("success", success);
    result.classList.toggle("error", !success);

    document.getElementById("resultTitle").textContent =
        success ? "TIKET VALID" : "TIKET DITOLAK";

    document.getElementById("resultMessage").textContent = message;
}

function escapeHtml(value) {
    const div = document.createElement("div");
    div.textContent = value;
    return div.innerHTML;
}

async function resetScanner() {
    document.getElementById("result").hidden = true;
    document.getElementById("manualCode").value = "";
    document.getElementById("ticketDetail").innerHTML = "";

    processing = false;

    await stopScanner();
    await startScanner();
}

document.getElementById("manualForm").addEventListener("submit", event => {
    event.preventDefault();
    validateManual();
});
document.getElementById("nextButton").addEventListener("click", resetScanner);

startScanner();


// Validasi dari foto QR yang diunggah
document.getElementById("qrFile").addEventListener("change", async event => {
    const file = event.target.files[0];
    event.target.value = "";

    if (!file || processing) return;

    if (!scanner) {
        showResult(false, "Pemindai tidak bisa dimuat. Periksa koneksi internet.");
        return;
    }

    processing = true;
    await stopScanner();
    document.getElementById("ticketDetail").innerHTML = "";

    try {
        const code = await scanner.scanFile(file, false);
        await validateTicket(code);
    } catch (error) {
        showResult(false, "QR pada foto tidak terbaca. Coba foto yang lebih jelas atau potong bagian QR saja.");
    } finally {
        processing = false;
    }
});