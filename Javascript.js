
// =====================================
// CHICK GO - DYNAMIC PRODUCT SYSTEM
// =====================================

let allProducts = [];

let chickenProducts = {};
let drinkProducts = {};
let addOnProducts = {};

// =====================================
// ORDER INFORMATION
// =====================================

let selectedFood = "";
let foodPrice = 0;
let quantity = 1;

let chickenOrders = {};
let drinkOrders = {};
let addOnOrders = {};

// =====================================
// LOAD PRODUCTS FROM PHP
// =====================================

async function loadProducts() {

    const container = document.getElementById("productContainer");

    try {

        const response = await fetch("get-products.php", {
            cache: "no-store"
        });

        if (!response.ok) {
            throw new Error("Unable to load products.");
        }

        allProducts = await response.json();

        if (!Array.isArray(allProducts)) {
            throw new Error("Invalid product information.");
        }

        chickenProducts = {};
        drinkProducts = {};
        addOnProducts = {};

        allProducts.forEach(product => {

            const name = product.name;
            const price = Number(product.price);
            const category = product.category;

            if (!name || !Number.isFinite(price) || price <= 0) {
                return;
            }

            if (category === "Food") {
                chickenProducts[name] = price;
            }

            if (category === "Drinks") {
                drinkProducts[name] = price;
            }

            if (category === "Add-ons") {
                addOnProducts[name] = price;
            }

        });

        displayProducts();
        displayFlavorOptions();
        displayDrinkOptions();
        displayAddOnOptions();

    } catch (error) {

        console.error(error);

        if (container) {
            container.innerHTML =
                "<p>Unable to load products. Please refresh the page.</p>";
        }

        alert("Unable to load Chick Go products. Please refresh the page.");

    }

}

// =====================================
// DISPLAY CUSTOMER PRODUCTS
// =====================================

function displayProducts() {

    const container = document.getElementById("productContainer");

    if (!container) return;

    container.innerHTML = "";

    const foods = allProducts.filter(product =>
        product.category === "Food" &&
        Number(product.price) > 0
    );

    if (foods.length === 0) {

        container.innerHTML =
            "<p>No food products are currently available.</p>";

        return;
    }

    foods.forEach(product => {

        const card = document.createElement("div");
        card.className = "product-card";

        const image = document.createElement("img");

        image.src = product.image || "images/fried_chicken_100x100.jpg";
        image.alt = product.name;

        image.onerror = function () {
            this.style.display = "none";
        };

        const name = document.createElement("h3");
        name.textContent = product.name;

        const price = document.createElement("p");
        price.textContent = "₱" + Number(product.price).toFixed(2);

        const button = document.createElement("button");

        button.type = "button";
        button.textContent = "Order Now";

        button.addEventListener("click", function () {
            startOrder(product.name);
        });

        card.appendChild(image);
        card.appendChild(name);
        card.appendChild(price);
        card.appendChild(button);

        container.appendChild(card);

    });

}

// =====================================
// DISPLAY CHICKEN FLAVOR OPTIONS
// WITH PRODUCT IMAGES
// =====================================

function displayFlavorOptions() {

    const container = document.getElementById("flavorOptions");

    if (!container) return;

    container.innerHTML = "";

    const flavors = allProducts.filter(product =>
        product.category === "Food" &&
        Number(product.price) > 0
    );

    if (flavors.length === 0) {

        container.textContent = "No chicken flavors available.";
        return;

    }

    const grid = document.createElement("div");
    grid.className = "flavor-grid";

    flavors.forEach(product => {

        const card = document.createElement("div");
        card.className = "flavor-card";

        // PRODUCT IMAGE

        const image = document.createElement("img");

        image.src = product.image || "images/fried_chicken_100x100.jpg";
        image.alt = product.name;
        image.loading = "lazy";

        image.onerror = function () {
            this.style.display = "none";
        };

        // PRODUCT NAME

        const name = document.createElement("h3");
        name.textContent = product.name;

        // PRODUCT PRICE

        const price = document.createElement("p");

        price.textContent =
            "₱" + Number(product.price).toFixed(2);

        // SELECT BUTTON

        const button = document.createElement("button");

        button.type = "button";
        button.className = "flavor-select-btn";
        button.textContent = "Choose Flavor";

        button.addEventListener("click", function () {
            addAnotherFlavor(product.name);
        });

        // ADD ELEMENTS TO CARD

        card.appendChild(image);
        card.appendChild(name);
        card.appendChild(price);
        card.appendChild(button);

        grid.appendChild(card);

    });

    container.appendChild(grid);

}

// =====================================
// DISPLAY DRINK OPTIONS
// =====================================

function displayDrinkOptions() {

    const container = document.getElementById("drinkOptions");

    if (!container) return;

    container.innerHTML = "";

    Object.entries(drinkProducts).forEach(([name, price]) => {

        const item = createQuantityOption(
            name,
            price,
            "drink"
        );

        container.appendChild(item);

    });

    if (Object.keys(drinkProducts).length === 0) {

        container.textContent = "No drinks available.";

    }

}

// =====================================
// DISPLAY ADD-ON OPTIONS
// =====================================

function displayAddOnOptions() {

    const container = document.getElementById("addOnOptions");

    if (!container) return;

    container.innerHTML = "";

    Object.entries(addOnProducts).forEach(([name, price]) => {

        const item = createQuantityOption(
            name,
            price,
            "addon"
        );

        container.appendChild(item);

    });

    if (Object.keys(addOnProducts).length === 0) {

        container.textContent = "No add-ons available.";

    }

}

// =====================================
// CREATE DYNAMIC QUANTITY CONTROL
// =====================================

function createQuantityOption(name, price, type) {

    const item = document.createElement("div");
    item.className = "drink-choice";

    const info = document.createElement("div");
    info.className = "drink-info";

    const productName = document.createElement("strong");
    productName.textContent = name;

    const productPrice = document.createElement("span");
    productPrice.textContent = "₱" + price.toFixed(2) + " each";

    info.appendChild(productName);
    info.appendChild(productPrice);

    const controls = document.createElement("div");
    controls.className = "drink-quantity";

    const minus = document.createElement("button");
    minus.type = "button";
    minus.textContent = "−";

    const display = document.createElement("span");
    display.textContent = "0";

    const plus = document.createElement("button");
    plus.type = "button";
    plus.textContent = "+";

    function updateQuantity(amount) {

        const orders = type === "drink"
            ? drinkOrders
            : addOnOrders;

        const current = orders[name] || 0;

        orders[name] = Math.max(
            0,
            Math.min(99, current + amount)
        );

        display.textContent = orders[name];

        updateDrinkDisplay();

    }

    minus.addEventListener("click", function () {
        updateQuantity(-1);
    });

    plus.addEventListener("click", function () {
        updateQuantity(1);
    });

    controls.appendChild(minus);
    controls.appendChild(display);
    controls.appendChild(plus);

    item.appendChild(info);
    item.appendChild(controls);

    return item;

}

// =====================================
// START ORDER
// =====================================

function startOrder(food) {

    if (!Object.prototype.hasOwnProperty.call(chickenProducts, food)) {
        alert("This chicken product is currently unavailable.");
        return;
    }

    selectedFood = food;
    foodPrice = chickenProducts[food];
    quantity = 1;

    chickenOrders = {};
    drinkOrders = {};
    addOnOrders = {};

    chickenOrders[food] = 1;

    document.getElementById("quantity").textContent = quantity;

    document.getElementById("selectedFood").textContent =
        food + " - ₱" + foodPrice.toFixed(2);

    updateDrinkDisplay();

    openPopup();
    showStep("foodStep");

}

// =====================================
// CHICKEN QUANTITY
// =====================================

function changeQuantity(amount) {

    if (!Object.prototype.hasOwnProperty.call(chickenProducts, selectedFood)) {
        return;
    }

    quantity = Math.max(
        1,
        Math.min(99, quantity + amount)
    );

    chickenOrders[selectedFood] = quantity;

    document.getElementById("quantity").textContent = quantity;

}

// =====================================
// ADD ANOTHER CHICKEN FLAVOR
// =====================================

function showFlavorOptions() {

    displayFlavorOptions();
    showStep("flavorStep");

}

function addAnotherFlavor(food) {

    if (!Object.prototype.hasOwnProperty.call(chickenProducts, food)) {
        alert("This chicken flavor is unavailable.");
        return;
    }

    if (!chickenOrders[food]) {
        chickenOrders[food] = 1;
    }

    selectedFood = food;
    foodPrice = chickenProducts[food];
    quantity = chickenOrders[food];

    document.getElementById("selectedFood").textContent =
        food + " - ₱" + foodPrice.toFixed(2);

    document.getElementById("quantity").textContent = quantity;

    showStep("foodStep");

}

// =====================================
// POPUP FUNCTIONS
// =====================================

function openPopup() {

    document.getElementById("orderPopup").style.display = "flex";

}

function closePopup() {

    document.getElementById("orderPopup").style.display = "none";

}

function showStep(step) {

    const steps = [
        "foodStep",
        "flavorStep",
        "drinkQuestion",
        "drinkStep",
        "summaryStep",
        "paymentStep",
        "successStep"
    ];

    steps.forEach(id => {

        const element = document.getElementById(id);

        if (element) {
            element.style.display = "none";
        }

    });

    const selectedStep = document.getElementById(step);

    if (selectedStep) {
        selectedStep.style.display = "block";
    }

}

// =====================================
// DRINK SELECTION
// =====================================

function chooseDrink() {

    showStep("drinkQuestion");

}

function showDrinks() {

    displayDrinkOptions();
    displayAddOnOptions();

    updateDrinkDisplay();

    showStep("drinkStep");

}

function continueFromDrinks() {

    showSummary();

}

// =====================================
// DRINK AND ADD-ON DISPLAY
// =====================================

function updateDrinkDisplay() {

    document.querySelectorAll("#drinkOptions .drink-choice").forEach(item => {

        const name = item.querySelector("strong").textContent;

        const quantityDisplay = item.querySelector(".drink-quantity span");

        if (quantityDisplay) {
            quantityDisplay.textContent = drinkOrders[name] || 0;
        }

    });

    document.querySelectorAll("#addOnOptions .drink-choice").forEach(item => {

        const name = item.querySelector("strong").textContent;

        const quantityDisplay = item.querySelector(".drink-quantity span");

        if (quantityDisplay) {
            quantityDisplay.textContent = addOnOrders[name] || 0;
        }

    });

    updateDrinkTotal();

}

// =====================================
// CALCULATE TOTALS
// =====================================

function getChickenTotal() {

    let total = 0;

    for (const food in chickenOrders) {
        total += chickenOrders[food] * chickenProducts[food];
    }

    return total;

}

function getDrinkTotal() {

    let total = 0;

    for (const drink in drinkOrders) {
        total += drinkOrders[drink] * drinkProducts[drink];
    }

    return total;

}

function getAddOnTotal() {

    let total = 0;

    for (const addon in addOnOrders) {
        total += addOnOrders[addon] * addOnProducts[addon];
    }

    return total;

}

function getGrandTotal() {

    return (
        getChickenTotal() +
        getDrinkTotal() +
        getAddOnTotal()
    );

}

function updateDrinkTotal() {

    const element = document.getElementById("drinkTotal");

    if (element) {

        element.textContent =
            "Drinks and Add-ons Total: ₱" +
            (getDrinkTotal() + getAddOnTotal()).toFixed(2);

    }

}

// =====================================
// SAFE TEXT FOR ORDER SUMMARY
// =====================================

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, character => {

        const entities = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        };

        return entities[character];

    });

}

// =====================================
// ORDER SUMMARY
// =====================================

function showSummary() {

    let summary = "";

    summary += "<h3>Chicken Orders</h3>";

    let hasChicken = false;

    for (const food in chickenOrders) {

        const qty = chickenOrders[food];

        if (qty > 0) {

            hasChicken = true;

            summary += `
                <p>
                    ${escapeHTML(food)} × ${qty}
                    — ₱${(qty * chickenProducts[food]).toFixed(2)}
                </p>
            `;

        }

    }

    if (!hasChicken) {
        summary += "<p>No chicken selected</p>";
    }

    // ADD-ONS

    summary += "<h3>Add-ons</h3>";

    let hasAddOns = false;

    for (const addon in addOnOrders) {

        const qty = addOnOrders[addon];

        if (qty > 0) {

            hasAddOns = true;

            summary += `
                <p>
                    ${escapeHTML(addon)} × ${qty}
                    — ₱${(qty * addOnProducts[addon]).toFixed(2)}
                </p>
            `;

        }

    }

    if (!hasAddOns) {
        summary += "<p>No add-ons</p>";
    }

    // DRINKS

    summary += "<h3>Drinks</h3>";

    let hasDrinks = false;

    for (const drink in drinkOrders) {

        const qty = drinkOrders[drink];

        if (qty > 0) {

            hasDrinks = true;

            summary += `
                <p>
                    ${escapeHTML(drink)} × ${qty}
                    — ₱${(qty * drinkProducts[drink]).toFixed(2)}
                </p>
            `;

        }

    }

    if (!hasDrinks) {
        summary += "<p>No drinks</p>";
    }

    document.getElementById("orderSummary").innerHTML = summary;

    document.getElementById("totalPrice").textContent =
        "Total: ₱" + getGrandTotal().toFixed(2);

    showStep("summaryStep");

}

// =====================================
// PAYMENT
// =====================================

function showPayment() {

    showStep("paymentStep");

}

// =====================================
// COMPLETE ORDER
// =====================================

function completeOrder(paymentMethod) {

    if (Object.keys(chickenOrders).length === 0) {

        alert("Please select chicken first.");
        return;

    }

    // VALIDATE CHICKEN

    const validChicken = {};

    for (const food in chickenOrders) {

        const qty = chickenOrders[food];

        if (
            Object.prototype.hasOwnProperty.call(chickenProducts, food) &&
            Number.isInteger(qty) &&
            qty > 0 &&
            qty <= 99
        ) {

            validChicken[food] = qty;

        }

    }

    if (Object.keys(validChicken).length === 0) {

        alert("Please select at least one chicken flavor.");
        return;

    }

    // VALIDATE DRINKS

    const validDrinks = {};

    for (const drink in drinkOrders) {

        const qty = drinkOrders[drink];

        if (
            Object.prototype.hasOwnProperty.call(drinkProducts, drink) &&
            Number.isInteger(qty) &&
            qty >= 0 &&
            qty <= 99
        ) {

            validDrinks[drink] = qty;

        } else {

            alert("Invalid drink quantity.");
            return;

        }

    }

    // VALIDATE ADD-ONS

    const validAddOns = {};

    for (const addon in addOnOrders) {

        const qty = addOnOrders[addon];

        if (
            Object.prototype.hasOwnProperty.call(addOnProducts, addon) &&
            Number.isInteger(qty) &&
            qty >= 0 &&
            qty <= 99
        ) {

            validAddOns[addon] = qty;

        } else {

            alert("Invalid add-on quantity.");
            return;

        }

    }

    // VALIDATE PAYMENT

    const allowedPayments = [
        "Cash on Delivery",
        "GCash",
        "Cash on Pick-up"
    ];

    if (!allowedPayments.includes(paymentMethod)) {

        alert("Invalid payment method.");
        return;

    }

    // SEND CHICKEN INFORMATION

    document.getElementById("phpChicken").value =
        JSON.stringify(validChicken);

    // SEND TOTAL CHICKEN QUANTITY

    document.getElementById("phpQuantity").value =
        Object.values(validChicken).reduce(
            (a, b) => a + b,
            0
        );

    // SEND DRINK INFORMATION

    document.getElementById("phpDrink").value =
        JSON.stringify(validDrinks);

    // SEND ADD-ON INFORMATION

    document.getElementById("phpAddOn").value =
        JSON.stringify(validAddOns);

    // SEND PAYMENT METHOD

    document.getElementById("phpPayment").value =
        paymentMethod;

    // SUBMIT ORDER

    document.getElementById("phpOrderForm").submit();

}

// =====================================
// START WHEN PAGE LOADS
// =====================================

document.addEventListener("DOMContentLoaded", loadProducts);
