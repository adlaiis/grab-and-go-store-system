// New Sale / Edit Sale form: pick a product by name or code, then the form fills in the
// product ID (hidden), shows how many are in stock, and shows the total as you type the quantity.
document.addEventListener("DOMContentLoaded", function () {
    var products = window.inventoryProducts || [];
    var search = document.querySelector("[data-product-search]");
    var productId = document.querySelector("[data-product-id]");
    var price = document.querySelector("[data-product-price]");
    var quantity = document.querySelector("[data-product-quantity]");
    var total = document.querySelector("[data-product-total]");
    var totalDisplay = document.querySelector("[data-product-total-display]");
    var totalDetail = document.querySelector("[data-product-total-detail]");
    var stockHint = document.querySelector("[data-product-stock]");
    var oldProductId = window.oldProductId || "";
    var oldQuantity = parseInt(window.oldQuantity || 0);

    if (!search || !productId || !price || !quantity || !total) {
        return;
    }

    var peso = new Intl.NumberFormat("en-PH", { style: "currency", currency: "PHP" });

    //find product
    function findProduct(value) {
        value = value.trim().toLowerCase();
        if (value === "") return "";

        for (var i = 0; i < products.length; i++) {
            var product = products[i];
            var codeLabel = product.product_code + " - " + product.product_name;
            var nameLabel = product.product_name + " (" + product.product_code + ")";

            if (
                codeLabel.toLowerCase() === value ||
                nameLabel.toLowerCase() === value ||
                product.product_name.toLowerCase() === value ||
                product.product_code.toLowerCase() === value ||
                String(product.product_id) === value
            ) {
                return product;
            }
        }

        return "";
    }

    //update total
    function updateTotal() {
        var productPrice = parseFloat(price.value || 0);
        var quantitySold = parseInt(quantity.value || 0);
        var amount = productPrice * quantitySold;

        total.value = amount > 0 ? amount.toFixed(2) : "";
        if (totalDisplay) totalDisplay.textContent = peso.format(amount > 0 ? amount : 0);
        if (totalDetail) {
            totalDetail.textContent = productPrice > 0 && quantitySold > 0
                ? quantitySold + " × " + peso.format(productPrice)
                : "Pick a product and enter a quantity";
        }
    }

    //show product
    function showProduct(product) {
        var available = 0;
        if (product) {
            productId.value = product.product_id;
            price.value = parseFloat(product.price).toFixed(2);
            available = parseInt(product.quantity_available);
            if (oldProductId == product.product_id) {
                available += oldQuantity; // editing: the items already in this sale count as available
            }
            quantity.max = available;
            search.setCustomValidity("");
        } else {
            productId.value = "";
            price.value = "";
            quantity.removeAttribute("max");
            // stops the form being sent with a name that isn't a real product
            search.setCustomValidity(search.value.trim() === "" ? "" : "Pick a product from the list.");
        }

        if (stockHint) {
            stockHint.classList.remove("is-low", "is-out");
            if (!product) {
                stockHint.textContent = search.value.trim() === "" ? "" : "No matching product. Pick one from the list.";
                if (search.value.trim() !== "") stockHint.classList.add("is-out");
            } else if (available <= 0) {
                stockHint.textContent = "Out of stock";
                stockHint.classList.add("is-out");
            } else {
                stockHint.textContent = available + " in stock · " + peso.format(parseFloat(product.price)) + " each";
                if (available < 20) stockHint.classList.add("is-low");
            }
        }

        updateTotal();
    }

    search.addEventListener("input", function () {
        showProduct(findProduct(search.value));
    });

    quantity.addEventListener("input", updateTotal);

    if (search.value !== "") {
        showProduct(findProduct(search.value));
    } else {
        updateTotal();
    }
});
