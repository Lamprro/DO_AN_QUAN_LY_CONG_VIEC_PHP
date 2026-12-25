document.querySelectorAll('.plan-tree').forEach(tree => {
    const buttons = tree.querySelector('.pt-buttons');
    if (!buttons) return;
    buttons.hidden = false;
    buttons.addEventListener('click', event => {
        const button = event.target.closest('button[data-open]');
        if (!button) return;
        tree.querySelectorAll('details.pt-node').forEach(node => {
            node.open = button.dataset.open === '1';
        });
    });
});
