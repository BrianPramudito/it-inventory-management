
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const inventoryTable = document.getElementById("inventoryTable");
const noResults = document.getElementById("noResults");

function filterInventory() {

    const searchValue = searchInput.value.toLowerCase().trim();
    const selectedCategory = categoryFilter.value.toLowerCase();

    const rows = inventoryTable.querySelectorAll("tbody tr");

    let visibleCount = 0;

    rows.forEach(row => {

        const categoryCell = row.querySelector("[data-category]");

        // Abaikan baris kosong
        if (!categoryCell) {
            return;
        }

        const rowText = row.textContent.toLowerCase();
        const rowCategory = categoryCell.dataset.category.toLowerCase();

        const matchesSearch = rowText.includes(searchValue);

        const matchesCategory =
            selectedCategory === "" ||
            rowCategory === selectedCategory;

        const isVisible = matchesSearch && matchesCategory;

        row.hidden = !isVisible;

        if (isVisible) {
            visibleCount++;
        }

    });

    noResults.hidden = visibleCount !== 0;

}

searchInput.addEventListener("input", filterInventory);

categoryFilter.addEventListener("change", filterInventory);
