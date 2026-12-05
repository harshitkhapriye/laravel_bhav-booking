<?php
/*
|--------------------------------------------------------------------------
| Order module settings (NEW)
|--------------------------------------------------------------------------
| ONE place for every order setting. The setting page, saving, validation and
| defaults are all built from this file.
|
| To add a new setting: add one entry in 'fields' below. That's it:
|   - it shows on the setting page (in its category / section)
|   - it is validated and saved (OrderSetting::saveForShop)
|   - read it anywhere with  OrderSetting::get('your_key')
|   - in JS (create page / board) it is in  window.JU_ORDER_SET.your_key
|
| Field types:
|   bool    -> On / Off switch              ('default' => true|false)
|   select  -> dropdown                     ('options' => [value => label])
|   number  -> number box                   ('min', 'max', 'suffix')
|   text    -> text box                     ('max' = max length)
|   cards   -> design cards (one choice)    ('options' => [value => [label, help, paper]])
|   multi   -> list of switches (many)      ('options' => [value => [label, help]], 'max', 'presets')
|              'invert' => true  stores the values that are switched OFF (e.g. hidden fields)
|   image   -> image upload (v12)           ('max_kb') stored in storage/app/public/order_settings/shop_{id}/
|   range   -> slider (v12)                 ('min', 'max', 'suffix')
|   mpin    -> hashed PIN (never sent to browser)
|
| Extra keys (v12):
|   'page' => false        not shown on the setting page (saved from somewhere else, e.g. the order form)
|   'form_save' => true    can be saved alone from the order form (route vendor.orders.settings.field)
|   'dropdown' => true     the section opens/closes (Receipt details, Print columns)
|   'max_words' => 5       text: keep only the first N words
|   'sensitive' => true    stored hashed, excluded from forShop()/get() and JSON responses
|
| 'applied' tells where the value is used today:
|   'ui'     -> already applied by the order views (create page / board)
|   'senior' -> saved and ready; apply it in print / calculation code (see README)
*/
return [

    'categories' => [
        /* v12: Bill format has a live receipt preview; "Print columns" moved inside it as a dropdown */
        'format'    => ['label' => 'Bill format',            'icon' => 'fa-paint-brush', 'help' => 'Pick how the order receipt looks. Click the preview to see it full size.', 'preview' => true],
        /* OLD v11: 'logo' => ['label' => 'Logo and branding', 'icon' => 'fa-image', 'help' => 'Signature and watermark', 'soon' => true], */
        'logo'      => ['label' => 'Logo and branding',      'icon' => 'fa-image',       'help' => 'Add your shop logo, signature or seal, bill watermark and tagline.', 'preview' => true],
        /* OLD v11 category (now a dropdown inside Bill format):
        'columns'   => ['label' => 'Print columns',          'icon' => 'fa-columns',     'help' => 'Turn on the columns you want on the order receipt.'],
        */
        'numbering' => ['label' => 'Order numbering',        'icon' => 'fa-list-ol',     'help' => 'Order ID prefixes', 'soon' => true],
        'rules'     => ['label' => 'Calculations and rules', 'icon' => 'fa-calculator',  'help' => 'How items are calculated and how orders move.'],
        'security'  => ['label' => 'Security',               'icon' => 'fa-shield-alt',  'help' => 'M-PIN protection for deleting orders.'],
        'terms'     => ['label' => 'Terms and due balance',  'icon' => 'fa-file-alt',    'help' => 'Due display and conditions', 'soon' => true],
    ],

    'fields' => [

        /* ---------- Bill format ---------- */
        'receipt_format' => [
            'category' => 'format', 'section' => 'Receipt design', 'type' => 'cards', 'default' => 'classic', 'applied' => 'senior',
            'options' => [
                'classic' => ['label' => 'Classic',      'help' => 'Standard order receipt with shop header, customer details, items table, advance and balance.', 'paper' => 'A4'],
                /* v12: only A4 and Thermal for now. Compact and Karigar slip kept for later:
                'compact' => ['label' => 'Compact',      'help' => 'Half page receipt with the same details in a smaller layout.', 'paper' => 'A5'],
                'karigar' => ['label' => 'Karigar slip', 'help' => 'Work slip for the karigar: items and weights only, no prices or payments.', 'paper' => 'A5'],
                */
                'thermal' => ['label' => 'Thermal',      'help' => 'Narrow receipt for 80mm thermal printers at the counter.', 'paper' => '80mm'],
            ],
        ],
        'receipt_title'   => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'text', 'label' => 'Receipt title', 'help' => 'Shown at the top of the receipt', 'default' => 'Order receipt', 'max' => 40, 'applied' => 'senior'],
        'show_shop_header'=> ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'bool', 'label' => 'Shop name header', 'help' => 'Your shop name at the top', 'default' => true, 'applied' => 'senior'],
        'show_remark'     => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'bool', 'label' => 'Order remark', 'help' => 'Remark and description of the order', 'default' => true, 'applied' => 'senior'],
        'show_payment'    => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'bool', 'label' => 'Advance and balance', 'help' => 'Total, advance and balance box', 'default' => true, 'applied' => 'senior'],
        'show_signature'  => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'bool', 'label' => 'Signature lines', 'help' => 'Customer and authorised signature', 'default' => true, 'applied' => 'senior'],
        'show_urgent'     => ['category' => 'format', 'section' => 'Receipt details', 'dropdown' => true, 'type' => 'bool', 'label' => 'Urgent tag', 'help' => 'Mark urgent orders on the receipt', 'default' => true, 'applied' => 'senior'],

        /* ---------- Print columns ---------- */
        'print_columns' => [
            /* OLD v11: 'category' => 'columns', 'section' => null, */
            'category' => 'format', 'section' => 'Print columns', 'dropdown' => true, 'type' => 'multi', 'max' => 12, 'applied' => 'senior',
            'default' => ['item', 'purity', 'qty', 'gross', 'fine', 'amount'],
            'options' => [
                'item' => ['Item name', 'Ornament / product name'], 'purity' => ['Carat / Purity', '22K, 18K, 925'], 'qty' => ['Qty', 'Pieces of the item'],
                'size' => ['Size', 'Ring size, chain length'], 'gross' => ['Gross wt', 'Total weight'], 'less' => ['Less wt', 'Stone / lacquer deduction'],
                'net' => ['Net wt', 'Gross - Less'], 'wastage' => ['Wastage', 'Wastage gm or %'], 'fine' => ['Fine wt', 'Pure metal weight'],
                'making' => ['Making', 'Making charges'], 'labour' => ['Labour', 'Labour charges'], 'remark' => ['Item remark', 'Note for the item'],
                'amount' => ['Amount', 'Line total'],
            ],
            'presets' => [
                'Simple'       => ['item', 'purity', 'qty', 'gross', 'fine', 'amount'],
                'Detailed'     => ['item', 'purity', 'qty', 'gross', 'less', 'net', 'fine', 'making', 'labour', 'amount'],
                'Karigar copy' => ['item', 'purity', 'qty', 'size', 'gross', 'net', 'fine', 'remark'],
            ],
        ],

        /* ---------- Calculations and rules ---------- */
        'making_weight_basis' => ['category' => 'rules', 'section' => 'Calculation', 'type' => 'select', 'label' => 'Making weight basis', 'help' => 'Weight used for per-gram making charges', 'default' => 'gross', 'applied' => 'senior',
                                  'options' => ['gross' => 'Gross weight', 'net' => 'Net weight']],
        'fine_formula'  => ['category' => 'rules', 'section' => 'Calculation', 'type' => 'select', 'label' => 'Fine weight formula', 'help' => 'How fine weight is worked out', 'default' => 'tunch_wastage', 'applied' => 'senior',
                            'options' => ['tunch_wastage' => 'Net × Touch% + Wastage (gm)', 'tunch' => 'Net × Touch% (no wastage)']],
        'amount_round'  => ['category' => 'rules', 'section' => 'Calculation', 'type' => 'select', 'label' => 'Round item amount', 'help' => 'Rounding for each item total', 'default' => '1', 'applied' => 'senior',
                            'options' => ['0' => 'No rounding', '1' => 'To nearest ₹1', '10' => 'To nearest ₹10']],
        'making_type'   => ['category' => 'rules', 'section' => 'Item weight and amount', 'type' => 'select', 'label' => 'Making charge type', 'help' => 'Selected when you add a new item', 'default' => 'per_gram', 'applied' => 'ui',
                            'options' => ['per_gram' => 'Per gram', 'fixed' => 'Fixed amount']],
        'default_metal' => ['category' => 'rules', 'section' => 'Item weight and amount', 'type' => 'select', 'label' => 'Default metal', 'help' => 'Metal selected in a new order', 'default' => 'GOLD', 'applied' => 'ui',
                            'options' => ['GOLD' => 'Gold', 'SILVER' => 'Silver']],

        'metal_adv_type'       => ['category' => 'rules', 'section' => 'Advance', 'type' => 'select', 'label' => 'Metal advance type', 'help' => 'Selected by default for metal advance', 'default' => 'gold', 'applied' => 'ui',
                                   'options' => ['gold' => 'Gold', 'silver' => 'Silver', 'both' => 'Gold and silver']],
        'metal_adv_on_receipt' => ['category' => 'rules', 'section' => 'Advance', 'type' => 'select', 'label' => 'Metal advance on receipt', 'help' => 'What the receipt shows for metal advance', 'default' => 'amount', 'applied' => 'senior',
                                   'options' => ['amount' => 'Amount only (₹)', 'weight_amount' => 'Weight and amount']],
        'mobile_required'      => ['category' => 'rules', 'section' => 'Advance', 'type' => 'bool', 'label' => 'Mobile number required', 'help' => 'Order can\'t be saved without a 10-digit customer mobile', 'default' => true, 'applied' => 'ui'],

        'open_receipt_after_save' => ['category' => 'rules', 'section' => 'Order flow', 'type' => 'bool', 'label' => 'Open receipt after Create order', 'help' => 'Print the receipt right after saving', 'default' => false, 'applied' => 'ui'],
        'allow_skip'              => ['category' => 'rules', 'section' => 'Order flow', 'type' => 'bool', 'label' => 'Allow Skip', 'help' => 'Move an order straight to a later stage', 'default' => true, 'applied' => 'ui'],
        'delete_info_popup'       => ['category' => 'rules', 'section' => 'Order flow', 'type' => 'bool', 'label' => 'Delete info popup', 'help' => 'Show what goes back where before deleting', 'default' => true, 'applied' => 'ui'],
        'delivery_days'           => ['category' => 'rules', 'section' => 'Order flow', 'type' => 'number', 'label' => 'Default delivery', 'help' => 'Days after the order date', 'default' => 7, 'min' => 0, 'max' => 365, 'suffix' => 'days', 'applied' => 'ui'],
        'due_soon_days'           => ['category' => 'rules', 'section' => 'Order flow', 'type' => 'number', 'label' => 'Due soon warning', 'help' => 'Days before delivery to show the warning', 'default' => 3, 'min' => 0, 'max' => 60, 'suffix' => 'days', 'applied' => 'ui'],

        /* ---------- Security ---------- */
        'delete_mpin' => [
            'category' => 'security', 'section' => 'Delete protection', 'type' => 'mpin',
            'label' => 'Delete M-PIN', 'help' => '4 to 6 digit M-PIN required to delete orders',
            'default' => null, 'min' => 4, 'max' => 6, 'sensitive' => true, 'applied' => 'senior',
        ],

        /* v12: not shown on the setting page any more - fields are shown / hidden inside the order form
           (Item weight > "Show / hide fields"), which saves only this key (route vendor.orders.settings.field) */
        'form_hidden_fields' => [
            'category' => 'rules', 'section' => 'Fields in the order form', 'type' => 'multi', 'invert' => true, 'default' => [], 'applied' => 'ui',
            'page' => false, 'form_save' => true,
            'options' => [
                'gross' => ['Gross (gm)', 'Item weight · Total weight'], 'less' => ['Less (gm)', 'Item weight · Stone / lacquer deduction'],
                'wastage_gm' => ['Wastage (gm)', 'Item weight · Wastage in grams'], 'wastage_pct' => ['Wastage (%)', 'Item weight · Wastage in percent'],
                'net' => ['Net (gm)', 'Item weight · Gross - Less'], 'fine' => ['Fine (gm)', 'Item weight · Pure metal weight'],
                'making' => ['Making (₹)', 'Item weight · Per gm or fixed'], 'labour' => ['Labour (₹)', 'Item weight · Labour charges'],
            ],
        ],

        /* ---------- Logo and branding (v12) ---------- */
        'logo_image'        => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Shop logo', 'help' => 'Shown at the top of printed bills. PNG, JPG, SVG or WEBP.', 'placeholder' => 'Choose logo file', 'icon' => 'fa-tag', 'default' => '', 'max_kb' => 1024, 'applied' => 'ui'],
        'signature_image'   => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Authorised signature / seal', 'help' => 'Shown above the authorised signature line at the bottom of the bill.', 'placeholder' => 'Choose signature file', 'icon' => 'fa-pen-nib', 'default' => '', 'max_kb' => 1024, 'applied' => 'ui'],
        'watermark_image'   => ['category' => 'logo', 'section' => null, 'type' => 'image', 'label' => 'Bill watermark', 'help' => 'Faint image in the centre of printed A4 bills.', 'placeholder' => 'Choose watermark file', 'icon' => 'fa-tint', 'default' => '', 'max_kb' => 1024, 'wide' => true, 'applied' => 'ui'],
        'watermark_opacity' => ['category' => 'logo', 'section' => null, 'type' => 'range', 'label' => 'Watermark opacity', 'help' => 'Recommended: 5% - 10%', 'default' => 6, 'min' => 1, 'max' => 100, 'suffix' => '%', 'applied' => 'ui'],
        'shop_tagline'      => ['category' => 'logo', 'section' => null, 'type' => 'text', 'label' => 'Shop tagline', 'help' => 'Printed under the shop name on bills. Up to 5 words, e.g. FINE GOLD & DIAMOND JEWELLERY.', 'placeholder' => 'e.g. Fine gold and diamond jewellery (leave empty for none)', 'icon' => 'fa-bookmark', 'default' => 'Fine gold and silver jewellery', 'max' => 60, 'max_words' => 5, 'wide' => true, 'applied' => 'ui'],
    ],
];
