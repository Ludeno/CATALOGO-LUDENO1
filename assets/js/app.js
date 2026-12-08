document.querySelectorAll('.filter').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('.filter').forEach(item => {
        item.classList.remove('active');
        item.setAttribute('aria-pressed', 'false');
    });

    button.classList.add('active');
    button.setAttribute('aria-pressed', 'true');
    const filter = button.dataset.filter;

    document.querySelectorAll('.catalog-card').forEach(card => {
        card.hidden = filter !== 'all' && card.dataset.category !== filter;
    });
}));

document.querySelectorAll('img').forEach(image => {
    const markUnavailable = () => {
        image.classList.add('image-unavailable');
        if (image.parentElement) image.parentElement.classList.add('has-missing-image');
    };

    image.addEventListener('error', markUnavailable, { once: true });
    if (image.complete && image.naturalWidth === 0) markUnavailable();
});
