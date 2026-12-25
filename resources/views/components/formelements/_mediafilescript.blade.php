@once
<script>
    (() => {
        if (window.blueAdminUploads) {
            return;
        }

        window.blueAdminUploads = true;

        const labels = @js([
            'uploading' => __('Uploading'),
            'uploaded' => __('Uploaded'),
            'removed' => __('Removed'),
            'position' => __('Position'),
            'failed' => __('The file could not be uploaded.'),
            'expired' => __('Your session has expired. Reload the page and try again.'),
            'type' => __('This type of file is not allowed here.'),
            'size' => __('This file is too large.'),
            'count' => __('There are too many files.'),
        ]);
        const uploadUrl = @js(route('filepond.upload', absolute: false));
        const csrfToken = @js(csrf_token());

        const rowsOf = (field) => [...field.querySelectorAll('[data-ba-files] > [data-ba-file]')];
        const isUploading = (row) => row.hasAttribute('data-uploading');
        const isFile = (row) => isUploading(row) || row.querySelector('input[type=hidden]') !== null;

        const formatSize = (bytes) => {
            const units = ['B', 'KB', 'MB', 'GB'];
            let unit = 0;

            while (bytes / 1024 > 0.9 && unit < units.length - 1) {
                bytes /= 1024;
                unit++;
            }

            return `${Math.round(bytes)} ${units[unit]}`;
        };

        const isFull = (field) => rowsOf(field).filter(isFile).length >= (Number(field.dataset.maxFiles) || Infinity);

        const refresh = (field) => {
            field.querySelector('[data-ba-dropzone]').hidden = isFull(field);
            field.querySelector('[data-ba-full]').hidden = ! isFull(field);

            const form = field.closest('form');
            const isBusy = form?.querySelector('[data-ba-file][data-uploading]') != null;
            const button = form?.querySelector('#formButton');
            const text = form?.querySelector('#formButtonHelpText');

            if (button) {
                button.disabled = isBusy;
            }

            if (text) {
                text.style.visibility = isBusy ? 'visible' : 'hidden';
            }
        };

        const isAccepted = (field, file) => {
            const types = field.dataset.accept.split(',').map((type) => type.trim().toLowerCase()).filter(Boolean);

            return types.length === 0 || types.some((type) => type.startsWith('.')
                ? file.name.toLowerCase().endsWith(type)
                : type.endsWith('/*') ? file.type.startsWith(type.slice(0, -1)) : file.type === type);
        };

        const addRow = (field, file) => {
            const row = field.querySelector('template').content.firstElementChild.cloneNode(true);
            const name = row.querySelector('[data-ba-file-name]');
            name.textContent = name.title = file.name;
            row.querySelectorAll('[data-label]').forEach((button) => button.setAttribute('aria-label', `${button.dataset.label} ${file.name}`));

            const image = row.querySelector('img');

            if (file.type.startsWith('image/')) {
                image.src = URL.createObjectURL(file);
                image.onload = image.onerror = () => URL.revokeObjectURL(image.src);
            } else {
                image.closest('[data-slot=image]').remove();
            }

            field.querySelector('[data-ba-files]').append(row);

            return row;
        };

        const nameOf = (row) => row.querySelector('[data-ba-file-name]').textContent;
        const announce = (field, text) => field.querySelector('[role=status]').textContent = text;

        const show = (row, text) => row.querySelector('[data-ba-file-text]').textContent = text;

        const fail = (field, row, message) => {
            row.removeAttribute('data-uploading');
            const text = row.querySelector('[data-ba-file-text]');
            text.setAttribute('role', 'alert');
            text.classList.add('text-red-600', 'dark:text-red-400');
            text.textContent = message;
            refresh(field);
        };

        const upload = (field, row, file) => {
            const request = new XMLHttpRequest();
            const body = new FormData();
            body.append('file', file);
            row.setAttribute('data-uploading', '');
            row.baRequest = request;
            show(row, labels.uploading);
            announce(field, `${labels.uploading} ${file.name}`);

            request.upload.onprogress = (event) => show(row, `${labels.uploading} ${Math.round(event.loaded / event.total * 100)}%`);
            request.onerror = () => fail(field, row, labels.failed);
            request.onload = () => {
                const isText = request.getResponseHeader('Content-Type')?.startsWith('text/plain');

                if (request.status !== 200 || ! isText || request.responseText === '') {
                    const messages = { 401: labels.expired, 413: labels.size, 419: labels.expired, 422: isText ? request.responseText : labels.failed };

                    return fail(field, row, messages[request.status] ?? labels.failed);
                }

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = field.dataset.baUpload;
                input.value = request.responseText;
                row.append(input);
                row.removeAttribute('data-uploading');
                show(row, formatSize(file.size));
                announce(field, `${labels.uploaded} ${file.name}`);
                refresh(field);
            };

            request.open('POST', uploadUrl);
            request.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            request.setRequestHeader('Accept', 'application/json');
            request.send(body);
            refresh(field);
        };

        const remove = (field, row) => {
            row.baRequest?.abort();
            row.remove();
            refresh(field);
        };

        const add = (field, files) => {
            rowsOf(field).filter((row) => ! isFile(row)).forEach((row) => remove(field, row));

            files.forEach((file) => {
                const hasNoRoom = isFull(field);
                const row = addRow(field, file);
                const error = (! isAccepted(field, file) && labels.type)
                    || (file.size > Number(field.dataset.maxBytes) && labels.size)
                    || (hasNoRoom && labels.count);

                error ? fail(field, row, error) : upload(field, row, file);
            });
        };

        document.addEventListener('change', (event) => {
            const field = event.target.closest?.('[data-ba-upload]');

            if (! field || ! event.target.matches('ui-file-upload')) {
                return;
            }

            const files = [...event.target.files];
            event.target.clear();
            add(field, files);
        });

        document.addEventListener('click', (event) => {
            const button = event.target.closest?.('[data-ba-file-remove], [data-ba-file-up], [data-ba-file-down]');

            if (! button) {
                return;
            }

            const field = button.closest('[data-ba-upload]');
            const row = button.closest('[data-ba-file]');

            if (button.matches('[data-ba-file-remove]')) {
                const neighbour = row.nextElementSibling ?? row.previousElementSibling;
                remove(field, row);
                announce(field, `${labels.removed} ${nameOf(row)}`);
                (neighbour?.querySelector('[data-ba-file-remove]') ?? field.querySelector('[data-flux-file-upload-dropzone]')).focus();

                return;
            }

            button.matches('[data-ba-file-up]') ? row.previousElementSibling?.before(row) : row.nextElementSibling?.after(row);

            announce(field, `${labels.position} ${rowsOf(field).indexOf(row) + 1}: ${nameOf(row)}`);

            // The first and last row miss a button, and focus should not get lost.
            (button.offsetParent ? button : row.querySelector('[data-ba-file-up]').offsetParent ? row.querySelector('[data-ba-file-up]') : row.querySelector('[data-ba-file-down]')).focus();
        });

        // Forms of an app can have another save button.
        document.addEventListener('submit', (event) => event.target.querySelector('[data-ba-file][data-uploading]') && event.preventDefault(), true);

        // The first request saves the uploads and removes the temporary files, so a double click would show an error.
        const submitted = new Set();

        document.addEventListener('submit', (event) => {
            const form = event.target;

            if (event.defaultPrevented || ! form.querySelector('[data-ba-upload]')) {
                return;
            }

            if (submitted.has(form)) {
                return event.preventDefault();
            }

            submitted.add(form);
            // The page can stay open, for example when the visitor stops loading.
            setTimeout(() => submitted.delete(form), 10000);
        });

        // The back button can show this page again as it was.
        window.addEventListener('pageshow', () => submitted.clear());
    })();
</script>
@endonce
