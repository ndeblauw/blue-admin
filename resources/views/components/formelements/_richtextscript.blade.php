@once
{{-- Has to run before the first editor starts, because extensions can only be added then. --}}
<script>
    (() => {
        if (window.blueAdminRichText) {
            return;
        }

        window.blueAdminRichText = true;

        const labels = @js([
            'alt' => __('Description'),
            'altHelp' => __('For people who cannot see the image'),
            'caption' => __('Caption'),
            'uploading' => __('Uploading the image. Wait until it is ready before saving.'),
            'failed' => __('The image could not be uploaded.'),
        ]);
        const uploadUrl = @js(route('rich-text-images.store', absolute: false));
        const media = 'img, iframe, video, audio, oembed';

        // Flux does not expose the classes of Tiptap, but Tiptap only reads these properties of an extension.
        const extension = (type, name, config) => ({ type, name, options: {}, storage: {}, parent: null, config: { name, ...config } });

        const toElement = (html) => {
            const template = document.createElement('template');
            template.innerHTML = html;

            return document.importNode(template.content.firstElementChild ?? document.createElement('figure'), true);
        };

        /** The HTML of an element without what could run a script in the admin. */
        const cleanHtml = (element) => {
            const clone = element.cloneNode(true);
            clone.querySelectorAll('script').forEach((script) => script.remove());

            [clone, ...clone.querySelectorAll('*')].forEach((child) => {
                [...child.attributes].forEach(({ name, value }) => {
                    const isScript = name.startsWith('on') || /^(javascript|vbscript):/i.test(value.replace(/[\u0000-\u0020]/g, ''));

                    if (isScript || name === 'data-pm-slice') {
                        child.removeAttribute(name);
                    }
                });
            });

            return clone.outerHTML;
        };

        /** A node that the editor keeps as it is, because Tiptap would drop what it does not know. */
        const keptNode = (name, config) => extension('node', name, {
            atom: true,
            draggable: true,
            addAttributes: () => ({ html: { default: '', parseHTML: cleanHtml, rendered: false } }),
            renderHTML: ({ node }) => toElement(node.attrs.html),
            ...config,
        });

        const mediaView = ({ node, editor, getPos }) => {
            let html = node.attrs.html;
            const dom = document.createElement('div');
            const preview = document.createElement('div');
            const inputs = {};
            dom.contentEditable = 'false';
            dom.className = 'my-4 rounded-lg border border-zinc-200 p-2 dark:border-white/10 [&.ProseMirror-selectednode]:border-accent';
            preview.className = 'pointer-events-none [&_iframe]:max-w-full [&_img]:my-0! [&_img]:max-h-80 [&_img]:max-w-full [&_video]:max-w-full';
            dom.append(preview);

            const show = () => {
                const element = toElement(html);
                const caption = element.querySelector('figcaption');
                inputs.alt && document.activeElement !== inputs.alt && (inputs.alt.value = element.querySelector('img')?.alt ?? '');
                inputs.caption && document.activeElement !== inputs.caption && (inputs.caption.value = caption?.textContent ?? '');
                caption?.remove();
                [element, ...element.querySelectorAll('iframe')].filter((child) => child.localName === 'iframe').forEach((frame) => frame.setAttribute('sandbox', 'allow-scripts'));
                preview.replaceChildren(element);
            };

            const change = (update) => {
                const element = toElement(html);
                update(element);
                html = element.outerHTML;
                editor.view.dispatch(editor.state.tr.setNodeMarkup(getPos(), null, { html }));
            };

            const addInput = (name, update) => {
                const input = document.createElement('input');
                input.type = 'text';
                input.placeholder = labels[`${name}Help`] ?? '';
                input.setAttribute(`data-ba-image-${name}`, '');
                input.disabled = editor.options.element.closest('ui-editor').hasAttribute('disabled');
                input.className = 'min-w-0 flex-1 rounded-md border border-zinc-200 bg-transparent px-2 py-1 text-xs dark:border-white/10';
                input.addEventListener('input', () => change((element) => update(element, input.value)));
                input.addEventListener('keydown', (event) => event.key === 'Enter' && event.preventDefault());
                inputs[name] = input;
                const label = document.createElement('label');
                label.className = 'mt-1.5 flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400';
                const text = label.appendChild(document.createElement('span'));
                text.className = 'w-20 shrink-0';
                text.textContent = labels[name];
                label.append(input);
                dom.append(label);
            };

            const isImage = toElement(html).matches('figure') && toElement(html).querySelectorAll('img').length === 1;

            if (isImage) {
                addInput('alt', (element, value) => element.querySelector('img').setAttribute('alt', value));
                addInput('caption', (element, value) => {
                    const caption = element.querySelector('figcaption') ?? element.appendChild(document.createElement('figcaption'));
                    caption.textContent = value;
                    value === '' && caption.remove();
                });
            }

            show();

            return {
                dom,
                stopEvent: (event) => event.target.closest?.('label') !== null,
                ignoreMutation: () => true,
                update: (newNode) => {
                    if (newNode.type.name !== 'keptMedia') {
                        return false;
                    }

                    if (newNode.attrs.html !== html) {
                        html = newNode.attrs.html;
                        show();
                    }

                    return true;
                },
            };
        };

        /** Markdown has no place for the data of an image. */
        const canKeep = (isMarkdown) => (element) => {
            const images = [element, ...element.querySelectorAll('img')].filter((child) => child.localName === 'img');

            return ! isMarkdown || ! images.some((image) => /^(data|blob|file):/i.test(image.getAttribute('src') ?? ''));
        };

        const keptMedia = (isMarkdown) => keptNode('keptMedia', {
            group: 'block',
            parseHTML: () => [
                { tag: 'figure', getAttrs: (figure) => (figure.querySelector(media) && ! figure.querySelector('table') && canKeep(isMarkdown)(figure) ? null : false) },
                ...['iframe', 'video', 'audio', 'oembed'].map((tag) => ({ tag })),
            ],
            addNodeView: () => mediaView,
        });

        const keptImage = (isMarkdown) => keptNode('keptImage', {
            group: 'inline',
            inline: true,
            parseHTML: () => [{ tag: 'img[src]', getAttrs: (image) => (canKeep(isMarkdown)(image) ? null : false) }],
        });

        /** The one of Flux drops justified text. */
        const textAlign = extension('extension', 'textAlign', {
            addGlobalAttributes: () => [{
                types: ['paragraph', 'heading'],
                attributes: {
                    textAlign: {
                        default: null,
                        parseHTML: (element) => element.style.textAlign || null,
                        renderHTML: ({ textAlign }) => (textAlign ? { style: `text-align: ${textAlign}` } : {}),
                    },
                },
            }],
            addCommands: () => ({
                setTextAlign: (textAlign) => ({ commands }) => ['paragraph', 'heading'].map((type) => commands.updateAttributes(type, { textAlign })).some(Boolean),
            }),
        });

        /** Flux gives every link a target and rel. Only links that already have them should keep them. */
        const keepLinksAsTheyAre = (editor) => {
            const link = editor.schema.marks.link;
            const { options } = editor.extensionManager.extensions.find(({ name }) => name === 'link');
            options.HTMLAttributes = {};
            link.attrs.target.default = null;
            link.attrs.rel.default = null;
        };

        document.addEventListener('flux:editor', ({ detail }) => {
            // The event does not tell which editor is starting. That one already has its form value, but no editor yet.
            const field = [...document.querySelectorAll('ui-editor')].find((element) => element._submittable && ! element.editor);

            if (! field?.dataset.baEditor) {
                return;
            }

            const isMarkdown = field.dataset.baEditor === 'markdown';
            detail.registerExtensions([keptMedia(isMarkdown), keptImage(isMarkdown)]);
            ['table', 'tableRow', 'tableHeader', 'tableCell'].forEach((name) => detail.enableExtension(name));
            detail.init(({ editor }) => keepLinksAsTheyAre(editor));

            if (! isMarkdown) {
                detail.registerExtension(textAlign);

                return;
            }

            ['textAlign', 'underline', 'highlight', 'subscript', 'superscript'].forEach((name) => detail.disableExtension(name));
        });

        const uploadImage = async (field, editor, file) => {
            const status = field.querySelector('[role="status"]');
            const body = new FormData();
            body.append('file', file);
            field.uploads = (field.uploads ?? 0) + 1;
            status.textContent = labels.uploading;
            let error = '';

            try {
                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    body,
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': field.closest('form')?.querySelector('[name="_token"]')?.value ?? '' },
                });
                const result = await response.json();

                if (response.ok) {
                    const figure = document.createElement('figure');
                    const image = figure.appendChild(document.createElement('img'));
                    image.setAttribute('data-media', result.uuid);
                    image.setAttribute('src', result.url);
                    image.setAttribute('alt', '');
                    editor.commands.insertContent({ type: 'keptMedia', attrs: { html: figure.outerHTML } });
                } else {
                    error = result.errors?.file?.[0] ?? labels.failed;
                }
            } catch {
                error = labels.failed;
            }

            field.uploads--;
            status.textContent = error || (field.uploads ? labels.uploading : '');
        };

        const addUploads = (field, editor) => {
            const input = field.querySelector('[data-ba-image-file]');
            const imagesIn = (data) => [...(data?.files ?? [])].filter((file) => file.type.startsWith('image/'));
            const upload = (files) => editor.isEditable && files.forEach((file) => uploadImage(field, editor, file));

            input?.addEventListener('change', () => {
                upload([...input.files]);
                input.value = '';
            });
            field.querySelector('[data-ba-image]')?.addEventListener('click', () => input.click());

            // Without this an upload that is not ready would be missing in the saved text.
            field.closest('form')?.addEventListener('submit', (event) => field.uploads && event.preventDefault());

            editor.setOptions({
                editorProps: {
                    ...editor.options.editorProps,
                    handlePaste: (view, event) => {
                        const images = imagesIn(event.clipboardData);

                        // Copied text from Word or Excel also comes with a picture of that text.
                        if (! input || images.length === 0 || event.clipboardData.types.includes('text/plain')) {
                            return false;
                        }

                        upload(images);

                        return true;
                    },
                    handleDrop: (view, event, slice, isMoved) => {
                        if (isMoved || ! event.dataTransfer?.files.length) {
                            return false;
                        }

                        // The browser would leave the form to open the file.
                        event.preventDefault();

                        if (input) {
                            const position = view.posAtCoords({ left: event.clientX, top: event.clientY });
                            position && editor.commands.setTextSelection(position.pos);
                            upload(imagesIn(event.dataTransfer));
                        }

                        return true;
                    },
                },
            });
        };

        document.addEventListener('flux:editor:ready', ({ target, detail: { editor } }) => {
            const heading = target.querySelector('[data-ba-heading]');

            if (! heading) {
                return;
            }

            addUploads(target, editor);

            const showHeading = () => {
                heading.value = editor.isActive('heading') ? editor.getAttributes('heading').level : 0;
            };

            editor.on('transaction', showHeading);
            heading.addEventListener('change', () => {
                const level = Number(heading.value);
                const chain = editor.chain().focus();
                (level ? chain.setHeading({ level }) : chain.setParagraph()).run();
            });
        });
    })();
</script>
@endonce
