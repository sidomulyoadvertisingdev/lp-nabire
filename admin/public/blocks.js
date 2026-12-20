const blocks = document.querySelector('#blocks');
const template = document.querySelector('#block-template');

function reorderFields() {
    [...blocks.children].forEach((block, index) => {
        block.querySelectorAll('[data-field]').forEach(field => {
            field.name = 'blocks[' + index + '][' + field.dataset.field + ']';
        });
    });
}

document.querySelector('#add-block').addEventListener('click', () => {
    if (blocks.children.length >= 30) return;
    blocks.append(template.content.cloneNode(true));
    reorderFields();
    blocks.lastElementChild.querySelector('select').focus();
});

blocks.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (!button) return;
    const block = button.closest('fieldset');
    if (button.dataset.action === 'up' && block.previousElementSibling) {
        block.previousElementSibling.before(block);
        button.focus();
    }
    if (button.dataset.action === 'down' && block.nextElementSibling) {
        block.nextElementSibling.after(block);
        button.focus();
    }
    if (button.dataset.action === 'remove') {
        block.remove();
        document.querySelector('#add-block').focus();
    }
    reorderFields();
});
