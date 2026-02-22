# Advanced Saved Lists (Amazon-like) — CS-Cart / Multi-Vendor Add-on

## Features

- Multiple customer lists (create/rename/delete)
- Special list type: **Save for later** (shown inside **cart**)
- Move cart item → Save for later
- Move saved item → cart
- Move saved item between lists
- Guest lists (configurable) + **merge guest lists into customer account** on login (best-effort)
- Public list share link (tokenized) + optional email sharing
- Admin panel page to view/delete lists

## Compatibility

- CS-Cart / Multi-Vendor **4.17+** (scheme 3.0)
- PHP-only add-on (no external middleware)

## Installation

1. Upload the add-on files into your CS-Cart installation root (preserve paths):
   - `app/addons/advanced_saved_lists/...`
   - `design/themes/responsive/...`
   - `design/backend/...`
   - `var/langs/...`

2. In **Admin Panel → Add-ons → Manage add-ons**, install:
   - **Advanced Saved Lists (Amazon-like)**

3. Clear cache (`?cc`).

## Customer usage

- **My account → My lists**
- On product cards: **Add to list**
- In cart: **Save for later** action + "Saved for later" section.

## Notes / Limitations (current implementation)

- Product options are stored and moved correctly, but the storefront display of option titles/variant names is best-effort.
- Stock validation for option combinations is best-effort (basic warning only).
- Cart actions currently redirect back to the cart page (no partial AJAX refresh).

## Uninstall

Uninstalling the add-on will drop tables:
- `?:asl_lists`
- `?:asl_list_items`


## Changelog

- 1.1.0: Fix cart action to use POST, render option names/variants, option-inventory aware low-stock warning, improve email share template data, add AJAX-friendly result_ids.

- 1.2.0: Add cart/list de-duplication with notices (no quantity auto-merge), add price/stock/unavailable badges in cart & list views.
