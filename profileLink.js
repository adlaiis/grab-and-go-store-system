//profile picture link
(function () {
    const pictures = document.querySelectorAll('.user-picture, .rounded-circle');
    if (!pictures.length) return;

    const path = window.location.pathname;
    const profileUrl = path.includes('/admin/') || path.includes('/employee/') || path.includes('/cashier/')
        ? '../profileEdit.php'
        : 'profileEdit.php';

    pictures.forEach((picture) => {
        picture.style.cursor = 'pointer';
        picture.title = 'Edit Profile';
        picture.addEventListener('click', function () {
            window.location.href = profileUrl;
        });
    });
})();
