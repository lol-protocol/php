// What the page does outside itself: saving a file and copying its address.
// Uses demo/language.js.

// Saves a file made in the page, the way a link with a download attribute would.
const downloadText = (filename, text, type) => {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([text], {type}));
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 0);
};

// Copies the address of the page, which holds the tab, the language, the searches and the filters.
// navigator.clipboard needs a secure page; elsewhere (or when it is refused) a hidden field does it.
const copyText = async (text) => {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch (error) {
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        let copied = false;
        try { copied = document.execCommand('copy'); } catch (failure) { /* not copied */ }
        field.remove();
        return copied;
    }
};

// The "Copy link" button: it says so for two seconds once the address is in the clipboard.
const setupCopyButton = (button) => {
    let copiedTimer = null;
    const label = (key) => {
        button.textContent = tr(key);
        markLang(button, isFallback(key));
    };
    button.addEventListener('click', async () => {
        if (!await copyText(location.href)) return;
        announce(tr('demo.linkCopied'), 'demo.linkCopied');
        label('demo.linkCopied');
        clearTimeout(copiedTimer);
        copiedTimer = setTimeout(() => label('demo.copyLink'), 2000);
    });
};
