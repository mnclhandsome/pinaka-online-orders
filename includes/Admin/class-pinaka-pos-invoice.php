<?php
if (!defined('ABSPATH')) {
    exit;
}

class Warehouse {

    public function __construct() {

        add_action('init', [$this, 'register_warehouse_post_type']);
        add_action('add_meta_boxes', [$this, 'add_warehouse_meta_box']);
        add_action('save_post_warehouse', [$this, 'save_warehouse_meta']);

        add_filter('manage_warehouse_posts_columns', [$this, 'set_custom_columns']);
        add_action('manage_warehouse_posts_custom_column', [$this, 'custom_column_content'], 10, 2);

        add_action('rest_api_init', [$this, 'register_warehouse_rest_routes']);
        add_action('admin_head', function () {
            echo '<style>#wpfooter{display:none!important;}</style>';
        });
        add_action('admin_head', [$this, 'add_export_button_near_title']);
        add_action('admin_footer', [$this, 'render_export_popup']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_export_scripts']);
        add_action('wp_ajax_export_warehouse_csv', [$this, 'export_warehouse_csv']);

        add_action('pre_get_posts', [$this, 'fix_product_ordering']);
            }

    public function fix_product_ordering($query) {

    if (!is_admin() || !$query->is_main_query()) {
        return;
    }

    global $pagenow;

    // Only run on product list page
    if ($pagenow !== 'edit.php') {
        return;
    }

    if ($query->get('post_type') === 'product') {

        // Don't override if user manually sorted
        if (!isset($_GET['orderby'])) {
            $query->set('orderby', 'modified');
            $query->set('order', 'DESC');
        }
    }
}
    /*
    REGISTER CPT
    */
    public function register_warehouse_post_type() {

        register_post_type('warehouse', [

            'labels' => [
                'name' => 'Warehouse',
                'singular_name' => 'Warehouse',
                'add_new_item' => 'Add New Warehouse',
                'edit_item' => 'Edit Warehouse',
                'view_item' => 'View Warehouse',
                'search_items' => 'Search Warehouse'
            ],

            'public' => true,
            'show_ui' => true,
            'menu_icon' => 'dashicons-store',
            'supports' => ['title'],
            'show_in_rest' => false
        ]);
    }

    /*
    META BOX
    */
    public function add_warehouse_meta_box() {

        add_meta_box(
            'warehouse_details',
            'Warehouse Details',
            [$this, 'render_warehouse_meta_box'],
            'warehouse',
            'normal',
            'high'
        );
    }
public function add_export_button($post_type) {

    if ($post_type !== 'warehouse') return;

    // ✅ Prevent duplicate rendering
    static $added = false;

    if ($added) return;

    $added = true;

    echo '<button type="button" class="button button-primary" id="warehouse-export-btn" style="margin-left:10px;">
            Export CSV
          </button>';
}
public function add_export_button_near_title() {

    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'warehouse') return;

    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // Find "Add New" button
        const addNewBtn = document.querySelector('.page-title-action');

        if (addNewBtn) {

            // Prevent duplicate
            if (document.getElementById('warehouse-export-btn')) return;

            // Create Export button
            const exportBtn = document.createElement('a');
            exportBtn.href = '#';
            exportBtn.id = 'warehouse-export-btn';
            exportBtn.className = 'page-title-action';
            exportBtn.innerText = 'Export CSV';

            // Insert after Add New
            addNewBtn.insertAdjacentElement('afterend', exportBtn);
        }
    });
    </script>
    <?php
}
public function render_export_popup() {

    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'warehouse') return;
?>

<div id="warehouse-export-popup" style="display:none;">
    <div class="warehouse-popup-box">

        <h2>Export Warehouse to CSV</h2>

        <p>This tool allows you to generate and download a CSV file containing warehouse data.</p>

        <label><strong>Which columns should be exported?</strong></label><br>
        <select id="export-columns" style="width:100%;">
            <option value="all">Export all columns</option>
        </select>

        <br><br>

        <label><strong>Export custom meta?</strong></label><br>
        <input type="checkbox" id="export-meta"> Yes, export all custom meta

        <br><br>

        <button class="button button-primary" id="generate-warehouse-csv">
            Generate CSV
        </button>

        <button class="button" id="close-warehouse-popup">Close</button>

    </div>
</div>

<style>
    /* Increase popup size */
#inventory-popup {
    width: 80%;
    max-width: 900px;
}

/* Make content scrollable */
#inventory-popup .popup-content {
    max-height: 70vh;   /* responsive height */
    overflow-y: auto;
    padding: 15px;
}
#warehouse-export-popup {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
}
.warehouse-popup-box {
    background: #fff;
    width: 500px;
    margin: 8% auto;
    padding: 20px;
    border-radius: 8px;
}
#inventory-popup table {
    width: 100%;
    border-collapse: collapse;
}

#inventory-popup th,
#inventory-popup td {
    padding: 10px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid #ddd;
}

/* Prevent breaking of text like "milk packet 50" */
#inventory-popup td:first-child {
    white-space: nowrap;
}

/* Align numbers properly */
#inventory-popup td:nth-child(2),
#inventory-popup td:nth-child(3),
#inventory-popup td:nth-child(4) {
    text-align: center;
    width: 120px;
}

/* Dropdown column */
#inventory-popup td:last-child {
    width: 250px;
}
.product-select {
    width: 100%;
    padding: 5px;
}

.price-option {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 5px;
}
/* Main popup container */
#inventory-popup {
    width: 85%;
    max-width: 1000px;
}

/* Increase overall modal height */
#inventory-popup .popup-content {
    height: 85vh;          /* 🔥 Increase height */
    max-height: 85vh;
    overflow-y: auto;      /* Scroll inside */
    padding: 20px;
}

/* If using WordPress modal (common case) */
body .ui-dialog,
body .modal,
body .woocommerce-layout__modal {
    height: 90vh !important;
    max-height: 90vh !important;
}

/* Inner content scroll fix */
.ui-dialog-content {
    height: 100% !important;
    overflow-y: auto !important;
}
</style>

<?php
}
public function export_warehouse_csv() {

    if (!current_user_can('manage_options')) {
        wp_die('Unauthorized');
    }

    $export_meta = isset($_GET['meta']) ? intval($_GET['meta']) : 0;

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=warehouse_export.csv');

    $output = fopen('php://output', 'w');

    // Header
    fputcsv($output, [
        'ID',
        'Title',
        'Vendor',
        'Subtotal',
        'Tax',
        'Total',
        'Items'
    ]);

    $posts = get_posts([
        'post_type' => 'warehouse',
        'posts_per_page' => -1
    ]);

    foreach ($posts as $post) {

        $vendor   = get_post_meta($post->ID, '_warehouse_vendor_name', true);
        $subtotal = get_post_meta($post->ID, '_warehouse_subtotal', true);
        $tax      = get_post_meta($post->ID, '_warehouse_tax', true);
        $total    = get_post_meta($post->ID, '_warehouse_total', true);
        $items    = get_post_meta($post->ID, '_warehouse_items', true);

        fputcsv($output, [
            $post->ID,
            $post->post_title,
            $vendor,
            $subtotal,
            $tax,
            $total,
            $items
        ]);

        // 🔥 OPTIONAL: export ALL meta
        if ($export_meta) {
            $all_meta = get_post_meta($post->ID);

            foreach ($all_meta as $key => $values) {
                foreach ($values as $value) {
                    fputcsv($output, ['', '', $key, $value]);
                }
            }
        }
    }

    fclose($output);
    exit;
}
public function enqueue_export_scripts() {

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'warehouse') return;

    wp_enqueue_script('jquery');

    wp_add_inline_script('jquery', '
        jQuery(document).ready(function($){

            // OPEN POPUP
            $(document).on("click", "#warehouse-export-btn", function(){
                $("#warehouse-export-popup").fadeIn();
            });

            // CLOSE POPUP
            $(document).on("click", "#close-warehouse-popup", function(){
                $("#warehouse-export-popup").fadeOut();
            });

            // DOWNLOAD CSV
            $(document).on("click", "#generate-warehouse-csv", function(){

                const exportMeta = $("#export-meta").is(":checked") ? 1 : 0;

                window.location.href = ajaxurl + "?action=export_warehouse_csv&meta=" + exportMeta;
            });

        });
    ');
}
    /*
    META BOX UI
    */
    public function render_warehouse_meta_box($post) {

        $invoice = get_post_meta($post->ID, '_warehouse_invoice_num', true);
        $vendor  = get_post_meta($post->ID, '_warehouse_vendor_name', true);
        $items   = get_post_meta($post->ID, '_warehouse_items', true);
        $subtotal = get_post_meta($post->ID, '_warehouse_subtotal', true);
        $tax      = get_post_meta($post->ID, '_warehouse_tax', true);
        $total   = get_post_meta($post->ID, '_warehouse_total', true);

        wp_nonce_field('save_warehouse_meta', 'warehouse_nonce');
?>

<table class="form-table">

<tr>
<th>Invoice Number</th>
<td>
<input type="text" name="warehouse_invoice_num"
value="<?php echo esc_attr($invoice); ?>" style="width:300px;">
</td>
</tr>

<tr>
<th>Vendor Name</th>
<td>
<input type="text" name="warehouse_vendor_name"
value="<?php echo esc_attr($vendor); ?>" style="width:300px;">
</td>
</tr>

<tr>
<th>Items</th>
<td>

<?php
$decoded_items = !empty($items) ? json_decode($items, true) : [];
?>

<table id="warehouse-items-table" style="width:100%;border-collapse:collapse;">
<thead>
<tr>
<th>Item Name</th>
<th>Cases</th>
<th>Units/Case</th>
<th>Unit Size</th>
<th>Total Qty</th>
<th>Price/Case</th>
<th>Total Price</th>
<th></th>
</tr>
</thead>

<tbody>

<?php if (!empty($decoded_items)) : ?>
<?php foreach ($decoded_items as $item) : ?>
<tr>

<td>
<input type="text" name="item_name[]" 
value="<?php echo esc_attr($item['product_name'] ?? ''); ?>">
</td>

<td>
<input type="number" class="cases" name="cases_qty[]" 
value="<?php echo esc_attr($item['cases_qty'] ?? 0); ?>">
</td>

<td>
<input type="number" class="units" name="units_per_case[]" 
value="<?php echo esc_attr($item['units_per_case'] ?? 0); ?>">
</td>

<td>
<input type="text" name="unit_size[]" 
value="<?php echo esc_attr($item['unit_size'] ?? ''); ?>">
</td>

<td>
<input type="number" class="total_qty" name="total_units[]" readonly
value="<?php echo esc_attr($item['total_units'] ?? 0); ?>">
</td>

<td>
<input type="number" class="price" name="price_per_case[]" 
value="<?php echo esc_attr($item['price_per_case'] ?? 0); ?>">
</td>

<td>
<input type="number" class="total_price" readonly>
</td>

<td>
<button class="button remove-item">Remove</button>
</td>

</tr>
<?php endforeach; ?>
<?php endif; ?>

</tbody>
</table>
<script>
(function () {
    function toNumber(value) {
        const n = parseFloat(value);
        return Number.isFinite(n) ? n : 0;
    }

    function calculateRow(row) {
        if (!row) return;

        const casesInput = row.querySelector('.cases');
        const unitsInput = row.querySelector('.units');
        const priceInput = row.querySelector('.price');

        const cases = casesInput ? toNumber(casesInput.value) : 0;
        const units = unitsInput ? toNumber(unitsInput.value) : 0;
        const price = priceInput ? toNumber(priceInput.value) : 0;

        const totalQtyEl = row.querySelector('.total_qty');
        if (totalQtyEl && cases > 0 && units > 0) {
            totalQtyEl.value = cases * units;
        }

        let totalPrice = 0;
        if (cases > 0 && units > 0) {
            totalPrice = cases * price;
        } else {
            const totalQty = totalQtyEl ? toNumber(totalQtyEl.value) : 0;
            totalPrice = totalQty * price;
        }

        const totalPriceEl = row.querySelector('.total_price');
        if (totalPriceEl) totalPriceEl.value = totalPrice;
    }

    function recalcAllRows() {
        document.querySelectorAll('#warehouse-items-table tbody tr').forEach(calculateRow);
    }

    document.addEventListener('input', function (e) {
        const t = e.target;
        if (!t) return;

        if (
            t.classList.contains('cases') ||
            t.classList.contains('units') ||
            t.classList.contains('price')
        ) {
            calculateRow(t.closest('tr'));
        }
    });

    document.addEventListener('click', function (e) {
        const t = e.target;
        if (!t) return;

        if (t.id === 'add-item') {
            e.preventDefault();

            const tableBody = document.querySelector('#warehouse-items-table tbody');
            if (!tableBody) return;

            const rowHtml = `
                <tr>
                    <td><input type="text" name="item_name[]"></td>
                    <td><input type="number" class="cases" name="cases_qty[]" value="0" min="0" step="1"></td>
                    <td><input type="number" class="units" name="units_per_case[]" value="0" min="0" step="1"></td>
                    <td><input type="text" name="unit_size[]" placeholder="Eg: 1kg"></td>
                    <td><input type="number" class="total_qty" name="total_units[]" readonly value="0"></td>
                    <td>
                        <input type="number" class="price" name="price_per_case[]" 
                        value="<?php echo esc_attr($item['price_per_case'] ?? 0); ?>">
                        </td>
                    <td><input type="number" class="total_price" readonly value="0"></td>
                    <td><button class="button remove-item">Remove</button></td>
                </tr>
            `;

            tableBody.insertAdjacentHTML('beforeend', rowHtml);
            recalcAllRows();
            return;
        }

        if (t.classList.contains('remove-item')) {
            e.preventDefault();
            const row = t.closest('tr');
            if (row) row.remove();
            return;
        }
    });

    document.addEventListener('DOMContentLoaded', recalcAllRows);
})();
</script>
<br>

<button type="button" id="add-item" class="button button-primary">Add Item</button>

</td>
</tr>

<tr>
<th>Add to Inventory</th>
<td>
<button
    type="button"
    id="warehouse-add-to-inventory"
    class="button button-secondary"
    data-warehouse-id="<?php echo esc_attr($post->ID); ?>"
>
    Add to Inventory
</button>
</td>
</tr>

<tr>
<th>Subtotal</th>
<td>
<input type="text" name="warehouse_subtotal"
value="<?php echo esc_attr('$' .number_format((float)$subtotal, 2)); ?>" style="width:300px;">
</td>
</tr>

<tr>
<th>Tax</th>
<td>
<input type="text" name="warehouse_tax"
value="<?php echo esc_attr('$' . number_format((float)$tax, 2)); ?>" style="width:300px;">
</td>
</tr>

<tr>
<th>Total</th>
<td>
<input type="text" step="0.01"
name="warehouse_total"
value="<?php echo esc_attr('$' .number_format((float)$total, 2)); ?>" style="width:300px;">
</td>
</tr>

</table>

<!-- INVENTORY MATCH POPUP -->
<div id="inventory-popup" style="
display:none;
position:fixed;
top:10%;
left:50%;
transform:translateX(-50%);
background:#fff;
padding:24px;
border:1px solid #ccc;
width:700px;
max-height:400px;
overflow:auto;
z-index:9999;
box-shadow:0 4px 12px rgba(0,0,0,0.15);
border-radius:8px;
">

    <h2 style="margin-top:0; margin-bottom:20px;">Match Invoice Items</h2>

    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th style="text-align:left; padding:10px 12px; border-bottom:1px solid #ddd;">Invoice Item</th>
                <th style="text-align:left; padding:10px 12px; border-bottom:1px solid #ddd; width:120px;">Quantity</th>
                <th style="text-align:left; padding:10px 12px; border-bottom:1px solid #ddd; width:120px;">New Price</th>
                <th style="text-align:left; padding:10px 12px; border-bottom:1px solid #ddd; width:120px;">In-Stock Price</th>
                <th style="text-align:left; padding:10px 12px; border-bottom:1px solid #ddd; width:260px;">Select Product</th>
            </tr>
        </thead>

        <tbody id="inventory-popup-body"></tbody>
    </table>

    <div style="margin-top:20px; display:flex; gap:10px;">
        <button id="confirm-inventory" class="button button-primary">Confirm</button>
        <button class="button" onclick="document.getElementById('inventory-popup').style.display='none'">
            Close
        </button>
    </div>
</div>
<!-- <h2>Match Invoice Items</h2> -->

<!-- <table style="width:100%">
<thead>
<tr>
<th>Invoice Item</th>
<th>Quantity</th>
<th>Select Product</th>
</tr>
</thead>

<tbody id="inventory-popup-body"></tbody>
</table> -->
<!-- 
<br>

<button class="button button-primary">Confirm</button>
<button class="button" onclick="document.getElementById('inventory-popup').style.display='none'">
Close
</button> -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    
    const apiBase = <?php echo wp_json_encode(rtrim(rest_url('pinaka/v1'), '/')); ?>;
    const restNonce = <?php echo wp_json_encode(wp_create_nonce('wp_rest')); ?>;

    const addToInventoryButton = document.getElementById('warehouse-add-to-inventory');
    const popup = document.getElementById('inventory-popup');
    const body = document.getElementById('inventory-popup-body');
    const confirmBtn = document.getElementById('confirm-inventory');

    if (!popup || !body || !confirmBtn || !addToInventoryButton) return;

    let cachedCategories = null;

    async function apiFetch(path, options = {}) {
        const res = await fetch(`${apiBase}${path}`, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options.headers || {}),
                'X-WP-Nonce': restNonce,
            },
        });

        if (!res.ok) {
            const text = await res.text().catch(() => '');
            throw new Error(text || `Request failed: ${res.status}`);
        }

        return res.json();
    }

    async function updateStock(productId, qty) {
        return apiFetch('/update-stock', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: qty }),
        });
    }

    async function createProduct(payload) {
        return apiFetch('/create-product', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
    }

    async function getCategories() {
        if (cachedCategories) return cachedCategories;
        cachedCategories = await apiFetch('/categories', { method: 'GET' });
        return cachedCategories;
    }

    function escapeHtml(str) {
        return String(str)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function renderSuggestions(data) {
        body.innerHTML = '';

        (data.items || []).forEach((item) => {
            const raw = item.raw_item || {};
            const itemName = raw.product_name || raw.item_name || '';
            const qty = parseInt(raw.total_units, 10) || 0;
            const suggestions = Array.isArray(item.suggestions) ? item.suggestions : [];
            const pricePerCase = parseFloat(raw.price_per_case ?? 0);
            const unitsPerCase = parseFloat(raw.units_per_case ?? 1);

            let pricePerItem = '-';

            if (pricePerCase > 0 && unitsPerCase > 0) {
                pricePerItem = (pricePerCase / unitsPerCase).toFixed(2);
            } else if (pricePerCase > 0) {
                pricePerItem = pricePerCase.toFixed(2);
            }

            let selectHtml = '';
            if (suggestions.length === 0) {
                selectHtml = `
                    <div class="no-product-box">
                        <p style="margin:0 0 8px;color:#d63638;">Product not found</p>
                        <button type="button" class="button button-primary create-product-btn">Create</button>
                        <button type="button" class="button skip-product-btn">Skip</button>
                        <div class="create-form" style="display:none;margin-top:10px;">
                            <input type="text" class="new-sku" placeholder="Enter SKU" style="width:100%;margin-bottom:5px;" />
                            <select class="category-select" style="width:100%;margin-bottom:5px;">
                                <option value="">Select Category</option>
                            </select>
                            <input type="text" class="new-category" placeholder="Or create new category" style="width:100%;" />
                        </div>
                    </div>
                `;
            } else {
                const options = suggestions
                .map(
                    (p) =>
                        `<option 
                            value="${escapeHtml(p.id)}"
                            data-price="${escapeHtml(p.price || 0)}"
                        >
                            ${escapeHtml(p.name)} (SKU: ${escapeHtml(p.sku || '')})
                        </option>`
                )
                .join('');

                selectHtml = `
                    <select class="product-select" data-qty="${escapeHtml(qty)}" style="width:100%;">
                        ${options}
                    </select>
                `;
            }
            
            const originalSelectionHtml = selectHtml;
            selectHtml = `
                <div class="manual-search-box" style="margin-bottom:8px; display:flex; gap:4px;">
                    <input type="text" class="manual-search-input" placeholder="Search by name or SKU..." style="flex:1;" />
                    <button type="button" class="button manual-search-btn" data-qty="${escapeHtml(qty)}">Search</button>
                </div>
                <div class="product-selection-area-original">
                    ${originalSelectionHtml}
                </div>
                <div class="product-selection-area" style="display:none;"></div>
            `;

body.insertAdjacentHTML(
'beforeend',
`
<tr>
    <td>${escapeHtml(itemName)}</td>
    <td>${escapeHtml(qty)}</td>

    <!-- NEW PRICE -->
    <td>$${escapeHtml(pricePerItem)}</td>

    <!-- IN-STOCK PRICE -->
    <td class="woo-price">-</td>

    <td>
        ${selectHtml}

        <div class="price-conflict" style="display:none; margin-top:8px;">
            <label>
                <input type="radio" name="price_choice_${item.index}" value="old" checked>
                Use In-Stock Price
            </label><br>

            <label>
                <input type="radio" name="price_choice_${item.index}" value="new">
                Use New Price
            </label>
        </div>
    </td>
</tr>
`
);
const lastRow = body.lastElementChild;
const select = lastRow.querySelector('.product-select');

if (select && select.options.length > 0) {
    const firstOption = select.options[0];
    const wooPrice = parseFloat(firstOption.dataset.price || 0);

    // Set Woo price column
    const wooCell = lastRow.querySelector('.woo-price');
    if (wooCell) {
        wooCell.innerText = '$' + wooPrice.toFixed(2);
    }

    // 🔥 Trigger price comparison immediately
    const invoicePrice = parseFloat(
        lastRow.children[2].innerText.replace('$', '')
    );

    const conflictBox = lastRow.querySelector('.price-conflict');

    if (Math.abs(wooPrice - invoicePrice) > 0.01) {
        conflictBox.style.display = 'block';
    }
}
        });
    }

    addToInventoryButton.addEventListener('click', async function () {
        const warehouseId = addToInventoryButton.getAttribute('data-warehouse-id');
        if (!warehouseId) {
            alert('Missing warehouse ID.');
            return;
        }

        try {
            const data = await apiFetch(`/warehouse/${encodeURIComponent(warehouseId)}/suggestions`, { method: 'GET' });
            renderSuggestions(data);
            popup.style.display = 'block';
        } catch (err) {
            alert(err && err.message ? err.message : 'Failed to fetch suggestions.');
        }
    });

    document.addEventListener('click', async function (e) {
        const t = e.target;
        if (!t) return;

        if (t.classList.contains('skip-product-btn')) {
            const row = t.closest('tr');
            if (row) row.remove();
            return;
        }

        if (t.classList.contains('create-product-btn')) {
            console.log("🟢 Create button clicked");
            const box = t.closest('.no-product-box');
            if (!box) return;

            const form = box.querySelector('.create-form');
            if (!form) return;

            form.style.display = 'block';
            t.style.display = 'none';

            const skipBtn = box.querySelector('.skip-product-btn');
            if (skipBtn) skipBtn.style.display = 'none';

            const select = form.querySelector('.category-select');
            if (!select) return;

            if (select.options.length <= 1) {
                try {
                    const categories = await getCategories();
                    (categories || []).forEach((cat) => {
                        const opt = document.createElement('option');
                        opt.value = String(cat.id);
                        opt.textContent = String(cat.name);
                        select.appendChild(opt);
                    });
                } catch (err) {
                    // Non-fatal; user can still type a new category.
                }
            }
        }

        if (t.classList.contains('manual-search-btn')) {
            const row = t.closest('tr');
            if (!row) return;

            const input = row.querySelector('.manual-search-input');
            const searchVal = input ? input.value.trim() : '';
            
            const originalArea = row.querySelector('.product-selection-area-original');
            const area = row.querySelector('.product-selection-area');
            
            if (!searchVal) {
                if (originalArea) originalArea.style.display = 'block';
                if (area) area.style.display = 'none';
                return;
            }
            
            t.disabled = true;
            t.innerText = '...';
            
            if (originalArea) originalArea.style.display = 'none';
            if (area) area.style.display = 'block';
            
            try {
                const results = await apiFetch('/search-products?search=' + encodeURIComponent(searchVal), { method: 'GET' });
                const qty = t.getAttribute('data-qty') || 0;
                
                if (!results || results.length === 0) {
                    area.innerHTML = '<p style="color:#d63638;margin:0;">No products found for "' + String(searchVal).replace(/</g, '&lt;') + '".</p>';
                } else {
                    const options = results.map(p => 
                        '<option value="' + String(p.id).replace(/</g, '&lt;') + '" data-price="' + String(p.price || 0).replace(/</g, '&lt;') + '">' + 
                        String(p.name).replace(/</g, '&lt;') + ' (SKU: ' + String(p.sku || '').replace(/</g, '&lt;') + ')</option>'
                    ).join('');
                    
                    area.innerHTML = `
                        <select class="product-select" data-qty="${qty}" style="width:100%;">
                            ${options}
                        </select>
                    `;
                }
            } catch (err) {
                alert('Search failed: ' + (err.message || 'Error occurred'));
            }
            
            t.disabled = false;
            t.innerText = 'Search';
        }

    });

    let liveSearchTimeout;
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('manual-search-input')) {
            const input = e.target;
            const searchVal = input.value.trim();
            const row = input.closest('tr');
            if (!row) return;

            const originalArea = row.querySelector('.product-selection-area-original');
            const searchArea = row.querySelector('.product-selection-area');
            
            if (searchVal === '') {
                if (originalArea) originalArea.style.display = 'block';
                if (searchArea) searchArea.style.display = 'none';
                return;
            }

            clearTimeout(liveSearchTimeout);
            liveSearchTimeout = setTimeout(() => {
                const btn = row.querySelector('.manual-search-btn');
                if (btn) btn.click();
            }, 400);
        }
    });

    confirmBtn.addEventListener('click', async function () {
        const rows = body.querySelectorAll('tr');
        
        confirmBtn.disabled = true;
        const originalText = confirmBtn.innerText;
        confirmBtn.innerText = 'Processing...';

        for (let row of rows) {
            const noProductBox = row.querySelector('.no-product-box');
            if (noProductBox) {
                const createForm = noProductBox.querySelector('.create-form');
                if (createForm && createForm.style.display !== 'none') {
                    const name = row.children[0].innerText.trim();
                    const quantity = parseInt(row.children[1].innerText.trim(), 10) || 0;
                    const sku = createForm.querySelector('.new-sku').value.trim();
                    const category_id = createForm.querySelector('.category-select').value;
                    const new_category = createForm.querySelector('.new-category').value.trim();

                    if (!sku) {
                        alert("SKU is required for new product: " + name);
                        confirmBtn.disabled = false;
                        confirmBtn.innerText = originalText;
                        return;
                    }

                    try {
                        await createProduct({
                            name: name,
                            sku: sku,
                            category_id: category_id,
                            new_category: new_category,
                            quantity: quantity
                        });
                    } catch(err) {
                        console.error("Create Product Error:", err);
                        alert("Error creating " + name + ": " + (err.message || err));
                    }
                }
            } else {
                const select = row.querySelector('.product-select');
                if (select) {
                    const productId = select.value;
                    const qty = parseInt(select.getAttribute('data-qty'), 10) || 0;

                    try {
                        await updateStock(productId, qty);
                        
                        // Check for price updates
                        const priceRadio = row.querySelector('.price-conflict input[type="radio"]:checked');
                        if (priceRadio && priceRadio.value === 'new') {
                            const newPrice = parseFloat(row.children[2].innerText.replace('$', ''));
                            if (!isNaN(newPrice)) {
                                await apiFetch('/update-price', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ product_id: productId, price: newPrice })
                                });
                            }
                        }
                    } catch(err) {
                        console.error("Update Error:", err);
                        alert("Error updating " + select.options[select.selectedIndex].text + ": " + (err.message || err));
                    }
                }
            }
        }

        alert('Inventory updated successfully!');
        popup.style.display = 'none';
        confirmBtn.disabled = false;
        confirmBtn.innerText = originalText;
    });

});
</script>
<script>
document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('product-select')) return;

    const select = e.target;
    const row = select.closest('tr');

    const selectedOption = select.options[select.selectedIndex];
    const wooPrice = parseFloat(selectedOption.dataset.price || 0);

    // 👉 Show WooCommerce price in column
    const wooCell = row.querySelector('.woo-price');
    wooCell.innerText = '$' + wooPrice.toFixed(2);

    const invoicePrice = parseFloat(
        row.children[2].innerText.replace('$', '')
    );

    const conflictBox = row.querySelector('.price-conflict');

    if (Math.abs(wooPrice - invoicePrice) > 0.01) {
        conflictBox.style.display = 'block';
    } else {
        conflictBox.style.display = 'none';
    }
});
</script>
<?php
    }

    /*
    SAVE META
    */
    public function save_warehouse_meta($post_id) {

        if (!isset($_POST['warehouse_nonce'])) return;

        if (!wp_verify_nonce($_POST['warehouse_nonce'], 'save_warehouse_meta'))
            return;

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            return;

        if (!current_user_can('edit_post', $post_id))
            return;

        /*
        INVOICE
        */
        if (isset($_POST['warehouse_invoice_num'])) {

            update_post_meta(
                $post_id,
                '_warehouse_invoice_num',
                sanitize_text_field($_POST['warehouse_invoice_num'])
            );
        }

        /*
        VENDOR
        */
        if (isset($_POST['warehouse_vendor_name'])) {

            update_post_meta(
                $post_id,
                '_warehouse_vendor_name',
                sanitize_text_field($_POST['warehouse_vendor_name'])
            );
        }
                /*
        ITEMS JSON
        */
        if (isset($_POST['item_name'])) {

            $names  = $_POST['item_name'];
            $cases  = isset($_POST['cases_qty']) ? $_POST['cases_qty'] : [];
            $units  = isset($_POST['units_per_case']) ? $_POST['units_per_case'] : [];
            $unit_sizes = isset($_POST['unit_size']) ? $_POST['unit_size'] : [];
            $prices = isset($_POST['price_per_case']) ? $_POST['price_per_case'] : [];
            $total_units_post = isset($_POST['total_units']) ? $_POST['total_units'] : [];

            $items = [];

            foreach ($names as $i => $name) {

                $case_qty = isset($cases[$i]) ? intval($cases[$i]) : 0;
                $unit_case = isset($units[$i]) ? intval($units[$i]) : 0;
                $posted_total = isset($total_units_post[$i]) ? $total_units_post[$i] : '';

                if ($case_qty > 0 && $unit_case > 0) {
                    $total_qty = $case_qty * $unit_case;
                } elseif ($posted_total !== '') {
                    $total_qty = intval($posted_total);
                } else {
                    $total_qty = 0;
                }

                $items[] = [
                    'product_name'   => sanitize_text_field($name),
                    'cases_qty'      => $case_qty,
                    'units_per_case' => $unit_case,
                    'unit_size' => sanitize_text_field($unit_sizes[$i] ?? ''),
                    'total_units'    => $total_qty,
                    'price_per_case' => isset($prices[$i]) ? floatval(str_replace('$','',$prices[$i])) : 0
                ];
            }

            update_post_meta(
                $post_id,
                '_warehouse_items',
                json_encode($items)
            );
        }
        /*
        SUBTOTAL
        */
        if (isset($_POST['warehouse_subtotal'])) {

            $subtotal = str_replace(['$', ','], '', $_POST['warehouse_subtotal']);

            update_post_meta(
                $post_id,
                '_warehouse_subtotal',
                floatval($subtotal)
            );
        }

        /*
        TAX
        */
        if (isset($_POST['warehouse_tax'])) {

            $tax = str_replace(['$', ','], '', $_POST['warehouse_tax']);

            update_post_meta(
                $post_id,
                '_warehouse_tax',
                floatval($tax)
            );
        }
        /*
        TOTAL
        */
        if (isset($_POST['warehouse_total'])) {

            $total = str_replace(['$', ','], '', $_POST['warehouse_total']);

            update_post_meta(
                $post_id,
                '_warehouse_total',
                floatval($total)
            );
        }
    }

    /*
    ADMIN TABLE COLUMNS
    */
    public function set_custom_columns($columns) {

        $new_columns = [];

        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = 'Warehouse';
        // $new_columns['warehouse_invoice_num'] = 'Invoice Number';
        $new_columns['warehouse_vendor_name'] = 'Vendor';
        $new_columns['warehouse_items'] = 'Items';
        $new_columns['warehouse_subtotal'] = 'Subtotal';
        $new_columns['warehouse_tax'] = 'tax';
        $new_columns['warehouse_total'] = 'Total';
        $new_columns['date'] = 'Date';

        return $new_columns;
    }

    /*
    COLUMN DATA
    */
 public function custom_column_content($column, $post_id) {

    if (get_post_type($post_id) !== 'warehouse') {
        return;
    }

    // WordPress (or other plugins) can trigger column rendering more than once.
    // Guard to ensure we only output once per post+column.
    static $rendered = [];
    $render_key = $post_id . '|' . $column;
    if (isset($rendered[$render_key])) {
        return;
    }
    $rendered[$render_key] = true;

    $output = '';

    if ($column === 'warehouse_vendor_name') {

        $vendor = get_post_meta($post_id, '_warehouse_vendor_name', true);
        $output = esc_html($vendor);
    }

    elseif ($column === 'warehouse_items') {

        $items = get_post_meta($post_id, '_warehouse_items', true);

        if (!empty($items)) {

            $items = json_decode($items, true);

            if (is_array($items)) {

                $count = count($items);
                $output = esc_html($count . ' item' . ($count > 1 ? 's' : ''));
            }
        }
    }

    elseif ($column === 'warehouse_subtotal') {

        $subtotal = get_post_meta($post_id, '_warehouse_subtotal', true);
        $output = "$" . number_format((float)$subtotal, 2);
    }

    elseif ($column === 'warehouse_tax') {

        $tax = get_post_meta($post_id, '_warehouse_tax', true);
        $output = "$" . number_format((float)$tax, 2);
    }

    elseif ($column === 'warehouse_total') {

        $total = get_post_meta($post_id, '_warehouse_total', true);
        $output = "$" . number_format((float)$total, 2);
    }

    echo $output;
}

    /*
    REST API ROUTES
    */
    public function register_warehouse_rest_routes() {

        register_rest_route(
        'pinaka/v1',
        '/warehouse/(?P<id>\d+)/suggestions',
        [
        'methods'  => 'GET',
        'callback' => [$this, 'rest_get_warehouse_suggestions'],
        'permission_callback' => [$this, 'rest_permission_check'],
        ]
        );

        register_rest_route(
        'pinaka/v1',
        '/update-stock',
        [
        'methods'  => 'POST',
        'callback' => [$this, 'update_product_stock'],
        'permission_callback' => [$this, 'rest_permission_check'],
        ]
        );
        register_rest_route(
            'pinaka/v1',
            '/create-product',
            [
                'methods'  => 'POST',
                'callback' => [$this, 'create_product'],
                'permission_callback' => [$this, 'rest_permission_check'],
            ]
        );

        register_rest_route(
            'pinaka/v1',
            '/categories',
            [
                'methods'  => 'GET',
                'callback' => [$this, 'get_categories'],
                'permission_callback' => [$this, 'rest_permission_check'],
            ]
        );
        register_rest_route(
            'pinaka/v1',
            '/update-price',
            [
                'methods'  => 'POST',
                'callback' => [$this, 'update_product_price'],
                'permission_callback' => [$this, 'rest_permission_check'],
            ]
        );
        register_rest_route(
            'pinaka/v1',
            '/search-products',
            [
                'methods'  => 'GET',
                'callback' => [$this, 'rest_search_products'],
                'permission_callback' => [$this, 'rest_permission_check'],
            ]
        );
        }

    public function rest_search_products(WP_REST_Request $request) {
        $query = sanitize_text_field($request->get_param('search'));
        $products = $this->search_products_by_name($query, 10);
        return rest_ensure_response($products);
    }

    public function update_product_price(WP_REST_Request $request){

    $product_id = intval($request['product_id']);
    $price = floatval($request['price']);

    $product = wc_get_product($product_id);

    if(!$product){
        return new WP_Error('invalid_product','Product not found', ['status'=>404]);
    }

    $product->set_regular_price($price);
    $product->set_price($price);
    $product->save();

    return [
        'success' => true,
        'product_id' => $product_id,
        'new_price' => $price
    ];
}


    public function rest_permission_check() {
        return current_user_can('edit_posts');
    }

public function create_product(WP_REST_Request $request) {

    $name = sanitize_text_field($request['name']);
    $sku  = sanitize_text_field($request['sku']);
    $category_id = intval($request['category_id']);
    $new_category = sanitize_text_field($request['new_category']);
    $qty = intval($request['quantity']);

    // 🚨 SKU check
    if (wc_get_product_id_by_sku($sku)) {
        return new WP_Error('sku_exists', 'SKU already exists', ['status'=>400]);
    }

    // Create category
    if ($new_category) {
    $existing = term_exists($new_category, 'product_cat');

    if ($existing) {
        $category_id = is_array($existing) ? $existing['term_id'] : $existing;
    } else {
        $term = wp_insert_term($new_category, 'product_cat');

        if (!is_wp_error($term)) {
            $category_id = $term['term_id'];
        } else {
            error_log("❌ CATEGORY ERROR: " . $term->get_error_message());
        }
    }
}
    if (!class_exists('WC_Product_Simple')) {
    return new WP_Error('wc_missing', 'WooCommerce not loaded', ['status' => 500]);
}

    $product = new WC_Product_Simple();

    $product->set_name($name);
    $product->set_status('publish');
    $product->set_catalog_visibility('visible');


    $product->set_sku($sku);

    $product->set_regular_price(1);
    $product->set_price(1);

    $product->set_manage_stock(true);
    $product->set_stock_quantity($qty);
    $product->set_stock_status('instock');

    if ($category_id) {
        $product->set_category_ids([$category_id]);
    }

try {
    $product_id = $product->save();
} catch (Exception $e) {
    error_log("❌ PRODUCT CREATE ERROR: " . $e->getMessage());
    return new WP_Error('create_failed', $e->getMessage(), ['status' => 500]);
}



    error_log("Created Product ID: " . $product_id);

    return [
        'success' => true,
        'product_id' => $product_id
    ];
}

public function get_categories() {

    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => false,
    ]);

    if (is_wp_error($terms)) {
        error_log("❌ Category fetch error: " . $terms->get_error_message());
        return [];
    }

    if (empty($terms)) {
        return [];
    }

    $data = [];

    foreach ($terms as $term) {
        $data[] = [
            'id' => $term->term_id,
            'name' => $term->name
        ];
    }

    return $data;
}
    public function update_product_stock(WP_REST_Request $request){

        $params = $request->get_params();

        $product_id = intval($params['product_id']);
        $qty = intval($params['quantity']);

        $product = wc_get_product($product_id);

        if(!$product){
        return new WP_Error('invalid_product','Product not found', ['status'=>404]);
        }

        $current_stock = $product->get_stock_quantity();

        if($current_stock === null){
        $current_stock = 0;
        }

        $new_stock = $current_stock + $qty;

        $product->set_manage_stock(true);
        $product->set_stock_quantity($new_stock);
        $product->save();

        return [
        'success' => true,
        'product_id' => $product_id,
        'new_stock' => $new_stock
        ];

        }
    /**
     * REST callback: return invoice items and basic product suggestions.
     */
    public function rest_get_warehouse_suggestions(WP_REST_Request $request) {

        $post_id = (int) $request['id'];

        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'warehouse') {
            return new WP_Error('invalid_warehouse', 'Invalid warehouse post.', ['status' => 404]);
        }

        $items_json = get_post_meta($post_id, '_warehouse_items', true);
        $items      = !empty($items_json) ? json_decode($items_json, true) : [];

        if (!is_array($items)) {
            $items = [];
        }

        $result_items = [];

        foreach ($items as $index => $item) {
            $invoice_name = $item['product_name'] ?? $item['item_name'] ?? '';

            $suggestions = $this->search_products_by_name($invoice_name);

            $result_items[] = [
                'index'       => $index,
                'raw_item'    => $item,
                'suggestions' => $suggestions,
            ];
        }

        return rest_ensure_response(
            [
                'warehouse_id' => $post_id,
                'items'        => $result_items,
            ]
        );
    }

    /**
     * Simple product search by name for suggestions.
     *
     * @param string $name
     * @param int    $limit
     *
     * @return array
     */
    protected function search_products_by_name($name, $limit = 5) {

        $name = trim((string) $name);
        if ($name === '') {
            return [];
        }

        $product_ids = [];
        
        // Exact SKU Match first
        $exact_sku = wc_get_product_id_by_sku($name);
        if ($exact_sku) {
            $product_ids[] = $exact_sku;
        }

        // Title Search
        $query = new WP_Query(
            [
                'post_type'      => ['product', 'product_variation'],
                'posts_per_page' => $limit,
                's'              => $name,
                'post_status'    => 'publish',
                'fields'         => 'ids',
            ]
        );
        
        $product_ids = array_unique(array_merge($product_ids, $query->posts));

        // Partial SKU Search if not enough results
        if (count($product_ids) < $limit) {
            $sku_query = new WP_Query([
                'post_type'      => ['product', 'product_variation'],
                'posts_per_page' => $limit,
                'meta_query'     => [
                    [
                        'key'     => '_sku',
                        'value'   => $name,
                        'compare' => 'LIKE'
                    ]
                ],
                'post_status'    => 'publish',
                'fields'         => 'ids',
            ]);
            $product_ids = array_unique(array_merge($product_ids, $sku_query->posts));
        }

        $results = [];

        foreach (array_slice($product_ids, 0, $limit) as $product_id) {
            $product = wc_get_product($product_id);
            if (!$product) {
                continue;
            }

            $results[] = [
                'id'        => $product->get_id(),
                'name'      => $product->get_name(),
                'sku'       => $product->get_sku(),
                'price'     => $product->get_price(),
                'stock'     => $product->get_stock_quantity(),
                'permalink' => get_permalink($product->get_id()),
            ];
        }

        return $results;
    }
    
}

// Prevent double-instantiation if this file is loaded twice.
if (!isset($GLOBALS['pinaka_warehouse_instance']) || !($GLOBALS['pinaka_warehouse_instance'] instanceof Warehouse)) {
    $GLOBALS['pinaka_warehouse_instance'] = new Warehouse();
}