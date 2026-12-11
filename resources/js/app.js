import $ from 'jquery';
import 'bootstrap';

window.$ = window.jQuery = $;

$(() => {
    $('.delete-city').on('submit', function (event) {
        if (!window.confirm(this.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey ||
        event.target.closest('input, textarea, select, button, [contenteditable]')) {
        return;
    }

    const direction = { ArrowLeft: 'previous', ArrowRight: 'next' }[event.key];
    const link = direction && document.querySelector(`[data-city-${direction}]`);
    if (link) {
        event.preventDefault();
        link.click();
    }
});

const cityForm = document.querySelector('[data-city-form]');
if (cityForm) {
    const name = cityForm.elements.namedItem('name');
    const image = cityForm.elements.namedItem('image');

    function showError(field, message) {
        field.setCustomValidity(message);
        field.classList.toggle('is-invalid', Boolean(message));
        field.setAttribute('aria-invalid', Boolean(message));
        document.getElementById(`${field.id}-error`).textContent = message;
    }

    for (const field of [name, cityForm.elements.summary, cityForm.elements.description]) {
        let timer;
        let pending;
        field.addEventListener('input', () => {
            clearTimeout(timer);
            pending?.abort();

            const value = field.value.trim();
            const message = !value ? 'Заполните это поле.' :
                [...value].length > field.maxLength ? `Допустимо не более ${field.maxLength} символов.` : '';
            showError(field, message);
            if (message) return;

            timer = setTimeout(async () => {
                const controller = new AbortController();
                pending = controller;
                const url = cityForm.dataset.checkField.replace('__field__', field.name);
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': cityForm.elements._token.value,
                        },
                        body: JSON.stringify({ [field.name]: value }),
                        signal: controller.signal,
                    });
                    if (response.status === 422) {
                        const data = await response.json();
                        if (!controller.signal.aborted && field.value.trim() === value) {
                            showError(field, data.errors[field.name][0]);
                        }
                    }
                } catch {
                    // Если проверка при вводе недоступна, сервер всё равно проверит форму.
                }
            }, 250);
        });
    }

    image.addEventListener('change', async () => {
        const file = image.files[0];
        showError(image, '');
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            showError(image, 'Выберите JPEG, PNG или WebP.');
            return;
        }
        if (file.size > Number(image.dataset.maxBytes)) {
            showError(image, 'Размер изображения не должен превышать 5 МБ.');
            return;
        }

        let message = '';
        try {
            const bitmap = await createImageBitmap(file);
            const max = Number(image.dataset.maxEdge);
            if (bitmap.width > max || bitmap.height > max) {
                message = `Ширина и высота должны быть не больше ${max} пикселей.`;
            }
            bitmap.close();
        } catch {
            message = 'Не удалось прочитать изображение.';
        }
        if (image.files[0] === file) showError(image, message);
    });

    cityForm.addEventListener('invalid', (event) => {
        if (event.target.validity.valueMissing) {
            showError(event.target, 'Заполните это поле.');
        }
    }, true);
}
