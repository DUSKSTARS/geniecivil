// Repère la zone du graphique des statuts de chantier.
const chartElement = document.querySelector("#projectChart");

// Repère les données JSON sûres produites par la vue PHP.
const chartDataElement = document.querySelector("#projectChartData");

// Construit le graphique uniquement si ses éléments et Chart.js sont disponibles.
if (chartElement && chartDataElement && window.Chart) {
    // Parse le JSON texte sans injecter de HTML dans la page.
    const chartData = JSON.parse(chartDataElement.textContent || "{}");

    // Affiche les proportions des chantiers par statut.
    new Chart(chartElement, {
        type: "doughnut",
        data: {
            labels: chartData.labels || [],
            datasets: [{
                data: chartData.values || [],
                backgroundColor: ["#176b58", "#78aa91", "#d9a441", "#91a5a0"],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: "bottom" } }
        }
    });
}

// Met à jour l'estimation des quantités sans remplacer la validation serveur.
const calculatorForm = document.querySelector("[data-live-calculator]");
if (calculatorForm) {
    const typeSelect = calculatorForm.querySelector("#work_type");
    const resultElement = calculatorForm.querySelector("#calculatorResult");
    const fieldGroups = calculatorForm.querySelectorAll("[data-calculator-type]");
    const renderMetric = (label, value, unit, decimals) =>
        `<div class="d-flex justify-content-between gap-3"><span>${label}</span><strong>${new Intl.NumberFormat("fr-FR", { maximumFractionDigits: decimals }).format(value)} ${unit}</strong></div>`;

    const updateCalculator = () => {
        const type = typeSelect.value;
        const activeGroup = calculatorForm.querySelector(`[data-calculator-type="${type === "masonry" ? "masonry" : "concrete"}"]`);
        const read = (name) => Number(
            activeGroup?.querySelector(`[name="${name}"]`)?.value ??
            calculatorForm.querySelector(`[name="${name}"]`)?.value
        );
        fieldGroups.forEach((group) => {
            const active = group.dataset.calculatorType === (type === "masonry" ? "masonry" : "concrete");
            group.classList.toggle("d-none", !active);
            group.querySelectorAll("input").forEach((input) => {
                input.disabled = !active;
                input.required = active && input.name !== "openings";
            });
        });

        const waste = read("waste_pct");
        const dosage = read("dosage");
        let metrics = [];
        if (type === "masonry") {
            const area = read("length") * read("height") - (read("openings") || 0);
            const joint = read("joint_cm");
            const faceLength = (read("unit_length_cm") + joint) / 100;
            const faceHeight = (read("unit_height_cm") + joint) / 100;
            if (area > 0 && faceLength > 0 && faceHeight > 0) {
                const theoretical = area / (faceLength * faceHeight);
                const mortar = Math.max(0, area * read("unit_depth_cm") / 100 -
                    theoretical * read("unit_length_cm") / 100 * read("unit_height_cm") / 100 * read("unit_depth_cm") / 100);
                metrics = [
                    renderMetric("Surface nette", area, "m²", 2),
                    renderMetric("Quantité théorique", Math.ceil(theoretical), "unités", 0),
                    renderMetric("Briques / blocs avec pertes", Math.ceil(Math.ceil(theoretical) * (1 + waste / 100)), "unités", 0),
                    renderMetric("Mortier estimé", mortar, "m³", 3),
                    renderMetric("Ciment pour mortier", Math.ceil(mortar * dosage / 50), "sacs de 50 kg", 0),
                    renderMetric("Sable pour mortier", mortar, "m³", 3)
                ];
            }
        } else {
            const volume = read("length") * read("width") * read("height") * read("quantity");
            if (volume > 0) {
                const volumeWithWaste = volume * (1 + waste / 100);
                metrics = [
                    renderMetric("Volume géométrique", volume, "m³", 3),
                    renderMetric("Béton à prévoir", volumeWithWaste, "m³", 3),
                    renderMetric("Ciment", Math.ceil(volumeWithWaste * dosage / 50), "sacs de 50 kg", 0),
                    renderMetric("Sable", volumeWithWaste * 0.4, "m³", 3),
                    renderMetric("Gravier", volumeWithWaste * 0.8, "m³", 3)
                ];
            }
        }
        resultElement.innerHTML = metrics.length
            ? `<div class="calculator-metrics">${metrics.join("")}</div>`
            : '<span class="text-secondary">Saisissez des dimensions valides pour afficher les quantités.</span>';
    };

    calculatorForm.addEventListener("input", updateCalculator);
    calculatorForm.addEventListener("change", updateCalculator);
    typeSelect.addEventListener("change", updateCalculator);
    updateCalculator();
}

// Partage un lien interne au calcul enregistré avec les collaborateurs.
document.querySelectorAll("[data-share-url]").forEach((button) => {
    button.addEventListener("click", async () => {
        const shareUrl = new URL(button.dataset.shareUrl, window.location.href).href;
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url: shareUrl });
            } else if (navigator.clipboard) {
                await navigator.clipboard.writeText(shareUrl);
                button.textContent = "Lien copié";
            } else {
                window.prompt("Copiez ce lien pour le partager avec votre équipe :", shareUrl);
            }
        } catch (error) {
            if (error.name !== "AbortError") {
                window.prompt("Copiez ce lien pour le partager avec votre équipe :", shareUrl);
            }
        }
    });
});

// Enregistre une note vocale tant que le bouton reste pressé.
const chatForm = document.querySelector("[data-chat-form]");
const messageList = document.querySelector("[data-chat-messages]");
const connectionStatus = document.querySelector("[data-chat-connection-status]");
if (messageList) {
    const formatMessageDate = (dateValue) => {
        const date = new Date(String(dateValue).replace(" ", "T"));
        return Number.isNaN(date.getTime()) ? "" : date.toLocaleString("fr-FR", { dateStyle: "short", timeStyle: "short" });
    };
    const formatMessageDuration = (duration) => {
        const seconds = Math.max(0, Math.round(Number(duration) || 0));
        return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, "0")}`;
    };
    const createMessageElement = (message) => {
        const ownMessage = Number(message.sender_id) === Number(messageList.dataset.currentUserId);
        const article = document.createElement("article");
        article.className = `chat-message${ownMessage ? " is-own" : ""}`;
        article.dataset.messageId = String(message.id);
        const bubble = document.createElement("div");
        bubble.className = "chat-bubble";
        if (message.message_type === "audio") {
            const label = document.createElement("div");
            label.className = "chat-audio-label";
            label.textContent = `Message vocal · ${formatMessageDuration(message.audio_duration)}`;
            const player = document.createElement("audio");
            player.controls = true;
            player.preload = "metadata";
            player.src = message.audio_url;
            player.textContent = "Votre navigateur ne prend pas en charge la lecture audio.";
            bubble.append(label, player);
        } else if (message.message_type === "image") {
            const link = document.createElement("a");
            link.className = "chat-image-link";
            link.href = message.attachment_url;
            link.target = "_blank";
            link.rel = "noopener";
            const image = document.createElement("img");
            image.className = "chat-image-attachment";
            image.src = message.attachment_url;
            image.alt = message.attachment_name || "Photo partagée";
            image.loading = "lazy";
            link.append(image);
            bubble.append(link);
            if (message.message_content) {
                const caption = document.createElement("p");
                caption.className = "chat-message-text chat-attachment-caption";
                caption.textContent = message.message_content;
                bubble.append(caption);
            }
        } else if (message.message_type === "pdf") {
            const link = document.createElement("a");
            link.className = "chat-document-link";
            link.href = message.attachment_url;
            link.target = "_blank";
            link.rel = "noopener";
            link.textContent = `PDF · ${message.attachment_name || "Document PDF"}`;
            bubble.append(link);
            if (message.message_content) {
                const caption = document.createElement("p");
                caption.className = "chat-message-text chat-attachment-caption";
                caption.textContent = message.message_content;
                bubble.append(caption);
            }
        } else {
            const content = document.createElement("p");
            content.className = "chat-message-text";
            content.textContent = message.message_content || "";
            bubble.append(content);
        }
        const meta = document.createElement("div");
        meta.className = "chat-message-meta";
        const identity = document.createElement("span");
        identity.textContent = `${message.sender_name} · ${formatMessageDate(message.created_at)}`;
        meta.append(identity);
        if (ownMessage) {
            const readStatus = document.createElement("span");
            readStatus.className = "chat-read-status";
            readStatus.textContent = message.is_read ? "Lu" : "Envoyé";
            meta.append(readStatus);
        }
        article.append(bubble, meta);
        return article;
    };
    const updateReadIndicators = (messages) => {
        messages.forEach((message) => {
            const existing = messageList.querySelector(`[data-message-id="${Number(message.id)}"]`);
            if (existing && Number(message.sender_id) === Number(messageList.dataset.currentUserId)) {
                const readStatus = existing.querySelector(".chat-read-status");
                if (readStatus) {
                    readStatus.textContent = message.is_read ? "Lu" : "Envoyé";
                }
            }
        });
    };
    let pollInProgress = false;
    const pollMessages = async () => {
        if (document.hidden || pollInProgress || !messageList.dataset.chatPollUrl) {
            return;
        }
        pollInProgress = true;
        try {
            const response = await fetch(messageList.dataset.chatPollUrl, {
                credentials: "same-origin",
                cache: "no-store",
                headers: { Accept: "application/json" }
            });
            if (!response.ok) {
                throw new Error("La discussion n’a pas pu être actualisée.");
            }
            const messages = await response.json();
            const nearBottom = messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 120;
            let addedMessage = false;
            messages.forEach((message) => {
                if (!messageList.querySelector(`[data-message-id="${Number(message.id)}"]`)) {
                    messageList.append(createMessageElement(message));
                    addedMessage = true;
                }
            });
            updateReadIndicators(messages);
            const emptyMessage = messageList.querySelector(".chat-no-messages");
            if (messages.length && emptyMessage) {
                emptyMessage.remove();
            }
            if (addedMessage && nearBottom) {
                messageList.scrollTop = messageList.scrollHeight;
            }
            connectionStatus.textContent = "";
        } catch (error) {
            connectionStatus.textContent = error.message || "Connexion interrompue; nouvelle tentative en cours.";
        } finally {
            pollInProgress = false;
        }
    };
    messageList.scrollTop = messageList.scrollHeight;
    window.setInterval(pollMessages, 5000);
}

if (chatForm) {
    const recordButton = chatForm.querySelector("[data-record-button]");
    const recordStatus = chatForm.querySelector("[data-record-status]");
    const audioInput = chatForm.querySelector("#audio_file");
    const durationInput = chatForm.querySelector("[data-audio-duration]");
    const audioPreview = chatForm.querySelector("[data-audio-preview]");
    const previewPlayer = chatForm.querySelector("[data-preview-player]");
    const attachmentInput = chatForm.querySelector("#attachment_file");
    const attachmentPreview = chatForm.querySelector("[data-attachment-preview]");
    const attachmentImage = chatForm.querySelector("[data-attachment-image]");
    const attachmentName = chatForm.querySelector("[data-attachment-name]");
    const textInput = chatForm.querySelector("#message_content");
    let recorder = null;
    let recordingStream = null;
    let recordingChunks = [];
    let recordingRequested = false;
    let recordingRequestId = 0;
    let recordingStartedAt = 0;
    let recordingTimer = null;
    let audioPreviewUrl = null;
    let attachmentPreviewUrl = null;

    const setRecordStatus = (message) => {
        recordStatus.textContent = message;
    };

    const discardAudioPreview = () => {
        audioInput.value = "";
        durationInput.value = "";
        audioPreview.hidden = true;
        previewPlayer.removeAttribute("src");
        previewPlayer.load();
        if (audioPreviewUrl) {
            URL.revokeObjectURL(audioPreviewUrl);
            audioPreviewUrl = null;
        }
    };

    const discardAttachmentPreview = () => {
        attachmentInput.value = "";
        attachmentPreview.hidden = true;
        attachmentImage.hidden = true;
        attachmentImage.removeAttribute("src");
        attachmentName.textContent = "";
        if (attachmentPreviewUrl) {
            URL.revokeObjectURL(attachmentPreviewUrl);
            attachmentPreviewUrl = null;
        }
    };

    const stopRecording = () => {
        recordingRequested = false;
        recordingRequestId += 1;
        if (recordingTimer) {
            window.clearInterval(recordingTimer);
            recordingTimer = null;
        }
        if (recorder && recorder.state === "recording") {
            recorder.stop();
        }
        recordButton.classList.remove("is-recording");
        recordButton.setAttribute("aria-label", "Maintenir pour enregistrer un message vocal");
    };

    const startRecording = async (event) => {
        event.preventDefault();
        if (recorder || recordingRequested || audioInput.files.length || attachmentInput.files.length) {
            setRecordStatus("Terminez l’enregistrement en cours ou supprimez le précédent.");
            return;
        }
        if (textInput.value.trim()) {
            setRecordStatus("Envoyez ou effacez d’abord le texte saisi.");
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
            setRecordStatus("L’enregistrement audio n’est pas pris en charge par ce navigateur.");
            return;
        }

        recordingRequested = true;
        const requestId = ++recordingRequestId;
        recordButton.classList.add("is-recording");
        recordButton.setAttribute("aria-label", "Enregistrement en cours, relâcher pour terminer");
        setRecordStatus("Autorisez le microphone et gardez le bouton pressé…");
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            if (!recordingRequested || requestId !== recordingRequestId) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }
            recordingStream = stream;
            recordingChunks = [];
            const supportedMime = typeof MediaRecorder.isTypeSupported === "function"
                ? [
                    "audio/webm;codecs=opus",
                    "audio/ogg;codecs=opus",
                    "audio/mp4"
                ].find((mime) => MediaRecorder.isTypeSupported(mime))
                : null;
            recorder = supportedMime ? new MediaRecorder(stream, { mimeType: supportedMime }) : new MediaRecorder(stream);
            recorder.addEventListener("dataavailable", (recordingEvent) => {
                if (recordingEvent.data.size > 0) {
                    recordingChunks.push(recordingEvent.data);
                }
            });
            recorder.addEventListener("stop", () => {
                if (recordingStream) {
                    recordingStream.getTracks().forEach((track) => track.stop());
                    recordingStream = null;
                }
                const duration = Math.min(300, (Date.now() - recordingStartedAt) / 1000);
                if (recordingChunks.length && duration >= 0.1) {
                    const blob = new Blob(recordingChunks, { type: recorder.mimeType || "audio/webm" });
                    const extension = blob.type.includes("ogg") ? "ogg" : blob.type.includes("mp4") ? "m4a" : "webm";
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(new File([blob], `note-vocale.${extension}`, { type: blob.type }));
                    audioInput.files = dataTransfer.files;
                    durationInput.value = duration.toFixed(2);
                    audioPreviewUrl = URL.createObjectURL(blob);
                    previewPlayer.src = audioPreviewUrl;
                    audioPreview.hidden = false;
                    setRecordStatus(`Vocal prêt à écouter · ${Math.floor(duration / 60)}:${String(Math.floor(duration % 60)).padStart(2, "0")}`);
                } else {
                    setRecordStatus("Enregistrement trop court. Maintenez le bouton un peu plus longtemps.");
                }
                recorder = null;
                recordingChunks = [];
                recordButton.classList.remove("is-recording");
                recordButton.setAttribute("aria-label", "Maintenir pour enregistrer un message vocal");
            });
            recorder.start(250);
            recordingStartedAt = Date.now();
            setRecordStatus("Enregistrement… relâchez pour terminer.");
            recordingTimer = window.setInterval(() => {
                const seconds = Math.floor((Date.now() - recordingStartedAt) / 1000);
                setRecordStatus(`Enregistrement ${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, "0")} / 5:00`);
                if (seconds >= 300) {
                    setRecordStatus("Durée maximale atteinte.");
                    stopRecording();
                }
            }, 500);
        } catch (error) {
            if (requestId !== recordingRequestId) {
                return;
            }
            if (recordingStream) {
                recordingStream.getTracks().forEach((track) => track.stop());
                recordingStream = null;
            }
            recordingRequested = false;
            recordButton.classList.remove("is-recording");
            const message = error.name === "NotAllowedError"
                ? "Autorisez l’accès au microphone dans votre navigateur."
                : error.name === "NotFoundError"
                    ? "Aucun microphone n’a été détecté."
                    : "Impossible de démarrer l’enregistrement audio.";
            setRecordStatus(message);
        }
    };

    recordButton.addEventListener("pointerdown", (event) => {
        if (recordButton.setPointerCapture) {
            recordButton.setPointerCapture(event.pointerId);
        }
        startRecording(event);
    });
    recordButton.addEventListener("pointerup", stopRecording);
    recordButton.addEventListener("pointercancel", stopRecording);
    recordButton.addEventListener("lostpointercapture", stopRecording);
    recordButton.addEventListener("keydown", (event) => {
        if ((event.code === "Space" || event.code === "Enter") && !event.repeat) {
            startRecording(event);
        }
    });
    recordButton.addEventListener("keyup", (event) => {
        if (event.code === "Space" || event.code === "Enter") {
            stopRecording();
        }
    });
    recordButton.addEventListener("blur", stopRecording);
    chatForm.querySelector("[data-discard-audio]").addEventListener("click", () => {
        discardAudioPreview();
        setRecordStatus("");
    });
    attachmentInput.addEventListener("change", () => {
        const file = attachmentInput.files[0];
        if (!file) {
            return;
        }
        const allowedTypes = ["image/jpeg", "image/png", "image/webp", "application/pdf"];
        if (!allowedTypes.includes(file.type) || file.size > 10 * 1024 * 1024) {
            discardAttachmentPreview();
            setRecordStatus("Choisissez une photo JPEG, PNG ou WebP, ou un PDF de 10 Mo maximum.");
            return;
        }
        if (attachmentPreviewUrl) {
            URL.revokeObjectURL(attachmentPreviewUrl);
            attachmentPreviewUrl = null;
        }
        attachmentImage.hidden = true;
        attachmentImage.removeAttribute("src");
        attachmentName.hidden = false;
        attachmentPreview.hidden = false;
        if (file.type.startsWith("image/")) {
            attachmentPreviewUrl = URL.createObjectURL(file);
            attachmentImage.src = attachmentPreviewUrl;
            attachmentImage.hidden = false;
            attachmentName.hidden = true;
        } else {
            attachmentName.textContent = `PDF · ${file.name}`;
            attachmentName.hidden = false;
        }
        setRecordStatus("Pièce jointe prête à être envoyée.");
    });
    chatForm.querySelector("[data-discard-attachment]").addEventListener("click", () => {
        discardAttachmentPreview();
        setRecordStatus("");
    });
    chatForm.addEventListener("submit", (event) => {
        const hasAudio = audioInput.files.length > 0;
        const hasAttachment = attachmentInput.files.length > 0;
        const hasText = textInput.value.trim().length > 0;
        if ((hasAudio && (hasText || hasAttachment)) || (!hasAudio && !hasAttachment && !hasText)) {
            event.preventDefault();
            setRecordStatus(hasAudio
                ? "Un vocal ne peut pas être combiné avec un texte ou une pièce jointe."
                : "Saisissez un texte ou ajoutez une pièce jointe.");
            return;
        }
        chatForm.querySelector("[data-send-button]").disabled = true;
    });

}

// Enregistre le service worker public sans mettre en cache les données privées.
if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => navigator.serviceWorker.register("service-worker.js"));
}
