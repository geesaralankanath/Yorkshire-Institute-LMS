<?php
session_start();

$studentName = !empty($_SESSION['student_name']) ? trim((string) $_SESSION['student_name']) : 'Student Name';
$studentId = 'B-12345';
$nameParts = preg_split('/\s+/', $studentName, -1, PREG_SPLIT_NO_EMPTY);
$studentInitials = '';
foreach (array_slice($nameParts ?: [], 0, 2) as $namePart) {
    $studentInitials .= strtoupper(substr($namePart, 0, 1));
}
$studentInitials = $studentInitials !== '' ? $studentInitials : 'ST';
?>

<!DOCTYPE html>
<html lang="en" class="student-documents-document">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Letters &amp; Documents | Yorkshire Student Portal</title>
    <link rel="icon" type="image/png" href="../icons/Yorkshire-favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="theme.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/theme.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <link rel="stylesheet" href="../styles.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/../styles.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="certificates.css?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/certificates.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="dashboard.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/dashboard.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="announcements.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/announcements.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="certificates.js?v=<?= htmlspecialchars((string) filemtime(__DIR__ . '/certificates.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>

<body class="dashboard-page student-documents-page min-h-screen min-w-80 font-sans text-[#20262c] antialiased">
    <?php
    $studentSidebarActive = 'certificates';
    include __DIR__ . '/sidebar.php';
    ?>

    <div class="dashboard-shell min-h-screen md:pl-[218px]">
        <header class="sticky top-0 z-30 flex h-16 items-center border-b border-[#d8e0e5] bg-[#f8fafb]/90 px-4 backdrop-blur-xl md:px-6">
            <button id="openSidebar" type="button" class="mr-3 grid size-9 place-items-center rounded-lg border border-[#d7dfe5] bg-white text-[#334b5d] md:hidden" aria-label="Open navigation">
                <img src="../icons/hamburger-menu-broken.svg" class="size-5" alt="" aria-hidden="true">
            </button>
            <h1 class="text-[14px] font-semibold text-[#273139]">Academic Letters</h1>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <label class="relative hidden lg:block">
                    <span class="sr-only">Search document requests</span>
                    <img src="../icons/search-rounded.svg" class="absolute left-3 top-1/2 size-4 -translate-y-1/2" alt="" aria-hidden="true">
                    <input id="headerRequestSearch" type="search" placeholder="Search document requests..." class="h-9 w-64 rounded-lg border border-[#d6dee4] bg-white/75 pr-3 pl-9 text-[11px] outline-none transition placeholder:text-[#8b959d] focus:border-[#7e9cb2] focus:ring-2 focus:ring-[#2f6e9a]/10 xl:w-72">
                </label>

                <div class="relative">
                    <button id="notificationButton" class="relative grid size-9 place-items-center rounded-lg text-[#52606b] transition hover:bg-[#e7eef3]" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel">
                        <img src="../icons/bell.svg" class="size-5" alt="" aria-hidden="true">
                    </button>
                    <div id="notificationPanel" class="notification-panel absolute top-full right-0 z-40 mt-2 hidden w-80 overflow-hidden rounded-lg border border-[#d9e1e6] bg-white text-[#334653] shadow-lg" role="region" aria-label="Notifications">
                        <div class="notification-panel-header flex items-center justify-between border-b border-[#d9e1e6] px-3 py-2.5">
                            <h2 class="text-[11px] font-semibold">Notifications</h2>
                            <span class="rounded-full bg-[#eaf2f8] px-2 py-0.5 text-[8px] font-semibold text-[#35617e]">0 unread</span>
                        </div>
                        <div class="notification-list max-h-60 overflow-y-auto"></div>
                        <a href="announcements.php" class="notification-panel-footer block border-t border-[#d9e1e6] px-3 py-2.5 text-center text-[9px] font-semibold text-[#35536a] transition hover:bg-[#f4f7f9]">View all announcements</a>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton" class="flex items-center gap-2 rounded-lg p-1.5 text-left transition hover:bg-[#e7eef3]" type="button" aria-expanded="false" aria-controls="profileMenu">
                        <span class="grid size-8 place-items-center rounded-full bg-[#dfe8ee] text-[10px] font-bold text-[#23445c]"><?= htmlspecialchars($studentInitials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="hidden leading-tight sm:block">
                            <strong class="block text-[10px] font-semibold"><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></strong>
                            <small class="text-[8px] text-[#7c8790]">Student ID: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></small>
                        </span>
                        <img src="../icons/arrow-head.svg" class="hidden size-3 sm:block" alt="" aria-hidden="true">
                    </button>
                    <div id="profileMenu" class="notification-panel profile-menu absolute top-full right-0 z-40 mt-2 hidden w-64 overflow-hidden rounded-lg py-1.5 shadow-lg" role="menu" aria-labelledby="profileButton">
                        <div class="profile-menu-header px-3 py-2">
                            <p class="text-[10px] font-semibold">Account</p>
                            <p class="profile-menu-student-id mt-0.5 truncate text-[9px]"><?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <a href="profile.php" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">My Profile</a>
                        <a href="dashboard.php#settings" class="profile-menu-item block px-3 py-2 text-[10px]" role="menuitem">Settings</a>
                        <div class="profile-menu-divider my-1"></div>
                        <a href="../transition.php?to=signin" class="profile-menu-signout block px-3 py-2 text-[10px]" role="menuitem">Sign Out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="dashboard-scrollbar px-4 py-5 sm:px-6 lg:px-7">
            <section class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-[9px] font-bold tracking-[.8px] text-[#7b8993]">STUDENT SERVICES</p>
                    <h2 class="mt-1 text-[25px] leading-tight font-semibold tracking-[-.7px] text-[#25313a]">Academic Letters &amp; Documents</h2>
                    <p class="mt-1 text-[11px] text-[#75818a]">Request, generate, track and download your official academic documents.</p>
                </div>
                <button id="requestDocumentButton" class="student-documents-primary-action" type="button">
                    <span aria-hidden="true">+</span> Request Document
                </button>
            </section>

            <div class="student-documents-demo-notice" role="note">
                <span aria-hidden="true">i</span>
                <p><strong>Frontend prototype:</strong> requests and document previews are demonstrations only. No official records are issued or verified by this page. IDs and verification codes work only in this browser session; all sample changes reset on refresh.</p>
            </div>

            <section class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Document request summary">
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">TOTAL REQUESTS</p><strong id="totalDocumentRequests" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-navy"><img src="../icons/assignment-outline.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Requests in this demo session</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">UNDER REVIEW</p><strong id="underReviewDocumentRequests" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-gold"><img src="../icons/time-line.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Awaiting a sample review</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">READY TO DOWNLOAD</p><strong id="readyDocumentCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-green"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Watermarked demo copies only</div>
                </article>
                <article class="admin-summary-card">
                    <div class="flex items-start justify-between"><div><p class="text-[9px] font-bold tracking-[.45px] text-[#7d8992]">ISSUED DOCUMENTS</p><strong id="issuedDocumentCount" class="mt-2 block text-[24px] leading-none tracking-[-.7px]">0</strong></div><span class="admin-summary-icon tone-blue"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span></div>
                    <div class="mt-4 border-t border-[#e6ecef] pt-3 text-[9px] text-[#87939a]">Sample records in this session</div>
                </article>
            </section>

            <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_310px]">
                <section class="admin-panel min-w-0 overflow-hidden" aria-labelledby="documentCatalogueHeading">
                    <header class="student-documents-panel-heading">
                        <div><h3 id="documentCatalogueHeading">Document Catalogue</h3><p>Choose a document to request, or create a clearly watermarked demo preview.</p></div>
                        <span class="student-documents-heading-icon"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span>
                    </header>
                    <div class="student-documents-catalogue-filters">
                        <label class="student-documents-search"><span class="sr-only">Search document catalogue</span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"><input id="catalogueSearch" type="search" placeholder="Search documents by name or description"></label>
                        <label><span class="sr-only">Filter catalogue by category</span><select id="catalogueCategoryFilter"><option value="">All categories</option></select></label>
                        <button id="clearCatalogueFilters" class="admin-filter-button" type="button">Clear</button>
                    </div>
                    <div id="documentCatalogue" class="student-documents-catalogue" aria-live="polite"></div>
                    <p id="catalogueEmptyState" class="student-documents-empty hidden">No documents match your search.</p>
                </section>

                <aside class="space-y-5">
                    <section class="admin-panel overflow-hidden" aria-labelledby="recentDocumentsHeading">
                        <header class="student-documents-panel-heading">
                            <div><h3 id="recentDocumentsHeading">Recent Documents</h3><p>Latest demo-ready documents.</p></div>
                        </header>
                        <div id="recentDocumentList" class="student-documents-recent-list" aria-live="polite"></div>
                    </section>

                    <section class="admin-panel overflow-hidden" aria-labelledby="verifyDocumentHeading">
                        <header class="student-documents-panel-heading">
                            <div><h3 id="verifyDocumentHeading">Verify Document</h3><p>Check IDs in this demo session only.</p></div>
                        </header>
                        <form id="documentVerificationForm" class="student-documents-verify-form" novalidate>
                            <label for="documentVerificationInput">Document ID or verification code</label>
                            <input id="documentVerificationInput" type="text" maxlength="64" autocomplete="off" placeholder="e.g. SCL-2026-000072">
                            <button class="student-documents-outline-action mt-2 w-full" type="submit">Verify</button>
                        </form>
                        <div id="documentVerificationResult" class="student-documents-verification-result" role="status" aria-live="polite" hidden></div>
                        <p class="student-documents-verification-note">This is not connected to an institutional records system.</p>
                    </section>
                </aside>
            </div>

            <section class="admin-panel mt-5 min-w-0 overflow-hidden" aria-labelledby="myDocumentRequestsHeading">
                <header class="student-documents-panel-heading">
                    <div><h3 id="myDocumentRequestsHeading">My Document Requests</h3><p>Track request progress and open generated demo previews.</p></div>
                    <span id="requestRecordCount" class="student-documents-count-pill">0 requests</span>
                </header>
                <div class="student-documents-request-filters" aria-label="Filter document requests">
                    <label class="student-documents-search"><span class="sr-only">Search requests</span><img src="../icons/search-rounded.svg" alt="" aria-hidden="true"><input id="requestSearch" type="search" placeholder="Request ID, document ID or type"></label>
                    <label><span class="sr-only">Filter by request status</span><select id="requestStatusFilter"><option value="">All statuses</option><option>Draft</option><option>Submitted</option><option>Under Review</option><option>Approved</option><option>Ready</option><option>Issued</option><option>Rejected</option></select></label>
                    <label><span class="sr-only">Filter by document category</span><select id="requestCategoryFilter"><option value="">All categories</option></select></label>
                    <label><span class="sr-only">Request date from</span><input id="requestDateFrom" type="date" aria-label="Request date from"></label>
                    <label><span class="sr-only">Request date to</span><input id="requestDateTo" type="date" aria-label="Request date to"></label>
                    <label><span class="sr-only">Filter by academic year</span><select id="requestAcademicYearFilter"><option value="">All academic years</option><option>2026/27</option><option>2025/26</option></select></label>
                    <button id="clearRequestFilters" class="admin-filter-button" type="button">Clear Filters</button>
                </div>
                <div class="overflow-x-auto border-t border-[#e2e8ec]">
                    <table class="admin-student-table admin-directory-table student-documents-table">
                        <thead><tr><th>Request ID</th><th>Document Type</th><th>Request Date</th><th>Purpose</th><th>Status</th><th>Document ID</th><th>Actions</th></tr></thead>
                        <tbody id="documentRequestsBody"></tbody>
                    </table>
                </div>
                <div class="student-documents-table-footer"><p id="documentRequestResultCount" class="text-[9px] text-[#89949b]" aria-live="polite"></p><nav id="documentRequestPagination" class="admin-pagination" aria-label="Document request pages"></nav></div>
            </section>

            <p class="student-documents-footnote mt-4"><strong>Important:</strong> Every generated file is visibly marked as a prototype. Approval, signatures, seals and verification are not real institutional services.</p>
        </main>

        <footer class="mt-3 flex flex-col gap-3 border-t border-[#d7dfe4] bg-[#f8fafb]/65 px-6 py-4 text-[8px] text-[#7c8790] sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-center gap-1 whitespace-nowrap"><img src="../icons/school-filled.svg" class="size-3 shrink-0" alt="" aria-hidden="true">Yorkshire Institute of Management</p>
            <nav class="flex flex-wrap gap-x-6 gap-y-2"><a href="dashboard.php#portal-help" class="hover:text-[#234b67]">Student Help</a><a href="profile.php" class="hover:text-[#234b67]">Account Profile</a></nav>
            <span>Academic Letters • Demo</span>
        </footer>
    </div>

    <dialog class="schedule-modal student-documents-modal" id="documentRequestModal" aria-labelledby="documentRequestTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="documentRequestModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/certificate-32-regular.svg" alt="" width="22" height="22"></span><div><h2 id="documentRequestTitle">Request an Academic Document</h2><p>Complete this four-step frontend request. No server submission occurs.</p></div></header>
            <div class="student-documents-stepper" aria-label="Request steps"><span data-request-marker="1">1</span><i></i><span data-request-marker="2">2</span><i></i><span data-request-marker="3">3</span><i></i><span data-request-marker="4">4</span></div>
            <form id="documentRequestForm" novalidate>
                <section class="student-documents-request-step" data-request-step="1">
                    <h3>Step 1 · Select document type</h3>
                    <p>Pick the academic document you need.</p>
                    <label class="student-documents-field"><span>Document type</span><select id="requestDocumentType" name="documentType" required></select></label>
                    <div id="requestTypeSummary" class="student-documents-type-summary"></div>
                </section>
                <section class="student-documents-request-step" data-request-step="2" hidden>
                    <h3>Step 2 · Request details</h3>
                    <p>These details are used only to create a sample request in this browser session.</p>
                    <div class="student-documents-form-grid">
                        <label class="student-documents-field"><span>Student name</span><input id="requestStudentName" name="studentName" type="text" value="<?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                        <label class="student-documents-field"><span>Student ID</span><input id="requestStudentId" name="studentId" type="text" value="<?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>" readonly></label>
                        <label class="student-documents-field"><span>Programme</span><input id="requestProgramme" name="programme" type="text" readonly></label>
                        <label class="student-documents-field"><span>Academic year</span><select id="requestAcademicYear" name="academicYear" required><option>2026/27</option><option>2025/26</option></select></label>
                        <label class="student-documents-field student-documents-field-wide"><span>Purpose of request</span><input id="requestPurpose" name="purpose" type="text" maxlength="140" placeholder="Explain why you need this document" required></label>
                        <label class="student-documents-field"><span>Recipient / organisation <small>(if applicable)</small></span><input id="requestRecipient" name="recipient" type="text" maxlength="100" placeholder="Recipient or organisation"></label>
                        <label class="student-documents-field"><span>Country <small>(if applicable)</small></span><input id="requestCountry" name="country" type="text" maxlength="80" placeholder="Country"></label>
                        <label class="student-documents-field"><span>Delivery format</span><select id="requestDeliveryFormat" name="deliveryFormat" required><option value="Digital PDF">Digital PDF</option><option value="Printed Copy">Printed Copy</option><option value="Both">Both</option></select></label>
                        <label class="student-documents-field"><span>Deadline <small>(optional)</small></span><input id="requestDeadline" name="deadline" type="date"></label>
                        <label class="student-documents-field student-documents-field-wide"><span>Additional notes <small>(optional)</small></span><textarea id="requestNotes" name="notes" rows="3" maxlength="500" placeholder="Add context that may help with this demo request"></textarea></label>
                    </div>
                    <div id="internshipRequestFields" class="student-documents-special-fields" hidden>
                        <h4>Internship / placement information</h4>
                        <div class="student-documents-form-grid">
                            <label class="student-documents-field"><span>Organisation name</span><input id="requestInternshipOrganisation" type="text" maxlength="100" placeholder="Organisation"></label>
                            <label class="student-documents-field"><span>Contact person <small>(optional)</small></span><input id="requestInternshipContact" type="text" maxlength="100" placeholder="Contact person"></label>
                            <label class="student-documents-field student-documents-field-wide"><span>Internship period</span><input id="requestInternshipPeriod" type="text" maxlength="80" placeholder="e.g. Jan–Mar 2027"></label>
                        </div>
                    </div>
                    <div id="moduleRequestFields" class="student-documents-special-fields" hidden>
                        <h4>Completed module / course</h4>
                        <label class="student-documents-field"><span>Select completed sample course</span><select id="requestModule"></select></label>
                        <p id="requestModuleHint" class="student-documents-field-hint"></p>
                    </div>
                    <p id="referenceApprovalNotice" class="student-documents-approval-note" hidden><strong>Academic reference:</strong> This request requires academic approval. Submitting does not generate or imply a recommendation.</p>
                </section>
                <section class="student-documents-request-step" data-request-step="3" hidden>
                    <h3>Step 3 · Review request</h3>
                    <p>Check the details before submitting the sample request.</p>
                    <div id="requestReviewDetails" class="student-documents-review-grid"></div>
                    <p class="student-documents-inline-demo-note">The request status will be submitted in this frontend session only. Students cannot approve their own requests.</p>
                </section>
                <section class="student-documents-request-step" data-request-step="4" hidden>
                    <h3>Step 4 · Submit request</h3>
                    <div id="requestFinalReview" class="student-documents-final-review"></div>
                    <label class="student-documents-confirm-check"><input id="requestDemoConfirm" type="checkbox" required><span>I understand this is a frontend-only request and does not issue an official document.</span></label>
                </section>
                <p id="documentRequestFeedback" class="schedule-feedback" role="status" aria-live="polite"></p>
                <div class="schedule-actions student-documents-request-actions">
                    <button id="cancelDocumentRequest" class="schedule-cancel" type="button">Cancel</button>
                    <button id="requestStepBack" class="schedule-secondary" type="button" hidden>Back</button>
                    <button id="previewRequestDraft" class="schedule-secondary" type="button" hidden>Preview Watermarked Draft</button>
                    <button id="requestStepNext" class="schedule-save" type="button">Continue</button>
                    <button id="submitDocumentRequest" class="schedule-save" type="button" hidden>Submit Demo Request</button>
                </div>
            </form>
        </div>
    </dialog>

    <dialog class="schedule-modal student-documents-modal" id="requestSuccessModal" aria-labelledby="requestSuccessTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="requestSuccessModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon student-documents-success-icon"><img src="../icons/progress-check.svg" alt="" width="22" height="22"></span><div><h2 id="requestSuccessTitle">Request Submitted Successfully</h2><p>This is a sample request ID, not a server-side confirmation.</p></div></header>
            <div id="requestSuccessDetails" class="student-documents-success-details"></div>
            <div class="student-documents-inline-demo-note mt-4">The request has been added to My Document Requests for this browser session. Its status cannot be changed by the student.</div>
            <div class="schedule-actions"><button id="requestSuccessViewRequests" class="schedule-save" type="button">View Requests</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-documents-modal" id="requestDetailsModal" aria-labelledby="requestDetailsTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="requestDetailsModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/assignment-outline.svg" alt="" width="22" height="22"></span><div><h2 id="requestDetailsTitle">Request Details</h2><p>Read-only request information and processing timeline.</p></div></header>
            <div id="requestDetailsContent" class="schedule-details-grid"></div>
            <section class="student-documents-timeline-section"><h3>Processing Timeline</h3><div id="requestTimeline" class="student-documents-timeline"></div></section>
            <p id="requestDetailsApprovalNote" class="student-documents-approval-note" hidden></p>
            <div class="schedule-actions"><button id="requestGenerateDocument" class="schedule-save" type="button" hidden>Generate Demo Preview</button><button id="requestOpenDocument" class="schedule-secondary" type="button" hidden>Open Document Preview</button><button class="schedule-cancel" type="button" data-close-dialog="requestDetailsModal">Close</button></div>
        </div>
    </dialog>

    <dialog class="schedule-modal student-documents-preview-modal" id="documentPreviewModal" aria-labelledby="documentPreviewTitle">
        <div class="schedule-modal-content">
            <button class="schedule-modal-close" type="button" data-close-dialog="documentPreviewModal" aria-label="Close">&times;</button>
            <header><span class="schedule-modal-icon"><img src="../icons/certificate-32-regular.svg" alt="" width="22" height="22"></span><div><h2 id="documentPreviewTitle">Document Preview</h2><p id="documentPreviewSubtitle">Watermarked frontend demonstration.</p></div></header>
            <div id="documentPreviewBody" class="student-documents-preview-frame"></div>
            <p class="student-documents-preview-disclaimer">Prototype verification only. This preview is not an officially issued or independently verifiable document.</p>
            <div class="schedule-actions"><button id="printDocumentButton" class="schedule-secondary" type="button">Print / Save as PDF</button><button id="downloadDemoCopyButton" class="schedule-save" type="button">Download Demo Copy</button><button class="schedule-cancel" type="button" data-close-dialog="documentPreviewModal">Close</button></div>
        </div>
    </dialog>

    <div id="documentToast" class="schedule-toast hidden" role="status" aria-live="polite"></div>
    <section id="academicDocumentPrintSheet" class="student-documents-print-sheet" aria-hidden="true"></section>
</body>
</html>
