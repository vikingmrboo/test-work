document.addEventListener('DOMContentLoaded', function () {
    const link = document.getElementById('api-logout');
    if (!link) return;

    link.addEventListener('click', function (event) {
        event.preventDefault();

        fetch(link.dataset.apiUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
            },
            credentials: 'same-origin',
        })
            .then((response) => {
                if (!response.ok) throw new Error('Logout failed: ' + response.status);
                window.location.href = link.dataset.homeUrl;
            })
            .catch((error) => {
                console.error(error);
                alert('Не удалось выйти. Попробуйте ещё раз.');
            });
    });
});
