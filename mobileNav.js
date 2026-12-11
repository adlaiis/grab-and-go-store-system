// Mobile navigation: below 768px the sidebar becomes a slide-out menu opened by a ☰ button.
// Also wraps tables so they scroll sideways on small screens.
(function () {
    var sidebar = document.querySelector(".sidebar");
    var main = document.querySelector(".col.main");

    // ---- tables scroll sideways instead of stretching the page
    document.querySelectorAll(".main table").forEach(function (table) {
        if (table.parentElement.classList.contains("table-scroll")) return;
        var wrap = document.createElement("div");
        wrap.className = "table-scroll";
        table.parentNode.insertBefore(wrap, table);
        wrap.appendChild(table);
    });

    if (!sidebar || !main) return;

    // the first row in the main column is the page header (title, search, profile)
    var headerRow = main.querySelector(":scope > .row");
    if (headerRow) headerRow.classList.add("page-header");

    sidebar.id = sidebar.id || "appSidebar";
    sidebar.setAttribute("aria-label", "Main menu");
    var firstLink = sidebar.querySelector(".sidebar-tab");
    var logo = sidebar.querySelector(".company-logo");

    // ---- top bar: menu button + brand
    var bar = document.createElement("div");
    bar.className = "mobile-topbar";
    bar.innerHTML =
        '<button type="button" class="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="' + sidebar.id + '">' +
        '<i class="fa-solid fa-bars" aria-hidden="true"></i></button>' +
        '<a class="brand" href="' + (firstLink ? firstLink.getAttribute("href") : "#") + '">' +
        '<img src="' + (logo ? logo.getAttribute("src") : "") + '" alt="">Grab&amp;Go</a>';
    main.insertBefore(bar, main.firstChild);

    // ---- close button inside the menu, and a dark backdrop behind it
    var closeBtn = document.createElement("button");
    closeBtn.type = "button";
    closeBtn.className = "menu-close";
    closeBtn.setAttribute("aria-label", "Close menu");
    closeBtn.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
    sidebar.style.position = sidebar.style.position || "";
    sidebar.insertBefore(closeBtn, sidebar.firstChild);

    var backdrop = document.createElement("div");
    backdrop.className = "nav-backdrop";
    document.body.appendChild(backdrop);

    var toggle = bar.querySelector(".menu-toggle");

    function open() {
        document.body.classList.add("nav-open");
        toggle.setAttribute("aria-expanded", "true");
        // wait a frame so the menu is visible before moving keyboard focus into it
        setTimeout(function () {
            (sidebar.querySelector(".sidebar-tab") || closeBtn).focus();
        }, 50);
    }
    function close() {
        if (!document.body.classList.contains("nav-open")) return;
        document.body.classList.remove("nav-open");
        toggle.setAttribute("aria-expanded", "false");
        toggle.focus();
    }

    toggle.addEventListener("click", open);
    closeBtn.addEventListener("click", close);
    backdrop.addEventListener("click", close);
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") close();
    });
    // going to another page closes the menu
    sidebar.querySelectorAll("a").forEach(function (a) {
        a.addEventListener("click", function () {
            document.body.classList.remove("nav-open");
        });
    });
    // if the window is made wider, make sure the menu isn't left open
    window.matchMedia("(min-width: 768px)").addEventListener("change", function (e) {
        if (e.matches) document.body.classList.remove("nav-open");
    });
})();
