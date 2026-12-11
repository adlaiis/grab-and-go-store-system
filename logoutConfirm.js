//logout
(function () {
    const logoutLinks = document.querySelectorAll('.logout[href$="logout.php"]');
    if (!logoutLinks.length) return;

    function showLogoutConfirm(logoutLink) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out.",
            icon: 'warning',
            background: "#16252b",
            color: "#e8e8e8",
            confirmButtonColor: "#335561",
            showCancelButton: true
        }).then((result) => {
            if (result.isConfirmed) {
                logoutLink.style.pointerEvents = "none";
                window.location.href = logoutLink.getAttribute('href');
            }
        });
    }

    function loadSweetAlert(callback) {
        if (typeof Swal !== 'undefined') {
            callback();
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
        script.onload = callback;
        script.onerror = function () {
            if (confirm('Are you sure you want to log out?')) {
                window.location.href = document.querySelector('.logout[href$="logout.php"]').getAttribute('href');
            }
        };
        document.head.appendChild(script);
    }

    logoutLinks.forEach((logoutLink) => {
        logoutLink.addEventListener('click', function (e) {
            e.preventDefault();
            loadSweetAlert(function () {
                showLogoutConfirm(logoutLink);
            });
        });
    });
})();
