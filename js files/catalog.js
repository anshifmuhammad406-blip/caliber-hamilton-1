(() => {
    const collection = document.querySelector(".collection");
    const originalGrid = collection?.querySelector(":scope > .product-grid");
    if (!collection || !originalGrid) return;

    const categoryNames = {
        AUDIO: "Audio",
        MOBILE: "Mobile",
        WEARABLES: "Wearables",
        WORK: "Computers & Work",
        GAMING: "Gaming",
        CAMERA: "Cameras",
        "SMART HOME": "Smart Home",
        ACCESSORIES: "Accessories",
        IMMERSIVE: "Immersive Tech"
    };
    const categoryOrder = Object.keys(categoryNames);
    const cards = [...originalGrid.querySelectorAll(".product-card")];
    const groups = new Map(categoryOrder.map((category) => [category, []]));

    for (const card of cards) {
        const labelElement = card.querySelector(".product-label");
        let label = labelElement?.textContent.trim().toUpperCase() || "ACCESSORIES";
        const productName = card.querySelector("h3")?.textContent.trim() || "";
        if (label === "WORK" && /Lenovo LOQ|Legion 9i|Gaming Laptop/i.test(productName)) {
            label = "GAMING";
            if (labelElement) labelElement.textContent = label;
        }
        if (!groups.has(label)) groups.set(label, []);
        groups.get(label).push(card);
    }

    const sections = new Map();
    let insertionPoint = originalGrid;
    for (const [category, items] of groups) {
        if (!items.length) continue;
        const section = document.createElement("section");
        section.className = "catalog-category";
        section.dataset.category = category.toLowerCase();
        section.setAttribute("aria-label", `${categoryNames[category] || category} products`);
        const heading = document.createElement("div");
        heading.className = "catalog-category-heading";
        const title = document.createElement("h3");
        title.textContent = categoryNames[category] || category;
        const count = document.createElement("span");
        count.textContent = `${items.length} ${items.length === 1 ? "item" : "items"}`;
        heading.append(title, count);
        const grid = document.createElement("div");
        grid.className = "product-grid";
        for (const card of items) {
            card.dataset.search = `${card.textContent} ${card.querySelector("img")?.alt || ""} ${category}`.toLowerCase();
            grid.append(card);
        }
        section.append(heading, grid);
        insertionPoint.after(section);
        insertionPoint = section;
        sections.set(category.toLowerCase(), { section, cards: items });
    }
    originalGrid.remove();

    const input = document.querySelector("#catalog-search-input");
    const searchForm = document.querySelector(".catalog-search");
    const status = document.querySelector(".catalog-status");
    const filters = [...document.querySelectorAll(".category-filter")];
    const params = new URLSearchParams(window.location.search);
    const initialQuery = params.get("q") || "";
    let activeCategory = params.get("category")?.toLowerCase() || "all";
    if (!sections.has(activeCategory)) activeCategory = "all";
    if (input) input.value = initialQuery;

    function render() {
        const query = (input?.value || "").trim().toLowerCase();
        let visibleCount = 0;
        let totalCount = 0;

        for (const [category, group] of sections) {
            let categoryCount = 0;
            const categoryAllowed = activeCategory === "all" || activeCategory === category;
            for (const card of group.cards) {
                const matches = categoryAllowed && (!query || card.dataset.search.includes(query));
                card.hidden = !matches;
                if (matches) categoryCount += 1;
            }
            group.section.hidden = categoryCount === 0;
            visibleCount += categoryCount;
            if (categoryAllowed) totalCount += group.cards.length;
        }
        for (const button of filters) {
            const selected = button.dataset.category === activeCategory;
            button.classList.toggle("is-active", selected);
            button.setAttribute("aria-pressed", String(selected));
        }
        if (status) {
            status.textContent = query
                ? `${visibleCount} ${visibleCount === 1 ? "result" : "results"} for “${input.value.trim()}”`
                : `${visibleCount} ${visibleCount === 1 ? "product" : "products"}${activeCategory === "all" ? " in the collection" : ` in ${categoryNames[activeCategory.toUpperCase()] || activeCategory}`}`;
        }
        let empty = collection.querySelector(".catalog-empty");
        if (!visibleCount) {
            if (!empty) {
                empty = document.createElement("p");
                empty.className = "catalog-empty";
                empty.textContent = "No products match that search. Try another name or category.";
                collection.append(empty);
            }
        } else {
            empty?.remove();
        }
        const ruleCount = document.querySelector(".collection-rule span:last-child");
        if (ruleCount) ruleCount.textContent = `${visibleCount} / ${totalCount} PRODUCTS`;
    }

    input?.addEventListener("input", render);
    searchForm?.addEventListener("submit", (event) => {
        event.preventDefault();
        const query = input?.value.trim() || "";
        const next = new URL(window.location.href);
        next.searchParams.delete("category");
        if (query) next.searchParams.set("q", query);
        else next.searchParams.delete("q");
        window.history.replaceState({}, "", next);
        activeCategory = "all";
        render();
    });
    for (const button of filters) {
        button.addEventListener("click", () => {
            activeCategory = button.dataset.category;
            const next = new URL(window.location.href);
            if (activeCategory === "all") next.searchParams.delete("category");
            else next.searchParams.set("category", activeCategory);
            window.history.replaceState({}, "", next);
            render();
        });
    }
    render();
})();
