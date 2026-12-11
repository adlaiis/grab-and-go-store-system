document.addEventListener("DOMContentLoaded", function () {
    var products = window.inventoryProducts || [];
    var search = document.querySelector("[data-product-search]");
    var productId = document.querySelector("[data-product-id]");
    var price = document.querySelector("[data-product-price]");
    var quantity = document.querySelector("[data-product-quantity]");
    var total = document.querySelector("[data-product-total]");
    var oldProductId = window.oldProductId || "";
    var oldQuantity = parseInt(window.oldQuantity || 0);

    if (!search || !productId || !price || !quantity || !total) {
        return;
    }

    //find product
    function findProduct(value) {
        value = value.toLowerCase();

        for (var i = 0; i < products.length; i++) {
            var product = products[i];
            var codeLabel = product.product_code + " - " + product.product_name;
            var nameLabel = product.product_name + " (" + product.product_code + ")";

            if (
                codeLabel.toLowerCase() === value ||
                nameLabel.toLowerCase() === value ||
                product.product_name.toLowerCase() === value ||
                product.product_code.toLowerCase() === value ||
                product.product_id == value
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
    }

    //show product
    function showProduct(product) {
        if (product) {
            productId.value = product.product_id;
            price.value = parseFloat(product.price).toFixed(2);
            quantity.max = product.quantity_available;

            if (oldProductId == product.product_id) {
                quantity.max = parseInt(product.quantity_available) + oldQuantity;
            }
        } else {
            productId.value = "";
            price.value = "";
            quantity.removeAttribute("max");
        }

        updateTotal();
    }

    search.addEventListener("input", function () {
        var product = findProduct(search.value);

        showProduct(product);
    });

    quantity.addEventListener("input", updateTotal);

    if (search.value !== "") {
        showProduct(findProduct(search.value));
    }
});
