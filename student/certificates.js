document.addEventListener("DOMContentLoaded", function () {
    const endpoint = "process/academic-letters-data-process.php";
    const statusNotice = document.getElementById("academicLettersStatus");

    function setText(id, text) {
        const node = document.getElementById(id);
        if (node) {
            node.textContent = text;
        }
    }

    function createEmptyMessage(text) {
        const message = document.createElement("p");
        message.className = "student-documents-empty-inline";
        message.textContent = text;
        return message;
    }

    function showStatus(message) {
        const paragraph = statusNotice?.querySelector("p");
        if (paragraph) {
            paragraph.replaceChildren();
            const heading = document.createElement("strong");
            heading.textContent = "Academic letter service unavailable: ";
            paragraph.append(heading, document.createTextNode(message));
        }
    }

    function disableControls() {
        document.querySelectorAll([
            "#requestDocumentButton",
            "#headerRequestSearch",
            "#catalogueSearch",
            "#catalogueCategoryFilter",
            "#clearCatalogueFilters",
            "#requestSearch",
            "#requestStatusFilter",
            "#requestCategoryFilter",
            "#requestDateFrom",
            "#requestDateTo",
            "#requestAcademicYearFilter",
            "#clearRequestFilters",
            "#documentVerificationInput",
            "#documentVerificationForm button",
            "#documentRequestForm input",
            "#documentRequestForm select",
            "#documentRequestForm textarea",
            "#documentRequestForm button",
            "#requestGenerateDocument",
            "#requestOpenDocument",
            "#printDocumentButton",
            "#downloadDemoCopyButton"
        ].join(",")).forEach(function (control) {
            control.disabled = true;
        });
        document.querySelectorAll("#requestGenerateDocument, #requestOpenDocument, #printDocumentButton, #downloadDemoCopyButton")
            .forEach(function (control) {
                control.hidden = true;
            });
        const verifyForm = document.getElementById("documentVerificationForm");
        verifyForm?.addEventListener("submit", function (event) {
            event.preventDefault();
        });
    }

    function renderUnavailableState(message) {
        const catalogue = document.getElementById("documentCatalogue");
        const recentDocuments = document.getElementById("recentDocumentList");
        const requestRows = document.getElementById("documentRequestsBody");
        const pagination = document.getElementById("documentRequestPagination");
        const catalogueEmpty = document.getElementById("catalogueEmptyState");
        const verificationResult = document.getElementById("documentVerificationResult");

        catalogue?.replaceChildren(createEmptyMessage("Letter type records are not available in the current database."));
        recentDocuments?.replaceChildren(createEmptyMessage("No approved letter records are available."));
        if (requestRows) {
            const row = document.createElement("tr");
            const cell = document.createElement("td");
            cell.colSpan = 7;
            cell.className = "student-documents-no-rows";
            cell.textContent = "Student-specific request history is unavailable because the database has no academic-letter request records.";
            row.append(cell);
            requestRows.replaceChildren(row);
        }
        pagination?.replaceChildren();
        if (catalogueEmpty) {
            catalogueEmpty.textContent = "Letter type records are unavailable.";
            catalogueEmpty.classList.add("hidden");
        }
        if (verificationResult) {
            verificationResult.hidden = false;
            verificationResult.textContent = "Verification is unavailable because no approved letter records or file relationships exist.";
        }

        setText("totalDocumentRequests", "—");
        setText("underReviewDocumentRequests", "—");
        setText("readyDocumentCount", "—");
        setText("issuedDocumentCount", "—");
        setText("requestRecordCount", "Unavailable");
        setText("documentRequestResultCount", "No request records can be shown");
        showStatus(message);
        disableControls();
    }

    async function loadAcademicLetters() {
        try {
            const response = await fetch(endpoint, {
                method: "GET",
                headers: { Accept: "application/json" },
                credentials: "same-origin",
                cache: "no-store"
            });
            if (!(response.headers.get("content-type") || "").toLowerCase().includes("application/json")) {
                throw new Error("The server returned an invalid academic-letter response.");
            }
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || "Academic letter data is temporarily unavailable.");
            }

            const limitations = Array.isArray(payload.limitations) ? payload.limitations : [];
            renderUnavailableState([payload.message, ...limitations].filter(Boolean).join(" "));
        } catch (error) {
            console.error("Student academic letters request failed.", error);
            const message = error instanceof Error && !(error instanceof SyntaxError)
                ? error.message
                : "The academic-letter service could not load its database capabilities. No requests or downloads are available.";
            renderUnavailableState(message);
        }
    }

    loadAcademicLetters();
});
