document.addEventListener('DOMContentLoaded', () => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);
    const today = new Date();
    const todayKey = toDateKey(today);
    const student = {
        name: $('#requestStudentName')?.value || 'Student Name',
        id: $('#requestStudentId')?.value || 'B-12345',
        programme: 'Business Management (sample profile)'
    };
    const academicYear = '2026/27';
    const courses = [
        { code: 'MGT401', title: 'Management Theory & Organizational Behavior', credits: 15, status: 'In Progress', completionDate: '', grade: 'Not recorded' },
        { code: 'ECON202', title: 'Macroeconomic Analysis', credits: 12, status: 'In Progress', completionDate: '', grade: 'Not recorded' },
        { code: 'LEAD305', title: 'Leadership Development', credits: 10, status: 'In Progress', completionDate: '', grade: 'Not recorded' },
        { code: 'FIN201', title: 'Corporate Finance & Risk', credits: 15, status: 'In Progress', completionDate: '', grade: 'Not recorded' },
        { code: 'COMM110', title: 'Business Communication', credits: 8, status: 'Completed', completionDate: '12 October (year not provided)', grade: 'Not recorded' },
        { code: 'MKT301', title: 'Strategic Marketing', credits: 12, status: 'Not Started', completionDate: '', grade: 'Not recorded' }
    ];
    const categories = [
        'Academic Records',
        'Student Status',
        'Internship / Employment',
        'Graduation & Completion',
        'Finance / Administration',
        'Visa / International',
        'Other Letters'
    ];
    const documentTypes = [
        { name: 'Official Academic Transcript', category: 'Academic Records', prefix: 'TRN', description: 'Formal transcript request; a demo copy can be generated only from an approved sample request.', turnaround: 'Requires sample approval', requiresApproval: true },
        { name: 'Unofficial Academic Transcript', category: 'Academic Records', prefix: 'UTR', description: 'Watermarked preview of the sample course record, with grades shown only when available.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Module Results Statement', category: 'Academic Records', prefix: 'MRS', description: 'Request a statement of recorded module results. Unrecorded marks remain blank.', turnaround: 'Demo: 3–5 business days' },
        { name: 'Module Completion Letter', category: 'Academic Records', prefix: 'MCL', description: 'Preview a completion letter for a completed course in the sample student record.', turnaround: 'Instant demo preview', previewable: true, completedCourseRequired: true },
        { name: 'Course Completion Letter', category: 'Academic Records', prefix: 'CCL', description: 'Watermarked sample confirming the completed Business Communication course only.', turnaround: 'Instant demo preview', previewable: true, completedCourseRequired: true },
        { name: 'Programme Completion Letter', category: 'Academic Records', prefix: 'PCL', description: 'Request a programme completion letter after institutional records are reviewed.', turnaround: 'Requires sample approval', requiresApproval: true },
        { name: 'Academic Progress Letter', category: 'Academic Records', prefix: 'APL', description: 'Watermarked summary of the sample courses and their current progress states.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Current Academic Status Letter', category: 'Academic Records', prefix: 'CAS', description: 'Sample current-status template; status values are illustrative, not verified.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Student Confirmation Letter', category: 'Student Status', prefix: 'SCL', description: 'Sample confirmation template for student-facing administrative needs.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Student Enrollment Letter', category: 'Student Status', prefix: 'ENR', description: 'Request a letter confirming enrolment details for a selected academic year.', turnaround: 'Demo: 2–4 business days' },
        { name: 'Registration Confirmation Letter', category: 'Student Status', prefix: 'REG', description: 'Request a sample registration status letter.', turnaround: 'Demo: 2–4 business days' },
        { name: 'Active Student Status Letter', category: 'Student Status', prefix: 'AST', description: 'Watermarked template using the sample active-student profile.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Study Confirmation Letter', category: 'Student Status', prefix: 'STC', description: 'Watermarked sample letter with study-period details from the demo profile.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Attendance Confirmation Letter', category: 'Student Status', prefix: 'ACL', description: 'Request an attendance statement; this page does not certify attendance.', turnaround: 'Requires records review' },
        { name: 'Internship Confirmation Letter', category: 'Internship / Employment', prefix: 'INT', description: 'Request a placement letter template. Any organisation details remain unverified.', turnaround: 'Demo: 3–5 business days' },
        { name: 'Internship Recommendation / Support Letter', category: 'Internship / Employment', prefix: 'IRS', description: 'Request a support letter; recommendations require academic approval.', turnaround: 'Requires academic approval', requiresApproval: true },
        { name: 'Industrial Training Letter', category: 'Internship / Employment', prefix: 'ITL', description: 'Request an industrial-training letter with placement details.', turnaround: 'Demo: 3–5 business days' },
        { name: 'Placement Confirmation Letter', category: 'Internship / Employment', prefix: 'PLC', description: 'Watermarked placement template; no placement is confirmed by this preview.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'Placement Completion Letter', category: 'Internship / Employment', prefix: 'PCL', description: 'Request a placement completion letter after records are reviewed.', turnaround: 'Requires sample approval' },
        { name: 'Employer Verification Letter', category: 'Internship / Employment', prefix: 'EVL', description: 'Request an employer-facing verification letter for review.', turnaround: 'Demo: 3–5 business days' },
        { name: 'Graduation Eligibility Letter', category: 'Graduation & Completion', prefix: 'GEL', description: 'Request a graduation eligibility review; no eligibility is assumed.', turnaround: 'Requires sample approval', requiresApproval: true },
        { name: 'Award Confirmation Letter', category: 'Graduation & Completion', prefix: 'AWL', description: 'Request a confirmation of an award recorded by the institution.', turnaround: 'Requires records review' },
        { name: 'Degree Confirmation Letter', category: 'Graduation & Completion', prefix: 'DCL', description: 'Request a degree confirmation letter. No award is represented in sample data.', turnaround: 'Requires records review' },
        { name: 'Graduation Status Letter', category: 'Graduation & Completion', prefix: 'GSL', description: 'Request a letter about graduation status.', turnaround: 'Demo: 3–5 business days' },
        { name: 'Completion Confirmation Letter', category: 'Graduation & Completion', prefix: 'CCL', description: 'Request a general course or programme completion confirmation.', turnaround: 'Requires records review' },
        { name: 'Fee Status Letter', category: 'Finance / Administration', prefix: 'FSL', description: 'Request a fee-status letter; no payment details are certified here.', turnaround: 'Demo: 2–4 business days' },
        { name: 'Payment Confirmation Letter', category: 'Finance / Administration', prefix: 'PAY', description: 'Request confirmation of a payment recorded by the finance office.', turnaround: 'Requires finance review' },
        { name: 'Tuition Fee Confirmation Letter', category: 'Finance / Administration', prefix: 'TFC', description: 'Request a tuition fee confirmation for administration purposes.', turnaround: 'Demo: 2–4 business days' },
        { name: 'Sponsorship Support Letter', category: 'Finance / Administration', prefix: 'SSL', description: 'Request a sponsorship support letter for institutional review.', turnaround: 'Requires finance review' },
        { name: 'Student Finance Statement', category: 'Finance / Administration', prefix: 'SFS', description: 'Request a finance statement; view the separate Payments section for sample account data.', turnaround: 'Requires finance review' },
        { name: 'Visa Support Letter', category: 'Visa / International', prefix: 'VIS', description: 'Request a visa-support letter with recipient and country details.', turnaround: 'Requires sample approval' },
        { name: 'Study Verification Letter', category: 'Visa / International', prefix: 'SVL', description: 'Request a study verification letter for external review.', turnaround: 'Requires records review' },
        { name: 'Student Status Letter for Embassy', category: 'Visa / International', prefix: 'EMB', description: 'Request an embassy-addressed student status letter.', turnaround: 'Requires sample approval' },
        { name: 'Academic Confirmation for Immigration', category: 'Visa / International', prefix: 'ACI', description: 'Request an immigration-purpose academic confirmation.', turnaround: 'Requires sample approval' },
        { name: 'Medium of Instruction Letter', category: 'Visa / International', prefix: 'MIL', description: 'Watermarked template only; the language of instruction is not verified by this demo.', turnaround: 'Instant demo preview', previewable: true },
        { name: 'English Medium Confirmation Letter', category: 'Visa / International', prefix: 'EMC', description: 'Request a language-of-instruction confirmation for institutional review.', turnaround: 'Requires records review' },
        { name: 'Academic Reference Letter', category: 'Other Letters', prefix: 'ARL', description: 'Request an academic reference. A lecturer must review and approve it; students cannot generate one directly.', turnaround: 'Requires academic approval', requiresApproval: true },
        { name: 'Custom Academic Letter Request', category: 'Other Letters', prefix: 'CAR', description: 'Describe a specific academic letter for student services to review.', turnaround: 'Requires sample review' },
        { name: 'General Student Services Letter', category: 'Other Letters', prefix: 'GSL', description: 'Request a general administrative letter for review.', turnaround: 'Demo: 2–4 business days' }
    ];
    const typeByName = new Map(documentTypes.map((type) => [type.name, type]));
    const usedIdentifiers = new Set([
        'REQ-2026-000141',
        'REQ-2026-000142',
        'REQ-2026-000143',
        'REQ-2026-000144',
        'SCL-2026-000072',
        'YI-4Q8M-91KP',
        'CCL-2026-000041',
        'YI-7M3N-4R8P'
    ]);
    const usedVerificationCodes = new Set(['YI-4Q8M-91KP', 'YI-7M3N-4R8P']);
    const identifierSequences = new Map();
    let verificationFallbackCounter = 0;
    let currentRequestStep = 1;
    let activeRequest = null;
    let activeDocument = null;
    let requestPage = 1;
    const requestsPerPage = 5;

    const requests = [
        {
            id: 'REQ-2026-000143',
            typeName: 'Student Confirmation Letter',
            requestDate: shiftDate(-2),
            purpose: 'Current enrolment confirmation for a personal application.',
            recipient: 'Admissions Office',
            country: '',
            notes: '',
            programme: student.programme,
            academicYear,
            deliveryFormat: 'Digital PDF',
            status: 'Ready',
            requestId: 'REQ-2026-000143',
            documentId: 'SCL-2026-000072',
            verificationCode: 'YI-4Q8M-91KP',
            issuedAt: shiftDate(-1),
            requiresApproval: false
        },
        {
            id: 'REQ-2026-000140',
            typeName: 'Course Completion Letter',
            requestDate: shiftDate(-7),
            purpose: 'Sample course completion record.',
            recipient: '',
            country: '',
            notes: '',
            programme: student.programme,
            academicYear: '2025/26',
            deliveryFormat: 'Digital PDF',
            status: 'Issued',
            requestId: 'REQ-2026-000140',
            documentId: 'CCL-2026-000041',
            verificationCode: 'YI-7M3N-4R8P',
            issuedAt: shiftDate(-5),
            requiresApproval: false,
            courseCode: 'COMM110',
            courseName: 'Business Communication',
            courseCredits: 8,
            completionDate: '12 October (year not provided)'
        },
        {
            id: 'REQ-2026-000144',
            typeName: 'Official Academic Transcript',
            requestDate: shiftDate(-1),
            purpose: 'University application sample.',
            recipient: 'Admissions Office',
            country: '',
            notes: 'Include the current academic year.',
            programme: student.programme,
            academicYear,
            deliveryFormat: 'Digital PDF',
            status: 'Approved',
            requestId: 'REQ-2026-000144',
            documentId: '',
            verificationCode: '',
            issuedAt: '',
            requiresApproval: true,
            approvalNote: 'Approved in the sample workflow only. This is not a real institutional decision.'
        },
        {
            id: 'REQ-2026-000141',
            typeName: 'Academic Reference Letter',
            requestDate: shiftDate(-4),
            purpose: 'Postgraduate study application sample.',
            recipient: 'Sample University Admissions',
            country: '',
            notes: 'Academic reference requires a lecturer review.',
            programme: student.programme,
            academicYear,
            deliveryFormat: 'Digital PDF',
            status: 'Under Review',
            requestId: 'REQ-2026-000141',
            documentId: '',
            verificationCode: '',
            issuedAt: '',
            requiresApproval: true,
            approvalNote: 'Requires academic approval. Students cannot create or approve a reference.'
        },
        {
            id: 'REQ-2026-000142',
            typeName: 'Fee Status Letter',
            requestDate: shiftDate(-6),
            purpose: 'Sample request for a fee status letter.',
            recipient: 'Student Services',
            country: '',
            notes: '',
            programme: student.programme,
            academicYear,
            deliveryFormat: 'Digital PDF',
            status: 'Submitted',
            requestId: 'REQ-2026-000142',
            documentId: '',
            verificationCode: '',
            issuedAt: '',
            requiresApproval: false
        }
    ];
    const generatedDocuments = [
        {
            documentId: 'SCL-2026-000072',
            verificationCode: 'YI-4Q8M-91KP',
            typeName: 'Student Confirmation Letter',
            category: 'Student Status',
            requestId: 'REQ-2026-000143',
            status: 'Ready',
            createdAt: shiftDate(-1),
            issuedAt: shiftDate(-1),
            data: {
                purpose: 'Current enrolment confirmation for a personal application.',
                recipient: 'Admissions Office',
                programme: student.programme,
                academicYear,
                deliveryFormat: 'Digital PDF'
            }
        },
        {
            documentId: 'CCL-2026-000041',
            verificationCode: 'YI-7M3N-4R8P',
            typeName: 'Course Completion Letter',
            category: 'Academic Records',
            requestId: 'REQ-2026-000140',
            status: 'Issued',
            createdAt: shiftDate(-5),
            issuedAt: shiftDate(-5),
            data: {
                purpose: 'Sample course completion record.',
                programme: student.programme,
                academicYear: '2025/26',
                deliveryFormat: 'Digital PDF',
                courseCode: 'COMM110',
                courseName: 'Business Communication',
                courseCredits: 8,
                completionDate: '12 October (year not provided)'
            }
        }
    ];

    function toDateKey(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function shiftDate(offsetDays) {
        const date = new Date();
        date.setDate(date.getDate() + offsetDays);
        return toDateKey(date);
    }

    function formatDate(value, options = { day: 'numeric', month: 'short', year: 'numeric' }) {
        if (!value) return '—';
        const date = new Date(`${value}T12:00:00`);
        return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('en-GB', options).format(date);
    }

    function getUniqueId(prefix) {
        const year = new Date().getFullYear();
        let sequence = identifierSequences.get(prefix) || 0;
        const matchingSequence = Array.from(usedIdentifiers)
            .filter((identifier) => identifier.startsWith(`${prefix}-`))
            .reduce((largest, identifier) => {
                const match = identifier.match(/-(\d{6})$/);
                return match ? Math.max(largest, Number(match[1])) : largest;
            }, sequence);
        sequence = matchingSequence;
        let identifier;
        do {
            sequence += 1;
            identifier = `${prefix}-${year}-${String(sequence).padStart(6, '0')}`;
        } while (usedIdentifiers.has(identifier));
        identifierSequences.set(prefix, sequence);
        usedIdentifiers.add(identifier);
        return identifier;
    }

    function getVerificationCode() {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let attempt = 0;
        while (attempt < 20) {
            let code = '';
            if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
                const randomValues = new Uint32Array(8);
                window.crypto.getRandomValues(randomValues);
                code = Array.from(randomValues, (value) => alphabet[value % alphabet.length]).join('');
            } else {
                verificationFallbackCounter += 1;
                const entropy = `${Date.now().toString(36)}${verificationFallbackCounter.toString(36)}`.toUpperCase();
                code = entropy.replace(/[^A-Z0-9]/g, '').padStart(8, '0').slice(-8);
            }
            const formatted = `YI-${code.slice(0, 4)}-${code.slice(4)}`;
            if (!usedVerificationCodes.has(formatted)) {
                usedVerificationCodes.add(formatted);
                return formatted;
            }
            attempt += 1;
        }
        verificationFallbackCounter += 1;
        const fallback = `YI-${Date.now().toString(36).toUpperCase().slice(-4)}-${verificationFallbackCounter.toString(36).toUpperCase().padStart(4, '0')}`;
        usedVerificationCodes.add(fallback);
        return fallback;
    }

    function openDialog(dialog) {
        if (dialog && !dialog.open) dialog.showModal();
    }

    function closeDialog(dialog) {
        if (dialog?.open) dialog.close();
    }

    function showToast(message) {
        const toast = $('#documentToast');
        toast.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('is-visible');
        window.clearTimeout(showToast.timeoutId);
        showToast.timeoutId = window.setTimeout(() => {
            toast.classList.remove('is-visible');
            window.setTimeout(() => toast.classList.add('hidden'), 180);
        }, 2800);
    }

    function getStatusClass(status) {
        return `student-documents-status-${String(status || '').toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;
    }

    function getType(name) {
        return typeByName.get(name) || { name, category: 'Other Letters', prefix: 'DOC' };
    }

    function populateCategorySelect(select) {
        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = category;
            option.textContent = category;
            select.appendChild(option);
        });
    }

    function renderCatalogue() {
        const searchTerm = $('#catalogueSearch').value.trim().toLowerCase();
        const categoryFilter = $('#catalogueCategoryFilter').value;
        const visibleTypes = documentTypes.filter((type) => {
            const matchesSearch = `${type.name} ${type.description} ${type.category}`.toLowerCase().includes(searchTerm);
            return matchesSearch && (!categoryFilter || type.category === categoryFilter);
        });
        const catalogue = $('#documentCatalogue');
        catalogue.innerHTML = categories.map((category) => {
            const categoryTypes = visibleTypes.filter((type) => type.category === category);
            if (!categoryTypes.length) return '';
            return `<section class="student-documents-category" aria-label="${escapeHTML(category)}">
                <h4>${escapeHTML(category)} <span>${categoryTypes.length}</span></h4>
                <div class="student-documents-card-grid">${categoryTypes.map((type) => {
                    const previewAction = type.previewable;
                    const approvalLabel = type.requiresApproval ? '<span class="student-documents-approval-tag">Approval required</span>' : '';
                    return `<article class="student-document-type-card">
                        <div class="student-document-card-top"><span class="student-document-type-icon"><img src="../icons/${type.category === 'Academic Records' ? 'book-outline.svg' : 'certificate-32-regular.svg'}" alt="" aria-hidden="true"></span><span class="student-document-category-tag">${escapeHTML(category)}</span></div>
                        <h5>${escapeHTML(type.name)}</h5>
                        <p>${escapeHTML(type.description)}</p>
                        <div class="student-document-card-meta"><span>${escapeHTML(type.turnaround || 'Sample request')}</span>${approvalLabel}</div>
                        <button class="${previewAction ? 'student-documents-outline-action' : 'student-documents-card-action'}" type="button" data-document-action="${previewAction ? 'preview' : 'request'}" data-document-type="${escapeHTML(type.name)}">${previewAction ? 'Generate Preview' : 'Request Document'}</button>
                    </article>`;
                }).join('')}</div>
            </section>`;
        }).join('');
        $('#catalogueEmptyState').classList.toggle('hidden', visibleTypes.length > 0);
    }

    function renderSummary() {
        $('#totalDocumentRequests').textContent = String(requests.length);
        $('#underReviewDocumentRequests').textContent = String(requests.filter((request) => request.status === 'Under Review').length);
        $('#readyDocumentCount').textContent = String(requests.filter((request) => ['Ready', 'Issued'].includes(request.status)).length);
        $('#issuedDocumentCount').textContent = String(generatedDocuments.filter((document) => document.status === 'Issued').length);
    }

    function matchesRequestFilters(request) {
        const search = $('#requestSearch').value.trim().toLowerCase();
        const type = getType(request.typeName);
        const searchMatches = !search || [request.id, request.documentId, request.typeName, request.purpose]
            .some((value) => String(value || '').toLowerCase().includes(search));
        const statusMatches = !$('#requestStatusFilter').value || request.status === $('#requestStatusFilter').value;
        const categoryMatches = !$('#requestCategoryFilter').value || type.category === $('#requestCategoryFilter').value;
        const dateFrom = $('#requestDateFrom').value;
        const dateTo = $('#requestDateTo').value;
        const dateMatches = (!dateFrom || request.requestDate >= dateFrom) && (!dateTo || request.requestDate <= dateTo);
        const yearMatches = !$('#requestAcademicYearFilter').value || request.academicYear === $('#requestAcademicYearFilter').value;
        return searchMatches && statusMatches && categoryMatches && dateMatches && yearMatches;
    }

    function renderRequestPagination(totalPages) {
        const pagination = $('#documentRequestPagination');
        if (totalPages <= 1) {
            pagination.innerHTML = '';
            return;
        }
        let markup = `<button type="button" data-request-page="${requestPage - 1}" ${requestPage === 1 ? 'disabled' : ''} aria-label="Previous page">‹</button>`;
        for (let page = 1; page <= totalPages; page += 1) {
            markup += `<button type="button" data-request-page="${page}" class="${page === requestPage ? 'active' : ''}" aria-label="Page ${page}" aria-current="${page === requestPage ? 'page' : 'false'}">${page}</button>`;
        }
        markup += `<button type="button" data-request-page="${requestPage + 1}" ${requestPage === totalPages ? 'disabled' : ''} aria-label="Next page">›</button>`;
        pagination.innerHTML = markup;
    }

    function renderRequests() {
        const filtered = requests.filter(matchesRequestFilters).sort((a, b) => b.requestDate.localeCompare(a.requestDate) || b.id.localeCompare(a.id));
        const totalPages = Math.max(1, Math.ceil(filtered.length / requestsPerPage));
        requestPage = Math.min(requestPage, totalPages);
        const pageItems = filtered.slice((requestPage - 1) * requestsPerPage, requestPage * requestsPerPage);
        const tbody = $('#documentRequestsBody');
        tbody.innerHTML = pageItems.map((request) => {
            const category = getType(request.typeName).category;
            return `<tr>
                <td><strong class="admin-id">${escapeHTML(request.id)}</strong></td>
                <td><strong>${escapeHTML(request.typeName)}</strong><small>${escapeHTML(category)}</small></td>
                <td>${escapeHTML(formatDate(request.requestDate))}</td>
                <td class="student-documents-purpose-cell">${escapeHTML(request.purpose || '—')}</td>
                <td><span class="student-documents-status ${getStatusClass(request.status)}">${escapeHTML(request.status)}</span></td>
                <td>${request.documentId ? `<span class="student-documents-document-id">${escapeHTML(request.documentId)}</span>` : '<span class="student-documents-muted">—</span>'}</td>
                <td><button class="student-documents-row-action" type="button" data-request-id="${escapeHTML(request.id)}">View Details</button></td>
            </tr>`;
        }).join('');
        if (!pageItems.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="student-documents-no-rows">No document requests match these filters.</td></tr>';
        }
        const start = filtered.length ? (requestPage - 1) * requestsPerPage + 1 : 0;
        const end = Math.min(requestPage * requestsPerPage, filtered.length);
        $('#documentRequestResultCount').textContent = `Showing ${start}–${end} of ${filtered.length} requests`;
        $('#requestRecordCount').textContent = `${filtered.length} ${filtered.length === 1 ? 'request' : 'requests'}`;
        renderRequestPagination(totalPages);
        renderSummary();
    }

    function renderRecentDocuments() {
        const recent = [...generatedDocuments].sort((a, b) => (b.createdAt || '').localeCompare(a.createdAt || '')).slice(0, 4);
        const container = $('#recentDocumentList');
        container.innerHTML = recent.length ? recent.map((document) => `
            <article class="student-documents-recent-item">
                <span class="student-documents-recent-icon"><img src="../icons/certificate-32-regular.svg" alt="" aria-hidden="true"></span>
                <div class="min-w-0 flex-1"><strong>${escapeHTML(document.typeName)}</strong><small>${escapeHTML(document.documentId)}</small><small>${document.status === 'Preview only' ? 'Preview date' : 'Issue date'}: ${escapeHTML(formatDate(document.issuedAt || document.createdAt))}</small><span class="student-documents-status ${getStatusClass(document.status)}">${escapeHTML(document.status)}</span></div>
                <button type="button" class="student-documents-icon-action" data-open-document="${escapeHTML(document.documentId)}" aria-label="Open ${escapeHTML(document.typeName)} preview"><img src="../icons/arrow-head.svg" alt="" aria-hidden="true"></button>
            </article>
        `).join('') : '<p class="student-documents-empty-inline">No demo documents generated yet.</p>';
    }

    function renderAll() {
        renderRequests();
        renderRecentDocuments();
    }

    function setRequestTypeDetails() {
        const type = getType($('#requestDocumentType').value);
        $('#requestTypeSummary').innerHTML = `<strong>${escapeHTML(type.name)}</strong><span>${escapeHTML(type.category)}</span><p>${escapeHTML(type.description)}</p><small>${escapeHTML(type.turnaround || 'Sample request')}</small>`;
        const isInternship = type.category === 'Internship / Employment';
        const isCompletion = Boolean(type.completedCourseRequired) || ['Module Completion Letter', 'Course Completion Letter'].includes(type.name);
        const isReference = type.name === 'Academic Reference Letter';
        $('#internshipRequestFields').hidden = !isInternship;
        $('#moduleRequestFields').hidden = !isCompletion;
        $('#referenceApprovalNotice').hidden = !isReference;
        $('#requestInternshipOrganisation').required = isInternship;
        $('#requestInternshipPeriod').required = isInternship;
        $('#requestModule').required = isCompletion;
        const completedCourses = courses.filter((course) => course.status === 'Completed');
        $('#requestModule').innerHTML = completedCourses.length
            ? completedCourses.map((course) => `<option value="${escapeHTML(course.code)}">${escapeHTML(course.title)} (${escapeHTML(course.code)})</option>`).join('')
            : '<option value="">No completed sample course available</option>';
        $('#requestModuleHint').textContent = completedCourses.length
            ? 'Only completed courses from the sample profile are selectable. Results and grades are not invented.'
            : 'No completed courses are available in the sample profile.';
    }

    function openRequestFlow(typeName = '') {
        const form = $('#documentRequestForm');
        form.reset();
        $('#requestStudentName').value = student.name;
        $('#requestStudentId').value = student.id;
        $('#requestProgramme').value = student.programme;
        $('#requestAcademicYear').value = academicYear;
        $('#requestDocumentType').value = typeName || documentTypes[0].name;
        $('#requestDemoConfirm').checked = false;
        $('#documentRequestFeedback').textContent = '';
        currentRequestStep = 1;
        setRequestTypeDetails();
        showRequestStep(1);
        openDialog($('#documentRequestModal'));
    }

    function showRequestStep(step) {
        currentRequestStep = step;
        $$('[data-request-step]').forEach((section) => {
            section.hidden = Number(section.dataset.requestStep) !== step;
        });
        $$('[data-request-marker]').forEach((marker) => {
            const markerStep = Number(marker.dataset.requestMarker);
            marker.classList.toggle('is-current', markerStep === step);
            marker.classList.toggle('is-complete', markerStep < step);
        });
        $('#requestStepBack').hidden = step === 1;
        $('#requestStepNext').hidden = step === 4;
        $('#submitDocumentRequest').hidden = step !== 4;
        $('#previewRequestDraft').hidden = step !== 3 || !/internship|placement|industrial training|employer/i.test($('#requestDocumentType').value);
        $('#documentRequestFeedback').textContent = '';
        if (step === 3) renderRequestReview();
        if (step === 4) renderFinalRequestReview();
    }

    function validateRequestDetails() {
        const type = getType($('#requestDocumentType').value);
        if (!$('#requestPurpose').value.trim()) return 'Enter the purpose of this request.';
        if (!$('#requestAcademicYear').value) return 'Choose an academic year.';
        if (!$('#requestDeliveryFormat').value) return 'Choose a delivery format.';
        if (type.category === 'Internship / Employment') {
            if (!$('#requestInternshipOrganisation').value.trim()) return 'Enter the internship or placement organisation.';
            if (!$('#requestInternshipPeriod').value.trim()) return 'Enter the internship or placement period.';
        }
        if (type.completedCourseRequired && !$('#requestModule').value) return 'Select a completed sample course.';
        return '';
    }

    function getRequestFormData() {
        const type = getType($('#requestDocumentType').value);
        const course = courses.find((item) => item.code === $('#requestModule').value);
        return {
            typeName: type.name,
            category: type.category,
            purpose: $('#requestPurpose').value.trim(),
            recipient: $('#requestRecipient').value.trim(),
            country: $('#requestCountry').value.trim(),
            notes: $('#requestNotes').value.trim(),
            programme: $('#requestProgramme').value.trim(),
            academicYear: $('#requestAcademicYear').value,
            deliveryFormat: $('#requestDeliveryFormat').value,
            deadline: $('#requestDeadline').value,
            organisation: $('#requestInternshipOrganisation').value.trim(),
            contactPerson: $('#requestInternshipContact').value.trim(),
            internshipPeriod: $('#requestInternshipPeriod').value.trim(),
            courseCode: course?.code || '',
            courseName: course?.title || '',
            courseCredits: course?.credits || 0,
            studentName: student.name,
            studentId: student.id
        };
    }

    function renderRequestReview() {
        const data = getRequestFormData();
        const rows = [
            ['Document', data.typeName],
            ['Category', data.category],
            ['Student', `${data.studentName} · ${data.studentId}`],
            ['Programme', data.programme],
            ['Academic year', data.academicYear],
            ['Purpose', data.purpose],
            ['Recipient / organisation', data.recipient || data.organisation || 'Not specified'],
            ['Country', data.country || 'Not specified'],
            ['Delivery format', data.deliveryFormat],
            ['Completed course', data.courseName ? `${data.courseName} (${data.courseCode})` : 'Not applicable'],
            ['Deadline', data.deadline ? formatDate(data.deadline) : 'Not specified']
        ];
        $('#requestReviewDetails').innerHTML = rows.map(([label, value]) => `<div><span>${escapeHTML(label)}</span><strong>${escapeHTML(value)}</strong></div>`).join('');
    }

    function renderFinalRequestReview() {
        const data = getRequestFormData();
        $('#requestFinalReview').innerHTML = `<strong>${escapeHTML(data.typeName)}</strong><p>Purpose: ${escapeHTML(data.purpose)}</p><p>Student ID: ${escapeHTML(data.studentId)} · Academic year: ${escapeHTML(data.academicYear)}</p><p>Request state after submission: <b>Submitted</b>. Any approval is simulated and controlled by the institution, not the student.</p>`;
    }

    function submitRequest() {
        const type = getType($('#requestDocumentType').value);
        const data = getRequestFormData();
        const request = {
            ...data,
            id: getUniqueId('REQ'),
            requestId: '',
            requestDate: todayKey,
            status: 'Submitted',
            documentId: '',
            verificationCode: '',
            issuedAt: '',
            requiresApproval: Boolean(type.requiresApproval),
            approvalNote: type.requiresApproval ? 'This request requires an institutional review. No approval is implied by submission.' : ''
        };
        request.requestId = request.id;
        requests.unshift(request);
        closeDialog($('#documentRequestModal'));
        renderAll();
        $('#requestSuccessDetails').innerHTML = `<p>Your request is recorded in this browser session.</p><strong>${escapeHTML(request.id)}</strong><p>${escapeHTML(request.typeName)} · ${escapeHTML(formatDate(request.requestDate))}</p><p class="student-documents-success-status"><span class="student-documents-status student-documents-status-submitted">Submitted</span></p>`;
        openDialog($('#requestSuccessModal'));
    }

    function addGeneratedDocument(documentRecord) {
        generatedDocuments.unshift(documentRecord);
        if (documentRecord.documentId) usedIdentifiers.add(documentRecord.documentId);
        if (documentRecord.transcriptId) usedIdentifiers.add(documentRecord.transcriptId);
        if (documentRecord.verificationCode) usedVerificationCodes.add(documentRecord.verificationCode);
    }

    function createPreview(typeName, data = {}, request = null) {
        const type = getType(typeName);
        const documentId = getUniqueId(type.prefix || 'DOC');
        const isTranscript = /transcript/i.test(typeName);
        const transcriptId = isTranscript ? getUniqueId('TRN') : '';
        const documentRecord = {
            documentId,
            transcriptId,
            verificationCode: getVerificationCode(),
            typeName,
            category: type.category,
            requestId: request?.id || '',
            status: request ? 'Ready' : 'Preview only',
            createdAt: todayKey,
            issuedAt: request ? todayKey : '',
            data: { ...data },
            isPreview: !request
        };
        addGeneratedDocument(documentRecord);
        if (request) {
            request.status = 'Ready';
            request.documentId = documentId;
            request.transcriptId = transcriptId;
            request.verificationCode = documentRecord.verificationCode;
            request.issuedAt = todayKey;
        }
        renderAll();
        openDocumentPreview(documentRecord);
        return documentRecord;
    }

    function makeDemoPreview(typeName) {
        const type = getType(typeName);
        const data = {
            studentName: student.name,
            studentId: student.id,
            programme: student.programme,
            academicYear,
            purpose: `Sample ${typeName.toLowerCase()} preview`,
            deliveryFormat: 'Digital PDF',
            recipient: '',
            country: '',
            organisation: '',
            contactPerson: '',
            internshipPeriod: '',
            courseCode: '',
            courseName: '',
            courseCredits: 0
        };
        if (type.completedCourseRequired || ['Module Completion Letter', 'Course Completion Letter'].includes(typeName)) {
            const completedCourse = courses.find((course) => course.status === 'Completed');
            if (!completedCourse) {
                showToast('No completed sample course is available for this preview.');
                return;
            }
            data.courseCode = completedCourse.code;
            data.courseName = completedCourse.title;
            data.courseCredits = completedCourse.credits;
            data.completionDate = completedCourse.completionDate;
        }
        if (/internship|placement/i.test(typeName)) {
            data.organisation = 'Not supplied in this template preview';
            data.internshipPeriod = 'Not supplied';
            data.purpose = 'Placement template preview only; no placement is confirmed.';
        }
        if (/instruction/i.test(typeName)) {
            data.instructionLanguage = 'Not verified in the sample profile';
        }
        const record = createPreview(typeName, data);
        showToast('Watermarked demo preview generated.');
        return record;
    }

    function generateDocumentForRequest(request) {
        if (!request || request.status !== 'Approved') return;
        const data = {
            ...request,
            studentName: student.name,
            studentId: student.id
        };
        const type = getType(request.typeName);
        if (/academic reference/i.test(request.typeName) || type.requiresApproval && request.status !== 'Approved') {
            showToast('This document requires institutional approval.');
            return;
        }
        closeDialog($('#requestDetailsModal'));
        createPreview(request.typeName, data, request);
        showToast('Approved sample request converted to a watermarked demo preview.');
    }

    function getDocumentBody(documentRecord) {
        const data = documentRecord.data || {};
        const typeName = documentRecord.typeName;
        if (/transcript/i.test(typeName)) {
            const rows = courses.map((course) => `<tr><td>${escapeHTML(course.code)}</td><td>${escapeHTML(course.title)}</td><td>${escapeHTML(course.credits)}</td><td>${escapeHTML(course.status)}</td><td>${escapeHTML(course.grade)}</td></tr>`).join('');
            const creditsCompleted = courses.filter((course) => course.status === 'Completed').reduce((total, course) => total + course.credits, 0);
            return `<p class="student-document-lead">Sample course record for ${escapeHTML(student.name)} (${escapeHTML(student.id)}).</p>
                <div class="student-document-summary-grid"><div><small>Programme</small><strong>${escapeHTML(student.programme)}</strong></div><div><small>Academic year</small><strong>${escapeHTML(data.academicYear || academicYear)}</strong></div><div><small>Sample credits completed</small><strong>${creditsCompleted}</strong></div><div><small>GPA / classification</small><strong>Not available in sample data</strong></div></div>
                <div class="student-document-table-wrap"><table class="student-document-transcript-table"><thead><tr><th>Code</th><th>Course</th><th>Credits</th><th>Progress</th><th>Result</th></tr></thead><tbody>${rows}</tbody></table></div>
                <p class="student-document-note">A dash or “Not recorded” means no grade is present in the sample data. Credit totals above cover only the listed demo courses and are not an official credit audit.</p>`;
        }
        if (/completion letter/i.test(typeName)) {
            const completedCourse = courses.find((course) => course.code === data.courseCode) || courses.find((course) => course.status === 'Completed');
            return `<p class="student-document-lead">This simulated template reflects the following completed sample course:</p>
                <div class="student-document-highlight"><small>COURSE</small><strong>${escapeHTML(data.courseName || completedCourse?.title || 'Not available')}</strong><span>${escapeHTML(data.courseCode || completedCourse?.code || '—')} · ${escapeHTML(data.courseCredits || completedCourse?.credits || '—')} sample credits</span></div>
                <p>Sample completion date: <strong>${escapeHTML(data.completionDate || completedCourse?.completionDate || 'Not available')}</strong>.</p>
                <p>This text is generated from a prototype course list. It does not certify a qualification, award or official completion record.</p>`;
        }
        if (/internship|placement|industrial training|employer/i.test(typeName)) {
            const organisation = data.organisation || 'Not supplied (template only)';
            return `<p class="student-document-lead">This is a non-verified placement letter template. It does not confirm that an internship or placement exists.</p>
                <div class="student-document-summary-grid"><div><small>Organisation</small><strong>${escapeHTML(organisation)}</strong></div><div><small>Contact</small><strong>${escapeHTML(data.contactPerson || 'Not supplied')}</strong></div><div><small>Period</small><strong>${escapeHTML(data.internshipPeriod || 'Not supplied')}</strong></div><div><small>Student</small><strong>${escapeHTML(student.name)} · ${escapeHTML(student.id)}</strong></div></div>
                <p>Any institution or employer must independently confirm the information before relying on it. This watermarked sample is not a placement confirmation or recommendation.</p>`;
        }
        if (/instruction/i.test(typeName)) {
            return `<p class="student-document-lead">This simulated template illustrates a medium-of-instruction letter layout.</p>
                <div class="student-document-highlight"><small>LANGUAGE OF INSTRUCTION</small><strong>${escapeHTML(data.instructionLanguage || 'Not verified in the sample profile')}</strong></div>
                <p>No language of instruction is certified by this prototype. Confirm details with the institute before use.</p>`;
        }
        const purpose = data.purpose || `Sample ${typeName.toLowerCase()} template`;
        const recipient = data.recipient || 'To whom it may concern';
        return `<p class="student-document-lead">${escapeHTML(recipient)},</p>
            <p>This is a watermarked ${escapeHTML(typeName.toLowerCase())} template created from the Yorkshire Institute student portal demo profile. It is not an official confirmation of enrolment, academic standing, attendance, fees, graduation or any other institutional record.</p>
            <div class="student-document-summary-grid"><div><small>Student</small><strong>${escapeHTML(student.name)}</strong></div><div><small>Student ID</small><strong>${escapeHTML(student.id)}</strong></div><div><small>Programme</small><strong>${escapeHTML(data.programme || student.programme)}</strong></div><div><small>Academic year</small><strong>${escapeHTML(data.academicYear || academicYear)}</strong></div></div>
            <p><strong>Purpose entered:</strong> ${escapeHTML(purpose)}</p>
            ${data.country ? `<p><strong>Country:</strong> ${escapeHTML(data.country)}</p>` : ''}
            <p>Institutional status, dates and supporting details must be verified by authorised staff. No signature or official seal is provided in this demo.</p>`;
    }

    function renderDocumentHTML(documentRecord) {
        const transcriptLine = documentRecord.transcriptId
            ? `<div><small>Transcript ID</small><strong>${escapeHTML(documentRecord.transcriptId)}</strong></div>`
            : '';
        const qrCells = [0, 1, 0, 1, 1, 0, 1, 0, 1, 1, 1, 0, 0, 1, 0, 1, 0, 1, 1, 1, 0, 0, 1, 0, 1];
        const qrPlaceholder = `<span class="student-document-qr" role="img" aria-label="Decorative demo placeholder, not a scannable QR code">${qrCells.map((cell) => `<i class="${cell ? 'is-filled' : ''}"></i>`).join('')}</span>`;
        return `<article class="student-document-paper">
            <div class="student-document-watermark" aria-hidden="true">DEMO · NOT OFFICIAL</div>
            <div class="student-document-paper-header"><div><span class="student-document-institution">YORKSHIRE INSTITUTE</span><small>STUDENT SERVICES · SAMPLE TEMPLATE</small></div><span class="student-document-demo-stamp">DEMO<br>ONLY</span></div>
            <div class="student-document-paper-rule"></div>
            <div class="student-document-id-strip"><div><small>Document ID</small><strong>${escapeHTML(documentRecord.documentId)}</strong></div>${transcriptLine}<div><small>Verification code</small><strong>${escapeHTML(documentRecord.verificationCode)}</strong></div></div>
            <h1>${escapeHTML(documentRecord.typeName)}</h1>
            <p class="student-document-issued-line">${documentRecord.status === 'Preview only' ? 'Generated as a frontend preview' : 'Sample document date'} · ${escapeHTML(formatDate(documentRecord.issuedAt || documentRecord.createdAt))}</p>
            <div class="student-document-content">${getDocumentBody(documentRecord)}</div>
            <div class="student-document-signature-row"><div><span class="student-document-signature-line"></span><strong>Authorised Signatory</strong><small>Placeholder · no real signature</small></div><div class="student-document-verification-block">${qrPlaceholder}<small>Decorative placeholder<br>Not scannable</small></div></div>
            <div class="student-document-paper-footer"><strong>DEMO ONLY — NOT AN OFFICIAL UNIVERSITY DOCUMENT</strong><span>Generated in this browser session. No institutional approval, signature, seal or verification is represented.</span></div>
        </article>`;
    }

    function openDocumentPreview(documentRecord) {
        activeDocument = documentRecord;
        $('#documentPreviewTitle').textContent = documentRecord.typeName;
        $('#documentPreviewSubtitle').textContent = documentRecord.status === 'Preview only'
            ? 'Demo preview only · not issued or approved.'
            : `${documentRecord.status} sample record · not an official institutional document.`;
        $('#documentPreviewBody').innerHTML = renderDocumentHTML(documentRecord);
        $('#academicDocumentPrintSheet').innerHTML = renderDocumentHTML(documentRecord);
        openDialog($('#documentPreviewModal'));
    }

    function showRequestDetails(request) {
        activeRequest = request;
        const details = [
            ['Request ID', request.id],
            ['Document type', request.typeName],
            ['Category', getType(request.typeName).category],
            ['Request date', formatDate(request.requestDate)],
            ['Status', request.status],
            ['Purpose', request.purpose || '—'],
            ['Programme', request.programme || student.programme],
            ['Academic year', request.academicYear || academicYear],
            ['Delivery format', request.deliveryFormat || '—'],
            ['Recipient / organisation', request.recipient || request.organisation || '—'],
            ['Country', request.country || '—'],
            ['Document ID', request.documentId || 'Not generated'],
            ['Verification code', request.verificationCode || 'Not generated']
        ];
        $('#requestDetailsContent').innerHTML = details.map(([label, value]) => `<div class="schedule-detail-item"><span>${escapeHTML(label)}</span><strong>${escapeHTML(value)}</strong></div>`).join('');
        $('#requestDetailsApprovalNote').hidden = !request.approvalNote;
        $('#requestDetailsApprovalNote').innerHTML = request.approvalNote ? `<strong>Review note:</strong> ${escapeHTML(request.approvalNote)}` : '';
        const stages = ['Requested', 'Under Review', 'Approved', 'Generated', 'Ready to Download'];
        let completedStages = 0;
        if (['Submitted', 'Under Review', 'Approved', 'Ready', 'Issued', 'Rejected'].includes(request.status)) completedStages = 1;
        if (['Under Review', 'Approved', 'Ready', 'Issued', 'Rejected'].includes(request.status)) completedStages = 2;
        if (['Approved', 'Ready', 'Issued'].includes(request.status)) completedStages = 3;
        if (['Ready', 'Issued'].includes(request.status)) completedStages = 5;
        $('#requestTimeline').innerHTML = stages.map((stage, index) => {
            const done = index < completedStages;
            const current = index === completedStages && !['Ready', 'Issued', 'Rejected'].includes(request.status);
            const rejected = request.status === 'Rejected' && index === 2;
            return `<div class="student-documents-timeline-step ${done ? 'is-complete' : ''} ${current ? 'is-current' : ''} ${rejected ? 'is-rejected' : ''}"><span>${done ? '✓' : rejected ? '!' : String(index + 1)}</span><strong>${escapeHTML(rejected ? 'Review closed' : stage)}</strong><small>${done ? 'Completed in sample workflow' : current ? 'Current sample status' : 'Not reached'}</small></div>`;
        }).join('');
        $('#requestGenerateDocument').hidden = request.status !== 'Approved' || /academic reference/i.test(request.typeName);
        $('#requestOpenDocument').hidden = !request.documentId;
        openDialog($('#requestDetailsModal'));
    }

    function verifyDocument(rawValue) {
        const value = rawValue.trim().toUpperCase();
        const result = $('#documentVerificationResult');
        if (!value) {
            result.hidden = false;
            result.innerHTML = '<div class="student-documents-verification-error"><strong>Enter a document ID or verification code.</strong></div>';
            return;
        }
        const match = generatedDocuments.find((item) => item.documentId.toUpperCase() === value
            || item.transcriptId?.toUpperCase() === value
            || item.verificationCode.toUpperCase() === value);
        if (!match) {
            result.hidden = false;
            result.innerHTML = `<div class="student-documents-verification-error"><strong>No matching demo document was found.</strong><span>Only records generated in this browser session can be checked.</span></div>`;
            return;
        }
        result.hidden = false;
        result.innerHTML = `<div class="student-documents-verification-found"><strong>Demo record found</strong><span>${escapeHTML(match.typeName)}</span><small>Document ID: ${escapeHTML(match.documentId)}</small><small>Status: ${escapeHTML(match.status)} · ${escapeHTML(formatDate(match.issuedAt || match.createdAt))}</small><small>This is not an official or external verification.</small><button type="button" class="student-documents-row-action mt-2" data-open-document="${escapeHTML(match.documentId)}">Open Demo Preview</button></div>`;
    }

    function downloadDemoCopy() {
        if (!activeDocument) return;
        const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${escapeHTML(activeDocument.typeName)} - Demo Only</title><style>
            *{box-sizing:border-box}body{margin:0;padding:32px;background:#edf1f3;color:#26343d;font:14px/1.5 Arial,sans-serif}.paper{position:relative;max-width:820px;margin:auto;padding:44px;background:white;border:1px solid #d5dde2;overflow:hidden}.watermark{position:absolute;top:48%;left:5%;width:90%;transform:rotate(-25deg);text-align:center;color:rgba(185,65,58,.12);font-size:50px;font-weight:800;letter-spacing:5px;pointer-events:none}.header{display:flex;justify-content:space-between;border-bottom:3px solid #28485e;padding-bottom:18px}.brand{font-weight:800;letter-spacing:2px;color:#23455b}.brand small{display:block;color:#71808a;font-size:10px;letter-spacing:1px}.stamp{border:2px solid #bd554e;color:#a23f39;padding:6px 12px;font-weight:800;text-align:center}.ids{display:flex;gap:24px;padding:14px 0;border-bottom:1px solid #d9e0e4;font-size:10px}.ids div{flex:1}.ids small,.summary small{display:block;color:#77848d}.ids strong{word-break:break-all}.paper h1{margin-top:24px;font-size:24px}.content{position:relative;z-index:1}.summary{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:18px 0}.summary div{border:1px solid #dce3e7;padding:12px}.summary strong{display:block}.lead{font-weight:600}.note{font-size:11px;color:#64727c}.content table{width:100%;border-collapse:collapse;font-size:11px}.content th,.content td{border:1px solid #dce3e7;padding:8px;text-align:left}.footer{margin-top:35px;padding-top:12px;border-top:1px solid #dce3e7;color:#9e3f39;font-size:11px;font-weight:800}.footer span{display:block;color:#66737d;font-weight:400}@media(max-width:600px){body{padding:10px}.paper{padding:22px}.ids{gap:8px;flex-direction:column}.paper h1{font-size:20px}}
            </style></head><body>${renderDocumentHTML(activeDocument)
                .replaceAll('student-document-paper-header', 'header')
                .replaceAll('student-document-paper-footer', 'footer')
                .replaceAll('student-document-paper', 'paper')
                .replaceAll('student-document-watermark', 'watermark')
                .replaceAll('student-document-institution', 'brand')
                .replaceAll('student-document-demo-stamp', 'stamp')
                .replaceAll('student-document-id-strip', 'ids')
                .replaceAll('student-document-content', 'content')
                .replaceAll('student-document-lead', 'lead')
                .replaceAll('student-document-summary-grid', 'summary')
                .replaceAll('student-document-note', 'note')}</body></html>`;
        const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = `${activeDocument.documentId}-DEMO-ONLY.html`;
        document.body.appendChild(anchor);
        anchor.click();
        anchor.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        showToast('Watermarked demo copy downloaded. It is not an official record.');
    }

    function bindEvents() {
        $('#requestDocumentButton').addEventListener('click', () => openRequestFlow());
        $('#catalogueSearch').addEventListener('input', renderCatalogue);
        $('#catalogueCategoryFilter').addEventListener('change', renderCatalogue);
        $('#clearCatalogueFilters').addEventListener('click', () => {
            $('#catalogueSearch').value = '';
            $('#catalogueCategoryFilter').value = '';
            renderCatalogue();
        });
        $('#documentCatalogue').addEventListener('click', (event) => {
            const button = event.target.closest('[data-document-action]');
            if (!button) return;
            const typeName = button.dataset.documentType;
            if (button.dataset.documentAction === 'preview') makeDemoPreview(typeName);
            else openRequestFlow(typeName);
        });
        $('#requestDocumentType').addEventListener('change', setRequestTypeDetails);
        $('#requestStepNext').addEventListener('click', () => {
            if (currentRequestStep === 1) {
                if (!$('#requestDocumentType').value) {
                    $('#documentRequestFeedback').textContent = 'Select a document type to continue.';
                    return;
                }
                showRequestStep(2);
                return;
            }
            if (currentRequestStep === 2) {
                const error = validateRequestDetails();
                if (error) {
                    $('#documentRequestFeedback').textContent = error;
                    return;
                }
                showRequestStep(3);
                return;
            }
            if (currentRequestStep === 3) showRequestStep(4);
        });
        $('#requestStepBack').addEventListener('click', () => showRequestStep(Math.max(1, currentRequestStep - 1)));
        $('#previewRequestDraft').addEventListener('click', () => {
            const data = getRequestFormData();
            createPreview(data.typeName, data);
            showToast('Watermarked draft preview generated from your sample details.');
        });
        $('#submitDocumentRequest').addEventListener('click', () => {
            if (!$('#requestDemoConfirm').checked) {
                $('#documentRequestFeedback').textContent = 'Confirm that this is a frontend-only request to continue.';
                return;
            }
            submitRequest();
        });
        $('#cancelDocumentRequest').addEventListener('click', () => closeDialog($('#documentRequestModal')));
        $('#requestSuccessViewRequests').addEventListener('click', () => {
            closeDialog($('#requestSuccessModal'));
            $('#myDocumentRequestsHeading').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        $('#documentRequestsBody').addEventListener('click', (event) => {
            const button = event.target.closest('[data-request-id]');
            if (!button) return;
            const request = requests.find((item) => item.id === button.dataset.requestId);
            if (request) showRequestDetails(request);
        });
        $('#documentRequestPagination').addEventListener('click', (event) => {
            const button = event.target.closest('[data-request-page]');
            if (!button || button.disabled) return;
            requestPage = Number(button.dataset.requestPage);
            renderRequests();
        });
        ['requestSearch', 'requestStatusFilter', 'requestCategoryFilter', 'requestDateFrom', 'requestDateTo', 'requestAcademicYearFilter'].forEach((id) => {
            const element = $(`#${id}`);
            element.addEventListener(element.tagName === 'INPUT' && element.type === 'search' ? 'input' : 'change', () => {
                requestPage = 1;
                renderRequests();
            });
        });
        $('#clearRequestFilters').addEventListener('click', () => {
            ['requestSearch', 'requestStatusFilter', 'requestCategoryFilter', 'requestDateFrom', 'requestDateTo', 'requestAcademicYearFilter'].forEach((id) => {
                $(`#${id}`).value = '';
            });
            requestPage = 1;
            renderRequests();
        });
        $('#headerRequestSearch').addEventListener('input', (event) => {
            $('#requestSearch').value = event.target.value;
            requestPage = 1;
            renderRequests();
        });
        $('#requestGenerateDocument').addEventListener('click', () => generateDocumentForRequest(activeRequest));
        $('#requestOpenDocument').addEventListener('click', () => {
            const record = generatedDocuments.find((document) => document.documentId === activeRequest?.documentId);
            closeDialog($('#requestDetailsModal'));
            if (record) openDocumentPreview(record);
        });
        $('#recentDocumentList').addEventListener('click', (event) => {
            const button = event.target.closest('[data-open-document]');
            if (!button) return;
            const record = generatedDocuments.find((document) => document.documentId === button.dataset.openDocument);
            if (record) openDocumentPreview(record);
        });
        $('#documentVerificationForm').addEventListener('submit', (event) => {
            event.preventDefault();
            verifyDocument($('#documentVerificationInput').value);
        });
        $('#documentVerificationResult').addEventListener('click', (event) => {
            const button = event.target.closest('[data-open-document]');
            if (!button) return;
            const record = generatedDocuments.find((document) => document.documentId === button.dataset.openDocument);
            if (record) openDocumentPreview(record);
        });
        $('#printDocumentButton').addEventListener('click', () => window.print());
        $('#downloadDemoCopyButton').addEventListener('click', downloadDemoCopy);
        document.addEventListener('click', (event) => {
            const closeButton = event.target.closest('[data-close-dialog]');
            if (closeButton) closeDialog($(`#${closeButton.dataset.closeDialog}`));
        });
        $$('.student-documents-modal, .student-documents-preview-modal').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) closeDialog(dialog);
            });
        });
    }

    function initialize() {
        $('#requestStudentName').value = student.name;
        $('#requestStudentId').value = student.id;
        $('#requestProgramme').value = student.programme;
        const typeSelect = $('#requestDocumentType');
        typeSelect.innerHTML = documentTypes.map((type) => `<option value="${escapeHTML(type.name)}">${escapeHTML(type.name)} · ${escapeHTML(type.category)}</option>`).join('');
        populateCategorySelect($('#catalogueCategoryFilter'));
        populateCategorySelect($('#requestCategoryFilter'));
        renderCatalogue();
        bindEvents();
        renderAll();
    }

    initialize();
});
