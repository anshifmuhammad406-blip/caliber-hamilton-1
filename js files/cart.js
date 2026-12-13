(() => {
    const STORAGE_KEY = "caliberHamiltonCart";
    const getCart = () => {
        try {
            const value = JSON.parse(localStorage.getItem(STORAGE_KEY) || "[]");
            return Array.isArray(value) ? value : [];
        } catch {
            return [];
        }
    };
    const saveCart = (cart) => {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        updateCount(cart);
    };
    const updateCount = (cart = getCart()) => {
        const count = cart.reduce((sum, item) => sum + item.quantity, 0);
        document.querySelectorAll("[data-cart-count]").forEach((badge) => {
            badge.textContent = count;
            badge.setAttribute("aria-label", `${count} items in cart`);
        });
    };
    const productFromCard = (card) => {
        const title = card.querySelector("h3")?.textContent.trim() || "Product";
        const image = card.querySelector("img");
        const priceText = card.querySelector(".product-title p, .product-info > strong")?.textContent.trim() || "Price to confirm";
        const number = priceText.match(/\$\s*([\d,]+(?:\.\d{1,2})?)/);
        const price = number ? Number(number[1].replaceAll(",", "")) : (/\bfree\b/i.test(priceText) ? 0 : null);
        const imageUrl = image?.getAttribute("src") || "";
        return { id: `${title.toLowerCase()}|${imageUrl}`, title, price, priceText, image: imageUrl };
    };

    document.querySelectorAll(".product-card").forEach((card) => {
        if (card.querySelector("[data-add-to-cart]")) return;
        const item = productFromCard(card);
        const button = document.createElement("button");
        button.className = "add-to-cart-button";
        button.type = "button";
        button.dataset.addToCart = "";
        button.textContent = "Add to cart";
        button.setAttribute("aria-label", `Add ${item.title} to cart`);
        button.addEventListener("click", () => {
            const cart = getCart();
            const existing = cart.find((entry) => entry.id === item.id);
            if (existing) existing.quantity += 1;
            else cart.push({ ...item, quantity: 1 });
            saveCart(cart);
            button.textContent = "Added to cart";
            window.setTimeout(() => { button.textContent = "Add to cart"; }, 1400);
        });
        card.append(button);
    });

    const cartList = document.querySelector("[data-cart-list]");
    if (cartList) {
        const empty = document.querySelector("[data-cart-empty]");
        const summary = document.querySelector("[data-cart-summary]");
        const subtotal = document.querySelector("[data-cart-subtotal]");
        const renderCart = () => {
            const cart = getCart();
            cartList.replaceChildren();
            if (empty) empty.hidden = cart.length > 0;
            if (summary) summary.hidden = cart.length === 0;
            for (const item of cart) {
                const row = document.createElement("article");
                row.className = "cart-item";
                const image = document.createElement("img");
                image.src = item.image;
                image.alt = "";
                image.loading = "lazy";
                const details = document.createElement("div");
                details.className = "cart-item-details";
                const name = document.createElement("h2");
                name.textContent = item.title;
                const price = document.createElement("p");
                price.textContent = item.price === null ? "Price to confirm" : item.price === 0 ? "Free" : `$${item.price.toLocaleString("en-US", { minimumFractionDigits: 2 })}`;
                const controls = document.createElement("div");
                controls.className = "cart-item-controls";
                const quantity = document.createElement("label");
                quantity.textContent = "Qty";
                const input = document.createElement("input");
                input.type = "number";
                input.min = "1";
                input.max = "99";
                input.value = item.quantity;
                input.setAttribute("aria-label", `Quantity for ${item.title}`);
                input.addEventListener("change", () => {
                    const next = getCart();
                    const target = next.find((entry) => entry.id === item.id);
                    if (target) target.quantity = Math.max(1, Math.min(99, Number(input.value) || 1));
                    saveCart(next);
                    renderCart();
                });
                quantity.append(input);
                const remove = document.createElement("button");
                remove.type = "button";
                remove.className = "cart-remove";
                remove.textContent = "Remove";
                remove.addEventListener("click", () => {
                    const next = getCart().filter((entry) => entry.id !== item.id);
                    saveCart(next);
                    renderCart();
                });
                controls.append(quantity, remove);
                details.append(name, price, controls);
                row.append(image, details);
                cartList.append(row);
            }
            const total = cart.reduce((sum, item) => sum + (item.price ?? 0) * item.quantity, 0);
            if (subtotal) subtotal.textContent = `$${total.toLocaleString("en-US", { minimumFractionDigits: 2 })}`;
            updateCount(cart);
        };
        renderCart();
    }
    updateCount();
})();
