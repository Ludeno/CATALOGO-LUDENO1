const catalogCards = Array.from(document.querySelectorAll('.catalog-section .catalog-card'));

const adminModuleGroup = document.getElementById('adminModuleGroup');
if (adminModuleGroup) {
    const savedState = localStorage.getItem('adminModuleGroupOpen');
    if (savedState === 'true') adminModuleGroup.open = true;
    adminModuleGroup.addEventListener('toggle', () => {
        localStorage.setItem('adminModuleGroupOpen', String(adminModuleGroup.open));
    });
}

const projectNameSelector = 'input[name="title"], input[name="item_title[]"]';
const uppercaseProjectName = input => {
    const value = input.value;
    const start = input.selectionStart;
    const end = input.selectionEnd;
    const uppercaseValue = value.toLocaleUpperCase('es');

    if (uppercaseValue === value) return;
    input.value = uppercaseValue;
    if (start !== null && end !== null) {
        input.setSelectionRange(Math.min(start, uppercaseValue.length), Math.min(end, uppercaseValue.length));
    }
};

document.querySelectorAll(projectNameSelector).forEach(uppercaseProjectName);
document.addEventListener('input', event => {
    if (event.target instanceof HTMLInputElement && event.target.matches(projectNameSelector)) {
        uppercaseProjectName(event.target);
    }
});

document.querySelectorAll('input[name="client_name"]').forEach(input => {
    const capitalizeClientName = () => {
        const currentValue = input.value;
        const normalizedValue = currentValue.replace(/(^|[\s\-'’])(\p{L})/gu, (_, separator, initial) => separator + initial.toLocaleUpperCase('es'));
        if (normalizedValue === currentValue) return;
        const start = input.selectionStart;
        const end = input.selectionEnd;
        const normalizedBeforeStart = currentValue.slice(0, start ?? currentValue.length).replace(/(^|[\s\-'’])(\p{L})/gu, (_, separator, initial) => separator + initial.toLocaleUpperCase('es'));
        const normalizedBeforeEnd = currentValue.slice(0, end ?? currentValue.length).replace(/(^|[\s\-'’])(\p{L})/gu, (_, separator, initial) => separator + initial.toLocaleUpperCase('es'));
        input.value = normalizedValue;
        input.setSelectionRange(normalizedBeforeStart.length, normalizedBeforeEnd.length);
    };
    capitalizeClientName();
    input.addEventListener('input', capitalizeClientName);
    input.addEventListener('blur', capitalizeClientName);
});
const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
mobileMenuToggle?.addEventListener('click', () => {
    const expanded = mobileMenuToggle.getAttribute('aria-expanded') === 'true';
    mobileMenuToggle.setAttribute('aria-expanded', String(!expanded));
    mobileMenuToggle.setAttribute('aria-label', expanded ? 'Abrir menú' : 'Cerrar menú');
    document.querySelector('.navbar')?.classList.toggle('menu-open', !expanded);
});
const catalogSearch = document.querySelector('#catalogSearch');
const catalogSearchEmpty = document.querySelector('#catalogSearchEmpty');
const catalogFilters = Array.from(document.querySelectorAll('.catalog-section .filter'));
const categoryFilters = catalogFilters.filter(button => button.dataset.filter !== 'all');
let activeCategory = 'all';
let categoryOverride = false;

const categoryFromUrl = new URLSearchParams(window.location.search).get('categoria');
if (categoryFromUrl) {
    const linkedCategory = categoryFilters.find(button => button.dataset.categorySlug === categoryFromUrl);
    if (linkedCategory) {
        activeCategory = linkedCategory.dataset.filter;
        categoryOverride = true;
    }
}

const normalizeSearchText = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
const singularizeCategoryWord = word => word.endsWith('bles')
    ? word.slice(0, -1)
    : word.endsWith('es')
        ? word.slice(0, -2)
        : word.endsWith('s')
            ? word.slice(0, -1)
            : word;

const categoryFromQuery = query => {
    for (const button of categoryFilters) {
        const category = normalizeSearchText(button.textContent.trim());
        const singularCategory = category.split(/\s+/).map(singularizeCategoryWord).join(' ');

        for (const name of [category, singularCategory]) {
            if (query === name) return { id: button.dataset.filter, remainingQuery: '' };
            if (query.startsWith(`${name} `)) {
                return { id: button.dataset.filter, remainingQuery: query.slice(name.length).trim() };
            }
        }
    }

    return null;
};

const filterCatalog = (animateResults = false) => {
    const query = normalizeSearchText(catalogSearch?.value.trim() || '');
    const categoryMatch = categoryFromQuery(query);
    const selectedCategory = categoryMatch && !categoryOverride ? categoryMatch.id : activeCategory;
    const searchQuery = categoryMatch?.remainingQuery ?? query;
    let visibleCount = 0;

    catalogCards.forEach(card => {
        const matchesCategory = selectedCategory === 'all' || card.dataset.category === selectedCategory;
        const matchesSearch = !searchQuery || normalizeSearchText(card.dataset.search || '').includes(searchQuery);
        card.hidden = !(matchesCategory && matchesSearch);
        card.classList.remove('catalog-filter-enter');
        if (!card.hidden) {
            if (animateResults) {
                card.style.setProperty('--filter-index', String(Math.min(visibleCount, 8)));
                requestAnimationFrame(() => card.classList.add('catalog-filter-enter'));
            }
            visibleCount++;
        }
    });

    catalogFilters.forEach(button => {
        const isActive = button.dataset.filter === selectedCategory;
        button.classList.toggle('active', isActive);
        button.setAttribute('aria-pressed', String(isActive));
    });

    if (catalogSearchEmpty) catalogSearchEmpty.hidden = visibleCount > 0;
};

catalogFilters.forEach(button => button.addEventListener('click', () => {
    activeCategory = button.dataset.filter;
    categoryOverride = true;
    const url = new URL(window.location.href);
    const selectedFilter = catalogFilters.find(filter => filter.dataset.filter === activeCategory);
    if (activeCategory === 'all') url.searchParams.delete('categoria');
    else if (selectedFilter?.dataset.categorySlug) url.searchParams.set('categoria', selectedFilter.dataset.categorySlug);
    url.hash = 'catalogo';
    window.history.replaceState({}, '', url);
    filterCatalog(true);
}));

catalogSearch?.addEventListener('input', () => {
    categoryOverride = false;
    filterCatalog();
});
filterCatalog();
if (categoryOverride && window.location.hash !== '#catalogo') {
    window.requestAnimationFrame(() => document.querySelector('#catalogo')?.scrollIntoView());
}

document.querySelectorAll('img').forEach(image => {
    const markUnavailable = () => {
        image.classList.add('image-unavailable');
        if (image.parentElement) image.parentElement.classList.add('has-missing-image');
    };

    const markAvailable = () => {
        image.classList.remove('image-unavailable');
        if (image.parentElement) image.parentElement.classList.remove('has-missing-image');
    };

    image.addEventListener('error', markUnavailable);
    image.addEventListener('load', markAvailable);
    if (image.complete) {
        if (image.naturalWidth === 0) markUnavailable();
        else markAvailable();
    }
});

document.querySelectorAll('.admin-form input[type="file"]').forEach(input => {
    const label = input.closest('label');
    if (!label) return;

    let preview = label.querySelector('.upload-preview');
    const originalSrc = preview?.getAttribute('src') || '';
    let previewUrl = null;

    if (!preview) {
        preview = document.createElement('img');
        preview.className = 'upload-preview';
        preview.alt = label.firstChild?.textContent.trim() || 'Vista previa de imagen';
        preview.hidden = true;
        label.append(preview);
    }

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;

        const file = input.files?.[0];
        if (file && file.type.startsWith('image/')) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        } else if (originalSrc) {
            preview.src = originalSrc;
            preview.hidden = false;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
        }
    });
});

const projectTitleInput = document.querySelector('#projectTitle');
const projectSlugInput = document.querySelector('#projectSlug');

if (projectTitleInput && projectSlugInput) {
    const updateProjectSlug = () => {
        projectSlugInput.value = projectTitleInput.value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
    };

    projectTitleInput.addEventListener('input', updateProjectSlug);
    updateProjectSlug();
}

const heroCarousel = document.querySelector('#heroCarousel');

if (heroCarousel) {
    const dataElement = document.querySelector('#heroCarouselData');
    const imageElement = document.querySelector('#heroCarouselImage');
    const imageLinkElement = document.querySelector('#heroCarouselImageLink');
    const cardElement = document.querySelector('#heroCarouselCard');
    const titleElement = document.querySelector('#heroCarouselTitle');
    const dotsElement = document.querySelector('#heroCarouselDots');
    const slides = dataElement ? JSON.parse(dataElement.textContent) : [];
    let currentSlide = 0;
    let rotationTimer;

    const showSlide = (index) => {
        if (!slides.length || !imageElement || !cardElement || !titleElement) return;

        currentSlide = (index + slides.length) % slides.length;
        const slide = slides[currentSlide];
        heroCarousel.classList.add('is-changing');

        window.setTimeout(() => {
            imageElement.src = slide.image;
            imageElement.alt = slide.title;
            if (imageLinkElement) imageLinkElement.href = `detail.php?id=${slide.id}#proposalIntro`;
            titleElement.textContent = slide.title;
            cardElement.href = `detail.php?id=${slide.id}#proposalIntro`;
            dotsElement?.querySelectorAll('.hero-carousel-dot').forEach((dot, dotIndex) => {
                const active = dotIndex === currentSlide;
                dot.classList.toggle('active', active);
                if (active) dot.setAttribute('aria-current', 'true');
                else dot.removeAttribute('aria-current');
            });
            heroCarousel.classList.remove('is-changing');
        }, 280);
    };

    const restartRotation = () => {
        window.clearInterval(rotationTimer);
        if (slides.length > 1) {
            rotationTimer = window.setInterval(() => showSlide(currentSlide + 1), 3000);
        }
    };

    document.querySelector('#heroCarouselPrev')?.addEventListener('click', () => {
        showSlide(currentSlide - 1);
        restartRotation();
    });

    document.querySelector('#heroCarouselNext')?.addEventListener('click', () => {
        showSlide(currentSlide + 1);
        restartRotation();
    });

    dotsElement?.querySelectorAll('.hero-carousel-dot').forEach(dot => {
        dot.addEventListener('click', () => {
            showSlide(Number(dot.dataset.slide));
            restartRotation();
        });
    });

    heroCarousel.addEventListener('mouseenter', () => window.clearInterval(rotationTimer));
    heroCarousel.addEventListener('mouseleave', restartRotation);
    heroCarousel.addEventListener('focusin', () => window.clearInterval(rotationTimer));
    heroCarousel.addEventListener('focusout', restartRotation);

    if (slides.length > 1) restartRotation();
}

const detailGallery = document.querySelector('#detailGallery');

if (detailGallery) {
    const track = document.querySelector('#detailGalleryTrack');
    const slides = track ? Array.from(track.querySelectorAll('.gallery-slide')) : [];
    const pagination = document.querySelector('#galleryPagination');
    const status = document.querySelector('#galleryStatus');
    const quotePrice = document.querySelector('#galleryProjectPrice');
    const proposalIntro = document.querySelector('#proposalIntro');
    let currentSlide = slides.length > 1 ? 1 : 0;
    let pointerStartX = null;
    const largeQuoteDisplay = window.matchMedia('(min-width: 1200px)');

    const showGallerySlide = (index) => {
        if (!track || !slides.length) return;

        currentSlide = (index + slides.length) % slides.length;
        track.style.transform = largeQuoteDisplay.matches ? 'none' : `translateX(-${currentSlide * 100}%)`;
        pagination?.querySelectorAll('.gallery-dot').forEach((dot, dotIndex) => {
            const active = dotIndex === currentSlide;
            dot.classList.toggle('active', active);
            dot.setAttribute('aria-pressed', String(active));
        });
        if (status) status.textContent = `Imagen ${currentSlide + 1} de ${slides.length}`;
        if (quotePrice) {
            const activeSlide = slides[currentSlide];
            quotePrice.textContent = activeSlide.dataset.price || (activeSlide.dataset.current === 'true' ? '—' : 'Consultar');
        }
    };

    document.querySelector('#galleryPrevious')?.addEventListener('click', () => showGallerySlide(currentSlide - 1));
    document.querySelector('#galleryNext')?.addEventListener('click', () => showGallerySlide(currentSlide + 1));
    pagination?.querySelectorAll('.gallery-dot').forEach(dot => {
        dot.addEventListener('click', () => showGallerySlide(Number(dot.dataset.slide)));
    });

    detailGallery.addEventListener('pointerdown', event => {
        if (event.button !== 0 || event.target.closest('button, a')) return;
        pointerStartX = event.clientX;
        detailGallery.setPointerCapture(event.pointerId);
    });
    detailGallery.addEventListener('pointerup', event => {
        if (pointerStartX === null) return;
        const distance = event.clientX - pointerStartX;
        pointerStartX = null;
        if (Math.abs(distance) >= 45) showGallerySlide(currentSlide + (distance < 0 ? 1 : -1));
    });
    detailGallery.addEventListener('pointercancel', () => {
        pointerStartX = null;
    });
    detailGallery.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            showGallerySlide(currentSlide - 1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            showGallerySlide(currentSlide + 1);
        }
    });

    showGallerySlide(currentSlide);
    if (window.location.hash !== '#proposalIntro') {
        window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}#proposalIntro`);
    }

    const alignGalleryBelowNavbar = () => {
        const navbar = document.querySelector('.navbar');
        const navbarHeight = navbar ? navbar.getBoundingClientRect().height : 0;
        const target = proposalIntro || detailGallery;
        const top = window.scrollY + target.getBoundingClientRect().top - navbarHeight - 10;
        window.scrollTo({ top: Math.max(0, top), behavior: 'auto' });
    };

    requestAnimationFrame(() => requestAnimationFrame(alignGalleryBelowNavbar));
    window.addEventListener('load', alignGalleryBelowNavbar, { once: true });
}

const categoryCarousel = document.querySelector('#categoryCarousel');

if (categoryCarousel) {
    const track = document.querySelector('#categoryCarouselTrack');
    const viewport = categoryCarousel.querySelector('.category-carousel-viewport');
    const slides = track ? Array.from(track.querySelectorAll('.category-project-slide')) : [];
    const status = document.querySelector('#categoryCarouselStatus');
    let currentSlide = Number(categoryCarousel.dataset.initialSlide || 0);
    let dragStartX = null;
    let dragStartScroll = 0;
    let dragged = false;

    const showCategorySlide = index => {
        if (!viewport || !slides.length) return;
        currentSlide = (index + slides.length) % slides.length;
        viewport.scrollTo({ left: currentSlide * viewport.clientWidth, behavior: 'smooth' });
        if (status) status.textContent = `Propuesta ${currentSlide + 1} de ${slides.length}`;
    };

    currentSlide = Math.min(Math.max(currentSlide, 0), Math.max(slides.length - 1, 0));
    if (viewport && slides.length) viewport.scrollLeft = currentSlide * viewport.clientWidth;
    if (status && slides.length) status.textContent = `Propuesta ${currentSlide + 1} de ${slides.length}`;

    document.querySelector('#categoryCarouselPrevious')?.addEventListener('click', () => showCategorySlide(currentSlide - 1));
    document.querySelector('#categoryCarouselNext')?.addEventListener('click', () => showCategorySlide(currentSlide + 1));

    viewport?.addEventListener('scroll', () => {
        if (!slides.length || !viewport.clientWidth) return;
        currentSlide = Math.min(slides.length - 1, Math.round(viewport.scrollLeft / viewport.clientWidth));
        if (status) status.textContent = `Propuesta ${currentSlide + 1} de ${slides.length}`;
    });

    // En celular el navegador desplaza con el gesto táctil; en computadora
    // permitimos arrastrar la galería con el mouse como en un carrusel social.
    viewport?.addEventListener('pointerdown', event => {
        if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('button, a')) return;
        dragStartX = event.clientX;
        dragStartScroll = viewport.scrollLeft;
        dragged = false;
        viewport.setPointerCapture(event.pointerId);
    });
    viewport?.addEventListener('pointermove', event => {
        if (dragStartX === null) return;
        const distance = event.clientX - dragStartX;
        if (Math.abs(distance) > 4) {
            dragged = true;
            viewport.classList.add('is-dragging');
            viewport.scrollLeft = dragStartScroll - distance;
        }
    });
    const endDrag = () => {
        dragStartX = null;
        window.setTimeout(() => {
            viewport?.classList.remove('is-dragging');
            dragged = false;
        }, 0);
    };
    viewport?.addEventListener('pointerup', endDrag);
    viewport?.addEventListener('pointercancel', endDrag);
    viewport?.addEventListener('click', event => {
        if (dragged) {
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);
    categoryCarousel.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            showCategorySlide(currentSlide - 1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            showCategorySlide(currentSlide + 1);
        }
    });
}

document.querySelectorAll('.share-button').forEach(button => {
    button.addEventListener('click', () => {
        const shareUrl = new URL(button.dataset.shareUrl, window.location.href).href;
        const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(shareUrl)}`;
        window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
    });
});
const whatsappFloat = document.querySelector('.whatsapp-float');
const contactSection = document.querySelector('#contacto');

if (whatsappFloat && contactSection && 'IntersectionObserver' in window) {
    const contactObserver = new IntersectionObserver(([entry]) => {
        whatsappFloat.classList.toggle('is-hidden', entry.isIntersecting);
    });
    contactObserver.observe(contactSection);
}

// Entrada progresiva del catálogo; el contenido permanece visible si no hay soporte.
const reduceMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
if (!reduceMotionPreference.matches && 'IntersectionObserver' in window) {
    const revealTargets = document.querySelectorAll(
        '.catalog-intro, .catalog-section > .catalog-heading, .catalog-section > .filters, .catalog-grid > .catalog-card, .catalog-contact > div, .catalog-contact > form'
    );
    revealTargets.forEach((element, index) => {
        element.classList.add('motion-reveal');
        if (element.matches('.catalog-card')) element.style.setProperty('--motion-delay', `${(index % 3) * 75}ms`);
    });

    const revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });
    revealTargets.forEach(element => revealObserver.observe(element));
}
