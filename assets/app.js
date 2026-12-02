document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.tab');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (item) {
                item.classList.remove('active');
            });

            tab.classList.add('active');

            document.querySelectorAll('.auth-form').forEach(function (form) {
                form.classList.add('hidden');
            });

            const target = document.getElementById(tab.dataset.target);

            if (target) {
                target.classList.remove('hidden');
            }
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!confirm(element.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
