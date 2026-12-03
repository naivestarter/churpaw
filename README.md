# Churpaw (Laravel)

Laravel 13 version of the Churpaw website: home, about, shop, wishlist, blog (with single-post pages) and contact.

## Run it

```sh
composer install
cp .env.example .env && php artisan key:generate   # skip if .env already exists
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link                            # makes uploaded images public
php artisan admin:create you@example.com            # prints a generated password
php artisan serve                                   # http://127.0.0.1:8000
php artisan test
```

## Admin & CMS (`/admin`)

Sign in at `/admin/login` with an account made by `php artisan admin:create` (run it again to reset a password).

| Section | What you can do |
| --- | --- |
| Dashboard | Counts, 14-day chart of messages and sign-ups, latest messages, quick actions |
| Products | Add / edit / delete, upload photo, categories, sale price, live “visible” and “home page” switches, reorder |
| Blog posts | Rich-text editor, drafts, scheduling (future date), tags, preview before publishing |
| Home slides | Headline, text, button and photo for the home page carousel, reorder, hide |
| Messages | Contact-form inbox: read / unread, search, reply by email, delete |
| Subscribers | Newsletter list, search, CSV export |
| Settings | Phone, email, address, hours, WhatsApp number and social links used across the website |

Editor tips: titles create the web address automatically, `Ctrl/Cmd+S` saves, and the page warns before you leave with unsaved changes.
Post bodies are cleaned on save (only headings, lists, quotes, bold/italic and links are kept).
The WhatsApp number defaults to `WHATSAPP_NUMBER` in `.env` until it is set in Admin → Settings.

## On-page editor (Admin → Pages)

Every public page (Home, About, Contact, Shop, Product page, Wishlist, Cart, Checkout, Order confirmation, Blog, Blog post page) is edited **on the real page**; the header menu, logo and footer are editable from any of them. Open *Admin → Pages → Edit on page*:

- **Text** – click any heading, label, button or paragraph and type. Select words for bold / italic / links.
- **Buttons** – click the label to rename it; the toolbar above shows where it links.
- **Images** – click **Change** on a photo (or drop a file on it), replace it and add a description. Big photos are shrunk in the browser to fit the server's upload limit.
- **Sections** – each block has a **Hide / Show** chip; hidden sections disappear from the live site.
- **SEO** – the dock's *SEO* button edits the page title and search description with a Google preview.
- **Only fixed wording is editable.** Products, blog posts, cart items and order details come from your data and are never editable on the page; pages that show them (Product, Blog post, Order confirmation) use a sample record so the surrounding labels can be edited. Text that the cart script builds in the browser (Items, Shipping, Total, Remove) and the hidden panels (search box, cart drawer, newsletter popup) are not editable.
- **Header, logo, footer and certifications** are shared and editable from any page. Contact details, hours and social links stay in *Settings*; hero slides, products and posts keep their own screens (the editor links to them).
- Nothing goes live until **Save changes** (Ctrl/Cmd+S). *Discard* undoes everything, *Original* on any field restores the template wording, *Restore original* on the Pages screen resets a whole page.

How it works: templates declare editable spots with `<x-cms.t>`, `<x-cms.img>`, `<x-cms.link>` and `<x-cms.section>` (`resources/views/components/cms`). The wording inside the tag is the default; only edited values are stored in the `page_contents` table, so deleting a row always means "back to the original". To make a new piece of a page editable, wrap it the same way with a key such as `home.story.title`. Keys must start with `home.`, `about.`, `contact.`, `site.` or `certs.`.

## Sales (Admin → Sales)

Timed discounts on chosen products, each with a default % and optional per-product %. Sales may overlap; two rules decide what shoppers see:

- **Featured sale** = the live sale that *started earliest* (ties: lowest id), `Sale::featured()`. It alone drives the home page sale block (countdown to its end, its products, "SAVE UP TO X%" = the highest discount among its products, floored, and *Shop Now* → `/shop?sale={id}`). The block is hidden when nothing is live or the sale has no visible products. When the featured sale ends the next-earliest live sale takes over; the countdown reloads the page once at zero.
- **Price everywhere else** (shop, product cards, browser cart) = the *largest* discount among all live sales containing the product.
- `/shop?sale=live` lists products in any live sale, `/shop?sale=not-live` products in none, `/shop?sale={id}` one sale's products.
- Saving never blocks on overlaps; the form shows non-blocking warnings (overlap, back-to-back) live as the dates change.
- Live-sale data is cached for at most 60 s; the start/end window is always checked at read time. `php artisan db:seed --class=SaleSeeder` adds a demo sale.

## Product page, cart and checkout

- **Product page** `/product/{slug}`: photo, price with the best live-sale discount, description (edit it in *Admin → Products*), quantity, *Add to cart* / *Buy now*, and related products. Hidden products 404 for visitors but admins can preview them.
- **Cart** lives in the browser (`/cart`, plus the slide-out drawer) with quantity controls and a free-shipping hint.
- **Checkout** `/checkout`: contact, delivery address, and **Pay on delivery** (no payment gateway is connected). The browser only sends product slugs and quantities; `App\Support\Cart` re-prices everything from the database and the live sales, rejects hidden/unknown products, clamps quantities, and asks the customer to confirm if the total changed since the page loaded. Orders store price snapshots.
- **Confirmation** is a signed link (`/checkout/complete/CP-…`), so order numbers can't be guessed.
- **Shipping**: flat rate below a threshold, free above (`config/shop.php`, env `SHOP_SHIPPING_FLAT` and `SHOP_FREE_SHIPPING_OVER`).
- **Admin → Orders**: list with status tabs and search, order detail, status updates (New → Processing → Shipped → Completed / Cancelled). New orders show as a badge and on the dashboard.

## Categories and pet types (Admin → Categories)

Two kinds of group, both managed records with a name, shop link and picture:

- **Categories** (Pet Beds, Leashes & Collars…): the kinds of product. Switch **Home page** on and the category becomes a card in *Tailor Your Pet Experience*; the card opens `/shop?cat={slug}`, i.e. the shop filtered to that category.
- **Pet types** (Dogs, Cats…): who the product is for. They fill *Shop by Pets* on the home page and a *Shop by Pet* filter in the shop sidebar; each opens `/shop?pet={slug}`.
- Assign them on each product (tick boxes, or type new names). Filters combine: `/shop?cat=pet-beds&pet=dogs&q=plush`. Old links such as `?cat=Dogs` still work.
- Groups with no visible product, or switched off, are hidden from visitors (home page and shop sidebar) so nobody lands on an empty page.
- The wording of the sections (headings, "Shop Now") stays editable on the home page; the cards themselves come from this screen.

## Fonts (Admin → Site → Appearance)

- Two choices: the **main font** (`--sans`: body text, all headings, buttons, menu, forms) and the **accent font** (`--serif`: logo, press strip, blog pull-quotes, and on About the ingredient names, serving steps and numbered benefits). A live preview shows both.
- Only the curated list in `config/fonts.php` can be chosen (main: Outfit, Inter, Nunito, Poppins; accent: Cormorant Garamond, Playfair Display, Lora). The settings `font_main` / `font_accent` are validated against those keys, so free-text names and URLs are rejected. Defaults: Outfit / Cormorant Garamond.
- Fonts are self-hosted: latin woff2 files in `public/fonts`, one `public/css/fonts.css` with an `@font-face` per font (`font-display: swap`). No Google Fonts requests. `partials/fonts.blade.php` (included in the page `<head>`) preloads the two chosen files and sets `:root{--sans:…;--serif:…}`; the CSS rules themselves are untouched.
- **Logo**: upload a PNG/WebP/JPG/GIF (max 2 MB, no SVG) under *Logo* on the same screen. It replaces the text in the menu bar and the footer, and the logo text (the words that were in the navbar) becomes the image's `alt` text. The logo text is the same value the page editor changes (`site.logo`) while there is no image. Removing the image brings the text back.
- To offer another font: add its woff2 file and `@font-face` to `fonts.css`, then add one entry to `config/fonts.php`.

## Where things are

| What | Where |
| --- | --- |
| Layout, header, footer, certifications | `resources/views/layouts/app.blade.php`, `resources/views/partials/` |
| Pages | `resources/views/pages/` (`home`, `about`, `shop`, `wishlist`, `contact`, `blog/index`, `blog/show`) |
| Product card | `resources/views/components/product-card.blade.php` |
| Routes | `routes/web.php` (named: `home about shop wishlist blog.index blog.show contact contact.store newsletter.store`) |
| Products, posts, home slides, settings | database, seeded from `database/seeders/data/*.json`; edited in `/admin` |
| Contact messages and newsletter sign-ups | `contact_messages`, `newsletter_subscribers` tables |
| CSS / JS / images | `public/css/*.css`, `public/js/main.js`, `public/img/` |

- Shop and blog filtering, search and sorting are done on the server through the query string (`?cat=`, `?q=`, `?sort=`).
- The cart and wishlist live in the visitor's browser (localStorage); there is no checkout yet.
- The contact form is validated on the server, rate-limited and has a honeypot field. The newsletter pop-up posts to `/newsletter`.
- Photos are uploaded from the admin (stored in `storage/app/public/uploads`). Until then the bundled `.svg` illustrations in `public/img/` are shown.
