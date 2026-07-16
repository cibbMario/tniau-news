function initRichEditor(hiddenTextareaId, editorDivId, toolbarId) {
    const editor = document.getElementById(editorDivId);
    const hidden = document.getElementById(hiddenTextareaId);
    const toolbar = document.getElementById(toolbarId);

    toolbar.querySelectorAll('[data-cmd]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const cmd = btn.getAttribute('data-cmd');
            if (cmd === 'createLink') {
                const url = prompt('Masukkan URL tautan:');
                if (url) document.execCommand(cmd, false, url);
            } else {
                document.execCommand(cmd, false, null);
            }
            editor.focus();
        });
    });

    const fontSizeSelect = toolbar.querySelector('[data-fontsize]');
    if (fontSizeSelect) {
        fontSizeSelect.addEventListener('change', function () {
            document.execCommand('fontSize', false, fontSizeSelect.value);
            editor.focus();
        });
    }

    const form = editor.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            hidden.value = editor.innerHTML;
        });
    }
}
