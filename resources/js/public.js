// Public landing entry point. Counter and Filament bundles are separate.
import { initInstallGuidance } from '../counter/install';

initInstallGuidance();

const formatSelect = document.querySelector('[data-label-format-select]');
const applyButton = document.querySelector('[data-label-apply]');
if (applyButton instanceof HTMLButtonElement) {
    applyButton.hidden = true;
}
if (formatSelect instanceof HTMLSelectElement) {
    formatSelect.addEventListener('change', () => {
        if (formatSelect.form?.requestSubmit) formatSelect.form.requestSubmit();
        else formatSelect.form?.submit();
    });
}

const printButton = document.querySelector('[data-print-label]');
const labelPreview = document.querySelector('[data-device-label]');
const overflowFeedback = document.querySelector('[data-label-overflow-feedback]');
const copyFeedback = document.querySelector('[data-label-copy-feedback]');
function labelFits() {
    return !(labelPreview instanceof HTMLElement) || (labelPreview.scrollHeight <= labelPreview.clientHeight + 1 && labelPreview.scrollWidth <= labelPreview.clientWidth + 1);
}
function overflowMessage() {
    const format = document.body.dataset.labelFormat;
    if (format === '50') return 'This content needs a larger label size. Choose 58 mm, 80 mm, or A4.';
    if (format === '58') return 'This content needs a larger label size. Choose 80 mm or A4.';
    if (format === '80') return 'This content needs a larger label size. Choose A4.';
    return 'This content is too large for the label box. Use the handwritten reference below.';
}
function checkLabelSize() {
    if (!(printButton instanceof HTMLButtonElement) || !(overflowFeedback instanceof HTMLElement)) return;
    printButton.disabled = !labelFits();
    overflowFeedback.textContent = printButton.disabled ? overflowMessage() : '';
    overflowFeedback.hidden = !printButton.disabled;
}
if (printButton) {
    requestAnimationFrame(checkLabelSize);
    window.addEventListener('resize', checkLabelSize);
    printButton.addEventListener('click', () => { if (labelFits()) window.print(); else checkLabelSize(); });
}
document.querySelector('[data-copy-label-reference]')?.addEventListener('click', async () => {
    const input = document.querySelector('#label-reference');
    const feedback = copyFeedback instanceof HTMLElement ? copyFeedback : document.querySelector('[data-label-feedback]');
    if (!(input instanceof HTMLInputElement) || !(feedback instanceof HTMLElement)) return;
    feedback.hidden = false;
    try {
        await navigator.clipboard.writeText(input.value);
        feedback.textContent = 'Reference copied. Include the branch when writing the tag.';
    } catch {
        input.focus();
        input.select();
        feedback.textContent = 'Select the reference and copy it manually.';
    }
});
