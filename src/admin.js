// Admin pages: stop a file input from taking more files than data-max-files
// allows, before anything is uploaded. The server checks the same limit.
document.querySelectorAll('input[type="file"][data-max-files]').forEach((input) => {
  input.addEventListener('change', () => {
    const max = Number(input.dataset.maxFiles);
    const message = input.files.length > max
      ? (max === 0 ? 'This property already has the most photos allowed.' : `Choose up to ${max} photo${max === 1 ? '' : 's'}. You picked ${input.files.length}.`)
      : '';
    input.setCustomValidity(message);
    if (message) input.reportValidity();
  });
});
