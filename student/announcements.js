document.addEventListener("DOMContentLoaded", function () {
    const endpoint = "process/announcements-data-process.php";
    const list = document.getElementById("announcementList");
    const notificationPanel = document.getElementById("notificationPanel");
    const categoryFilter = document.getElementById("announcementCategoryFilter");
    const monthFilter = document.getElementById("announcementMonthFilter");
    const searchInput = document.getElementById("announcementSearch");
    const headerSearchInput = document.getElementById("announcementHeaderSearch");
    const readFilter = document.getElementById("announcementReadFilter");
    const resultCount = document.getElementById("announcementResultCount");
    const availabilityBadge = document.getElementById("announcementAvailabilityBadge");
    const importantList = document.getElementById("importantAnnouncementList");
    const upcomingList = document.getElementById("upcomingAnnouncementList");
    const detailModal = document.getElementById("announcementDetailsModal");
    const detailContainer = document.getElementById("announcementDetails");
    const detailTitle = document.getElementById("announcementDetailsTitle");
    const detailSubtitle = document.getElementById("announcementDetailsSubtitle");

    let announcements = [];
    let canDisplayAnnouncements = false;
    let unavailableMessage = "Announcements are unavailable.";

    function setText(selector, value) {
        const element = document.getElementById(selector);
        if (element) {
            element.textContent = value;
        }
    }

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function showEmpty(container, heading, message) {
        if (!container) {
            return;
        }
        const state = element("div", "student-announcement-empty");
        state.append(element("strong", "", heading), element("span", "", message));
        container.replaceChildren(state);
    }

    function safeDate(value) {
        if (!value) {
            return null;
        }
        const text = String(value).trim();
        const parsed = new Date(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/.test(text) ? text.replace(" ", "T") : text);
        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }

    function formatDate(value) {
        const parsed = safeDate(value);
        return parsed
            ? new Intl.DateTimeFormat(undefined, { year: "numeric", month: "short", day: "numeric" }).format(parsed)
            : (value ? String(value) : "Date not recorded");
    }

    function categoryOf(announcement) {
        return String(announcement.category || announcement.announcement_type || "General");
    }

    function clearOptions(select, firstLabel) {
        if (!select) {
            return;
        }
        const option = element("option", "", firstLabel);
        option.value = "";
        select.replaceChildren(option);
    }

    function fillFilters() {
        clearOptions(categoryFilter, "All categories");
        clearOptions(monthFilter, "All months");
        const categories = new Set();
        const months = new Map();

        announcements.forEach(function (announcement) {
            categories.add(categoryOf(announcement));
            const date = safeDate(announcement.published_at || announcement.created_at);
            if (date) {
                const key = date.getFullYear() + "-" + String(date.getMonth() + 1).padStart(2, "0");
                months.set(key, new Intl.DateTimeFormat(undefined, { year: "numeric", month: "long" }).format(date));
            }
        });

        Array.from(categories).sort().forEach(function (category) {
            const option = element("option", "", category);
            option.value = category;
            categoryFilter?.append(option);
        });
        Array.from(months.entries()).sort(function (left, right) {
            return right[0].localeCompare(left[0]);
        }).forEach(function (entry) {
            const option = element("option", "", entry[1]);
            option.value = entry[0];
            monthFilter?.append(option);
        });
    }

    function matchesFilters(announcement) {
        const query = String(searchInput?.value || headerSearchInput?.value || "").trim().toLowerCase();
        const category = categoryFilter?.value || "";
        const month = monthFilter?.value || "";
        const date = safeDate(announcement.published_at || announcement.created_at);
        const searchable = [
            announcement.title,
            announcement.content,
            announcement.description,
            announcement.department,
            categoryOf(announcement)
        ].join(" ").toLowerCase();

        return (!query || searchable.includes(query))
            && (!category || categoryOf(announcement) === category)
            && (!month || (date && date.getFullYear() + "-" + String(date.getMonth() + 1).padStart(2, "0") === month));
    }

    function openDetails(announcement) {
        if (!detailModal || !detailContainer) {
            return;
        }
        detailTitle.textContent = announcement.title || "Announcement";
        detailSubtitle.textContent = "Read-only institute notice; read status is not stored.";
        detailContainer.replaceChildren();

        const details = [
            ["Category", categoryOf(announcement)],
            ["Published", formatDate(announcement.published_at || announcement.created_at)],
            ["Expires", formatDate(announcement.expires_at || announcement.expiry_at)]
        ];
        if (announcement.author) {
            details.push(["Posted by", String(announcement.author)]);
        }
        details.forEach(function (detail) {
            const item = element("div", "schedule-detail-item");
            item.append(element("span", "", detail[0]), element("strong", "", detail[1]));
            detailContainer.append(item);
        });

        const content = element("p", "student-announcement-details-content",
            String(announcement.content || announcement.description || "No description is available."));
        detailContainer.append(content);
        if (typeof detailModal.showModal === "function") {
            detailModal.showModal();
        }
    }

    function renderAnnouncements() {
        if (!list) {
            return;
        }
        if (!canDisplayAnnouncements) {
            showEmpty(list, "Announcements are unavailable", unavailableMessage);
            if (resultCount) {
                resultCount.textContent = "Audience rules unavailable";
            }
            return;
        }

        const filtered = announcements.filter(matchesFilters);
        if (!filtered.length) {
            showEmpty(list, "No matching announcements", "Try changing the search or filters.");
        } else {
            const fragment = document.createDocumentFragment();
            filtered.forEach(function (announcement) {
                const row = element("article", "student-announcement-row flex items-center");
                const openButton = element("button", "student-announcement-main");
                openButton.type = "button";
                openButton.append(element("span", "student-announcement-category", categoryOf(announcement)));

                const copy = element("span", "student-announcement-copy");
                const titleLine = element("span", "student-announcement-title-line");
                titleLine.append(element("strong", "", String(announcement.title || "Announcement")));
                copy.append(titleLine);
                copy.append(element("small", "", formatDate(announcement.published_at || announcement.created_at)));
                copy.append(element("span", "student-announcement-excerpt",
                    String(announcement.content || announcement.description || "")));
                openButton.append(copy);
                openButton.addEventListener("click", function () {
                    openDetails(announcement);
                });
                row.append(openButton);
                fragment.append(row);
            });
            list.replaceChildren(fragment);
        }

        if (resultCount) {
            resultCount.textContent = filtered.length + " announcement" + (filtered.length === 1 ? "" : "s");
        }
    }

    function renderNotificationState() {
        if (notificationPanel) {
            notificationPanel.querySelectorAll(".notification-item").forEach(function (item) {
                item.remove();
            });
            let notificationList = notificationPanel.querySelector(".notification-list");
            if (!notificationList) {
                notificationList = element("div", "notification-list max-h-60 overflow-y-auto");
                const footer = notificationPanel.querySelector(".notification-panel-footer");
                notificationPanel.insertBefore(notificationList, footer || null);
            }
            notificationList.replaceChildren(element("p", "px-3 py-4 text-[10px] text-[#7b8790]",
                "Notification records and student read state are not available."));
        }
        notificationPanel?.querySelectorAll(".notification-panel-header span").forEach(function (badge) {
            badge.textContent = "Unread status unavailable";
        });
        notificationPanel?.querySelectorAll(".notification-panel-footer").forEach(function (footer) {
            footer.href = "announcements.php";
            footer.textContent = "View announcements";
        });
        const button = document.getElementById("notificationButton");
        if (button) {
            button.setAttribute("aria-label", "Notifications; unread count unavailable");
        }
    }

    function renderSummary() {
        if (!canDisplayAnnouncements) {
            setText("newAnnouncementStat", "—");
            setText("academicAnnouncementStat", "—");
            setText("upcomingAnnouncementStat", "—");
            setText("unreadAnnouncementStat", "—");
            return;
        }
        const weekAgo = Date.now() - 7 * 24 * 60 * 60 * 1000;
        const recent = announcements.filter(function (announcement) {
            const date = safeDate(announcement.published_at || announcement.created_at);
            return date && date.getTime() >= weekAgo;
        }).length;
        const academic = announcements.filter(function (announcement) {
            return /academic/i.test(categoryOf(announcement));
        }).length;
        setText("newAnnouncementStat", String(recent));
        setText("academicAnnouncementStat", String(academic));
        setText("upcomingAnnouncementStat", "—");
        setText("unreadAnnouncementStat", "—");
    }

    function syncSearch(source, destination) {
        if (!source || !destination) {
            return;
        }
        destination.value = source.value;
        renderAnnouncements();
    }

    async function loadAnnouncements() {
        renderNotificationState();
        try {
            const response = await fetch(endpoint, {
                method: "GET",
                headers: { Accept: "application/json" },
                credentials: "same-origin",
                cache: "no-store"
            });
            if (!(response.headers.get("content-type") || "").toLowerCase().includes("application/json")) {
                throw new Error("The server returned an invalid announcements response.");
            }
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || "Announcements are temporarily unavailable.");
            }

            const capabilities = payload.capabilities || {};
            canDisplayAnnouncements = capabilities.audience_supported === true
                && capabilities.visibility_supported === true;
            unavailableMessage = payload.message
                || "Announcements are hidden because student audience and publication visibility cannot be verified.";
            announcements = canDisplayAnnouncements && Array.isArray(payload.announcements)
                ? payload.announcements
                : [];
            if (availabilityBadge) {
                availabilityBadge.textContent = canDisplayAnnouncements ? "Live announcements" : "Audience metadata unavailable";
            }
        } catch (error) {
            console.error("Student announcements request failed.", error);
            canDisplayAnnouncements = false;
            announcements = [];
            unavailableMessage = "Announcements are temporarily unavailable. Please try again later.";
            if (availabilityBadge) {
                availabilityBadge.textContent = "Data unavailable";
            }
        }

        if (readFilter) {
            readFilter.disabled = true;
            readFilter.replaceChildren(element("option", "", "Read status unavailable"));
        }
        fillFilters();
        renderSummary();
        renderAnnouncements();
        renderNotificationState();
        showEmpty(importantList, "Priority cannot be determined", "The database has no important or pinned field.");
        if (upcomingList) {
            upcomingList.replaceChildren(element("p", "student-announcement-upcoming-empty",
                "Event dates are not stored in the announcement schema."));
        }
    }

    searchInput?.addEventListener("input", function () {
        syncSearch(searchInput, headerSearchInput);
    });
    headerSearchInput?.addEventListener("input", function () {
        syncSearch(headerSearchInput, searchInput);
    });
    categoryFilter?.addEventListener("change", renderAnnouncements);
    monthFilter?.addEventListener("change", renderAnnouncements);
    document.getElementById("clearAnnouncementFilters")?.addEventListener("click", function () {
        if (searchInput) {
            searchInput.value = "";
        }
        if (headerSearchInput) {
            headerSearchInput.value = "";
        }
        if (categoryFilter) {
            categoryFilter.value = "";
        }
        if (monthFilter) {
            monthFilter.value = "";
        }
        renderAnnouncements();
    });

    document.getElementById("announcementDetailsClose")?.addEventListener("click", function () {
        detailModal?.close();
    });
    document.getElementById("closeAnnouncementDetails")?.addEventListener("click", function () {
        detailModal?.close();
    });
    detailModal?.addEventListener("click", function (event) {
        if (event.target === detailModal) {
            detailModal.close();
        }
    });

    loadAnnouncements();
});
