document.querySelectorAll('[data-review-editor]').forEach((form) => {
    const container = form.querySelector('[data-review-actions]');
    const template = form.querySelector('[data-review-action-template]');
    const add = form.querySelector('[data-add-review-action]');
    const message = form.querySelector('[data-review-action-message]');
    let next = Math.max(-1, ...Array.from(container.querySelectorAll('[name]'), (field) => Number(field.name.match(/^actions\[(\d+)\]/)?.[1] ?? -1))) + 1;
    const update = () => {
        const count = container.querySelectorAll('[data-review-action]').length;
        add.disabled = count >= 25;
        message.textContent = `${count} of 25 proposed action rows. Save the draft before submitting it for approval.`;
        container.querySelectorAll('[data-remove-review-action]').forEach((button) => { button.hidden = false; });
    };
    add.hidden = false;
    add.addEventListener('click', () => {
        if (container.querySelectorAll('[data-review-action]').length >= 25) return;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(next++)));
        update();
        container.lastElementChild.querySelector('input')?.focus();
    });
    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-review-action]');
        if (!button) return;
        button.closest('[data-review-action]').remove();
        update();
        add.focus();
    });
    update();
});
