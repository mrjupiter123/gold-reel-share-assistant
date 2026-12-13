const copyText = document.getElementById('copy-text');
const copyResult = document.getElementById('copy-result');

async function copyCaption() {
    if (window.isSecureContext && navigator.clipboard) {
        try {
            await navigator.clipboard.writeText(copyText.value);
            return true;
        } catch {
            // Try the selection-based copy below.
        }
    }

    copyText.hidden = false;
    copyText.focus();
    copyText.select();
    try {
        return document.execCommand('copy');
    } catch {
        return false;
    }
}

document.querySelectorAll('[data-copy-caption]').forEach((trigger) => {
    trigger.addEventListener('click', async () => {
        // Let the link open its tab as part of the original click.
        if (!await copyCaption()) {
            copyResult.textContent = 'Copy the selected text with Ctrl+C or Command+C.';
            return;
        }

        copyResult.textContent = 'Caption and Reel link copied.';
        copyText.hidden = true;
        if (trigger.dataset.shareNext) {
            document.getElementById(trigger.dataset.shareNext).focus();
            return;
        }

        trigger.focus();
        trigger.textContent = 'Copied!';
        window.setTimeout(() => {
            trigger.textContent = 'Copy Caption + Reel Link';
        }, 1800);
    });
});
