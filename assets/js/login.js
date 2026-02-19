function updateSubtotal() {
  let items = document.querySelectorAll(".cart-item");
  let subtotal = 0;
  let totalQty = 0;

  items.forEach(item => {
    let price = parseInt(item.querySelector(".price").innerText.replace("৳",""));
    let qty = parseInt(item.querySelector(".qty-select").value);

    if(qty > 0){   // only count if qty > 0
      subtotal += price * qty;
      totalQty += qty;
    }
  });

  document.getElementById("subtotal").innerText = `Subtotal (${totalQty} items): ৳${subtotal}`;
}

// When quantity changes
document.querySelectorAll(".qty-select").forEach(select => {
  select.addEventListener("change", updateSubtotal);
});

// Initial calculation
updateSubtotal();



