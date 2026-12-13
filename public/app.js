const copyText = document.getElementById('copy-text');
const copyResult = document.getElementById('copy-result');

document.querySelectorAll('[data-copy-caption]').forEach((button) => {
    button.addEventListener('click', async () => {
        if (window.isSecureContext && navigator.clipboard) {
            try {
                await navigator.clipboard.writeText(copyText.value);
                button.textContent = 'Copied!';
                copyResult.textContent = 'Caption and Reel link copied.';
                window.setTimeout(() => {
                    button.textContent = 'Copy Caption + Reel Link';
                }, 1800);
                return;
            } catch {
                // The selected text below supports browsers that block clipboard access.
            }
        }

        copyText.hidden = false;
        copyText.focus();
        copyText.select();
        try {
            if (document.execCommand('copy')) {
                copyText.hidden = true;
                button.focus();
                copyResult.textContent = 'Caption and Reel link copied.';
                return;
            }
        } catch {
            // Leave the text selected for manual copying.
        }
        copyResult.textContent = 'Copy the selected text with Ctrl+C or Command+C.';
    });
});
