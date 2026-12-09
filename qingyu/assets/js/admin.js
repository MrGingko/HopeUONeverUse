(() => {
    'use strict';

    const doc = document;
    const body = doc.body;
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ------------------------------------------------------------------
     * Mobile sidebar
     * ---------------------------------------------------------------- */
    const sidebar = doc.querySelector('[data-admin-sidebar]');
    const backdrop = doc.querySelector('[data-admin-backdrop]');
    const sidebarOpeners = doc.querySelectorAll('[data-sidebar-open]');
    const sidebarClosers = doc.querySelectorAll('[data-sidebar-close]');

    const closeSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-visible');
        body.classList.remove('sidebar-open');
    };

    const openSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-visible');
        body.classList.add('sidebar-open');
    };

    sidebarOpeners.forEach((button) => button.addEventListener('click', openSidebar));
    sidebarClosers.forEach((button) => button.addEventListener('click', closeSidebar));
    if (backdrop) backdrop.addEventListener('click', closeSidebar);
    if (sidebar) {
        sidebar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 1024) closeSidebar();
            });
        });
    }

    /* ------------------------------------------------------------------
     * Password visibility
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const wrap = button.closest('.login-input-wrap, .password-input-wrap') || button.parentElement;
            const input = wrap ? wrap.querySelector('[data-password-input], input[type="password"], input[type="text"]') : null;
            if (!input) return;
            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            button.setAttribute('aria-label', isPassword ? '隐藏密码' : '显示密码');
            button.classList.toggle('is-visible', isPassword);
        });
    });

    /* ------------------------------------------------------------------
     * Confirm modal
     * ---------------------------------------------------------------- */
    const modal = doc.querySelector('[data-confirm-modal]');
    const modalTitle = modal ? modal.querySelector('[data-confirm-title]') : null;
    const modalMessage = modal ? modal.querySelector('[data-confirm-message]') : null;
    const modalCancel = modal ? modal.querySelectorAll('[data-confirm-cancel]') : [];
    const modalOk = modal ? modal.querySelector('[data-confirm-ok]') : null;
    let pendingForm = null;
    let lastFocused = null;

    const closeModal = () => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        body.classList.remove('modal-open');
        pendingForm = null;
        if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
    };

    const openModal = (form) => {
        if (!modal) {
            if (window.confirm(form.getAttribute('data-confirm-message') || '确认执行这个操作？')) {
                form.submit();
            }
            return;
        }
        pendingForm = form;
        lastFocused = doc.activeElement;
        if (modalTitle) {
            modalTitle.textContent = form.getAttribute('data-confirm-title') || '确认执行这个操作？';
        }
        if (modalMessage) {
            modalMessage.textContent = form.getAttribute('data-confirm-message') || '这个操作无法撤销。';
        }
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        body.classList.add('modal-open');
        window.setTimeout(() => {
            const firstCancel = modal.querySelector('[data-confirm-cancel]');
            if (firstCancel) firstCancel.focus();
        }, 180);
    };

    doc.querySelectorAll('.js-confirm-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            openModal(form);
        });
    });

    modalCancel.forEach((button) => button.addEventListener('click', closeModal));
    if (modalOk) {
        modalOk.addEventListener('click', () => {
            if (!pendingForm) return;
            const form = pendingForm;
            pendingForm = null;
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            body.classList.remove('modal-open');
            HTMLFormElement.prototype.submit.call(form);
        });
    }

    doc.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal();
            closeSidebar();
        }
    });

    /* ------------------------------------------------------------------
     * Flash messages
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('[data-flash]').forEach((flash) => {
        const closeButton = flash.querySelector('[data-flash-close]');
        const dismiss = () => {
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-6px)';
            window.setTimeout(() => flash.remove(), 220);
        };
        if (closeButton) closeButton.addEventListener('click', dismiss);
        if (!flash.classList.contains('admin-flash--error')) {
            window.setTimeout(() => {
                if (flash.isConnected) dismiss();
            }, 6500);
        }
    });

    /* ------------------------------------------------------------------
     * Character counters
     * ---------------------------------------------------------------- */
    const countCharacters = (value) => Array.from(String(value).replace(/\s+/g, '')).length;

    const updateExcerptCounter = () => {
        const input = doc.querySelector('[data-excerpt-input]');
        const counter = doc.querySelector('[data-excerpt-count]');
        if (!input || !counter) return;
        counter.textContent = countCharacters(input.value) + ' / 300';
    };

    if (doc.querySelector('[data-excerpt-input]')) {
        const input = doc.querySelector('[data-excerpt-input]');
        input.addEventListener('input', updateExcerptCounter);
        updateExcerptCounter();
    }

    doc.querySelectorAll('[data-count-target]').forEach((input) => {
        const target = doc.querySelector('[data-count-for="' + input.getAttribute('data-count-target') + '"]');
        if (!target) return;
        const maxLength = input.getAttribute('maxlength') || '';
        const update = () => {
            target.textContent = countCharacters(input.value) + (maxLength ? ' / ' + maxLength : '');
        };
        input.addEventListener('input', update);
        update();
    });

    /* ------------------------------------------------------------------
     * Status choices & color controls
     * ---------------------------------------------------------------- */
    doc.querySelectorAll('.status-choice input').forEach((input) => {
        input.addEventListener('change', () => {
            doc.querySelectorAll('.status-choice').forEach((choice) => choice.classList.remove('is-selected'));
            const label = input.closest('.status-choice');
            if (label) label.classList.add('is-selected');
        });
    });

    const colorInput = doc.querySelector('[data-color-input]');
    const colorPreview = doc.querySelector('[data-color-preview]');
    const colorSwatches = doc.querySelectorAll('[data-color-swatch]');

    const syncColor = (color, fromSwatch) => {
        if (colorInput) colorInput.value = color;
        if (colorPreview) colorPreview.style.background = color;
        colorSwatches.forEach((swatch) => {
            swatch.classList.toggle('is-active', swatch.getAttribute('data-color-swatch') === color);
        });
        if (fromSwatch === false) {
            // Keep the visual preview aligned with the native colour picker.
        }
    };

    colorSwatches.forEach((swatch) => {
        swatch.addEventListener('click', () => {
            syncColor(swatch.getAttribute('data-color-swatch'));
        });
    });

    if (colorInput) {
        colorInput.addEventListener('input', () => syncColor(colorInput.value, false));
    }

    /* ------------------------------------------------------------------
     * Cover picker & preview
     * ---------------------------------------------------------------- */
    const coverFileInput = doc.querySelector('[data-cover-file]');
    const coverPreviewImage = doc.querySelector('[data-cover-preview]');
    const uploadFilename = doc.querySelector('[data-upload-filename]');
    let coverObjectUrl = null;

    if (coverFileInput) {
        coverFileInput.addEventListener('change', () => {
            const file = coverFileInput.files && coverFileInput.files[0];
            if (!file) {
                if (uploadFilename) uploadFilename.textContent = '选择文件';
                return;
            }
            if (uploadFilename) uploadFilename.textContent = file.name;
            if (coverPreviewImage && file.type.indexOf('image/') === 0) {
                if (coverObjectUrl) URL.revokeObjectURL(coverObjectUrl);
                coverObjectUrl = URL.createObjectURL(file);
                coverPreviewImage.src = coverObjectUrl;
            }
            doc.querySelectorAll('[data-cover-preset]').forEach((radio) => {
                radio.checked = false;
            });
        });
    }

    doc.querySelectorAll('[data-cover-preset]').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            if (coverFileInput) coverFileInput.value = '';
            if (uploadFilename) uploadFilename.textContent = '选择文件';
            if (coverPreviewImage) {
                const image = radio.closest('.cover-preset')?.querySelector('img');
                if (image) coverPreviewImage.src = image.getAttribute('src');
            }
        });
    });

    /* ------------------------------------------------------------------
     * Article editor
     * ---------------------------------------------------------------- */
    const editorInput = doc.querySelector('[data-editor-input]');
    const editorTabs = doc.querySelectorAll('[data-editor-tab]');
    const writePanel = doc.querySelector('[data-editor-write]');
    const previewPanel = doc.querySelector('[data-editor-preview]');
    const previewFrame = doc.querySelector('[data-editor-preview-frame]');
    const toolbar = doc.querySelector('[data-editor-toolbar]');
    const contentCount = doc.querySelector('[data-content-count]');
    const editorCount = doc.querySelector('.editor-count');

    const plainTextLength = (html) => {
        const temporary = doc.createElement('div');
        temporary.innerHTML = html;
        return countCharacters(temporary.textContent || '');
    };

    const updateEditorCount = () => {
        if (!editorInput) return;
        const chars = plainTextLength(editorInput.value);
        const minutes = Math.max(1, Math.ceil(chars / 380));
        if (contentCount) contentCount.textContent = chars;
        if (editorCount) {
            editorCount.innerHTML = '<strong>' + chars + '</strong> 字 · 约 ' + minutes + ' 分钟';
        }
    };

    if (editorInput) {
        let countTimer = null;
        editorInput.addEventListener('input', () => {
            window.clearTimeout(countTimer);
            countTimer = window.setTimeout(updateEditorCount, 120);
        });
        updateEditorCount();
    }

    const previewContent = (content) => {
        const trimmed = content.trim();
        if (trimmed === '') return '';
        if (/<[a-z][^>]*>/i.test(trimmed)) return trimmed;
        return trimmed.split(/\n{2,}/).map((block) => {
            const escaped = block
                .trim()
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/\n/g, '<br>');
            return '<p>' + escaped + '</p>';
        }).join('');
    };

    const previewDocument = (content) => {
        const base = doc.baseURI;
        const normalizedContent = previewContent(content);
        const styles = `
            @charset "UTF-8";
            :root { color-scheme: light; }
            * { box-sizing: border-box; }
            body { margin: 0; padding: 38px 42px 60px; color: #29453f; background: #fff; font-family: "Noto Sans SC", "Microsoft YaHei", sans-serif; font-size: 15.5px; line-height: 2; }
            .article-content { max-width: 720px; margin: 0 auto; }
            p { margin: 0 0 1.5em; }
            h2 { position: relative; margin: 2.2em 0 .75em; padding-top: .4em; color: #092b27; font-family: "Noto Serif SC", "Songti SC", serif; font-size: 28px; font-weight: 600; line-height: 1.45; letter-spacing: -.03em; }
            h2::before { content: ""; position: absolute; left: 0; top: 0; width: 34px; height: 2px; background: #12bd86; }
            h3 { margin: 1.8em 0 .6em; color: #092b27; font-family: "Noto Serif SC", "Songti SC", serif; font-size: 22px; font-weight: 600; }
            a { color: #07815f; text-decoration: underline; text-underline-offset: 3px; }
            strong { color: #092b27; }
            em { color: #07815f; font-style: normal; }
            blockquote { position: relative; margin: 2em 0; padding: 26px 28px 24px 42px; border: 1px solid rgba(18,189,134,.16); border-radius: 20px; background: linear-gradient(135deg, rgba(18,189,134,.09), rgba(255,255,255,.6)); font-family: "Noto Serif SC", "Songti SC", serif; font-size: 21px; line-height: 1.75; letter-spacing: -.02em; }
            blockquote::before { content: "“"; position: absolute; left: 13px; top: 2px; color: rgba(18,189,134,.3); font-family: Georgia, serif; font-size: 62px; line-height: 1; }
            blockquote p { margin: 0; }
            ul, ol { margin: 1.4em 0; padding-left: 1.25em; }
            li { margin: .5em 0; }
            ul li::marker { color: #12bd86; }
            img { max-width: 100%; height: auto; margin: 1.5em 0; border-radius: 16px; }
            hr { border: 0; border-top: 1px solid #e3ebe4; margin: 2.2em 0; }
            .preview-empty { display: flex; min-height: 380px; align-items: center; justify-content: center; border: 1px dashed #d3e0d6; border-radius: 18px; color: #9aa8a2; font-size: 13px; }
        `;
        const safeContent = normalizedContent !== ''
            ? '<div class="article-content">' + normalizedContent + '</div>'
            : '<div class="preview-empty">开始写点什么，这里就会长出文章的样子。</div>';
        return '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><base href="' + base + '"><style>' + styles + '</style></head><body>' + safeContent + '</body></html>';
    };

    const setEditorMode = (mode) => {
        if (!editorInput) return;
        editorTabs.forEach((tab) => {
            const active = tab.getAttribute('data-editor-tab') === mode;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (writePanel) writePanel.hidden = mode !== 'write';
        if (previewPanel) previewPanel.hidden = mode !== 'preview';
        if (toolbar) toolbar.style.display = mode === 'write' ? '' : 'none';
        if (mode === 'preview' && previewFrame) {
            previewFrame.srcdoc = previewDocument(editorInput.value);
        }
    };

    editorTabs.forEach((tab) => {
        tab.addEventListener('click', () => setEditorMode(tab.getAttribute('data-editor-tab')));
    });

    const wrapSelection = (before, after, placeholder) => {
        if (!editorInput) return;
        const start = editorInput.selectionStart;
        const end = editorInput.selectionEnd;
        const selected = editorInput.value.slice(start, end) || placeholder;
        const replacement = before + selected + after;
        editorInput.setRangeText(replacement, start, end, 'end');
        editorInput.focus();
        const cursorStart = start + before.length;
        editorInput.setSelectionRange(cursorStart, cursorStart + selected.length);
        editorInput.dispatchEvent(new Event('input', { bubbles: true }));
    };

    if (toolbar) {
        toolbar.querySelectorAll('[data-format]').forEach((button) => {
            button.addEventListener('click', () => {
                const format = button.getAttribute('data-format');
                if (format === 'h2') {
                    wrapSelection('<h2>', '</h2>', '小标题');
                } else if (format === 'bold') {
                    wrapSelection('<strong>', '</strong>', '加粗的文字');
                } else if (format === 'italic') {
                    wrapSelection('<em>', '</em>', '想强调的文字');
                } else if (format === 'quote') {
                    wrapSelection('<blockquote>\n<p>', '</p>\n</blockquote>\n', '写一句让人停下来想一想的话');
                } else if (format === 'list') {
                    wrapSelection('<ul>\n  <li>', '</li>\n</ul>\n', '列表项');
                } else if (format === 'link') {
                    const url = window.prompt('请输入链接地址（https://...）', 'https://');
                    if (url && url !== 'https://') {
                        wrapSelection('<a href="' + url + '">', '</a>', '链接文字');
                    }
                }
            });
        });
    }

    /* ------------------------------------------------------------------
     * Keyboard shortcuts
     * ---------------------------------------------------------------- */
    doc.addEventListener('keydown', (event) => {
        const articleForm = doc.getElementById('article-form');
        if (articleForm && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            articleForm.requestSubmit();
        }
    });
})();
