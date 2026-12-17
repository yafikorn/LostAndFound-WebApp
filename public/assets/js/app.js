'use strict';

document.addEventListener('submit', function (event) {
    const message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(function (input) {
    const feedback = document.getElementById(input.dataset.feedback);
    const preview = document.getElementById(input.dataset.preview);
    let previewUrl = null;

    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        const maxBytes = Number(input.dataset.maxBytes);
        input.classList.remove('is-invalid');
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        if (preview) {
            preview.classList.add('d-none');
        }
        if (!file) {
            return;
        }
        if (file.size > maxBytes || !['image/jpeg', 'image/png'].includes(file.type)) {
            input.value = '';
            input.classList.add('is-invalid');
            if (feedback) {
                feedback.textContent = 'Pilih foto JPG atau PNG dengan ukuran maksimal 2 MB.';
            }
            return;
        }
        if (preview) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.classList.remove('d-none');
        }
    });
});

document.querySelectorAll('[data-scroll-bottom]').forEach(function (thread) {
    thread.scrollTop = thread.scrollHeight;
});
