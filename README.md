# M&K Store – Custom E-commerce in Core PHP

A complete online store built from scratch in framework-free PHP 8.1 for a client, designed to run on standard cPanel hosting.

**Live:** https://mandk.store

## Tech stack

PHP 8.1 (no framework) · MySQL / PDO · Server-rendered views · Vanilla JS · Apache

## Features

- Storefront: shop, product pages, cart, checkout, wishlist, order tracking, coupons and reviews
- Payments: bank transfer and wallets with payment-proof upload and admin verification, and cash on delivery
- Admin dashboard: daily and monthly sales, orders by status, revenue by payment method, low stock and top products
- Catalogue, customers, messages, subscribers, home slider, pages, menus and admin users with roles
- Service layer: Cart, OrderService, TaxCalculator, PDF invoices, CSV product import and export
- Security: PDO prepared statements, CSRF tokens on every form, hashed passwords, session hardening

## Run locally

```bash
cp config/config.example.php config/config.php   # add DB credentials
mysql -u USER -p DB_NAME < database/database.sql
# then open install-admin.php once to create the first admin
```

## Security note

All passwords, API keys, tokens and signing keys have been removed from this public copy. Copy `.env.example` (where present) and add your own values before running.

---

Built by **Muhammad Waseem Akhtar** · Full Stack Developer · [mwaseemakhtar.com](https://mwaseemakhtar.com) · [LinkedIn](https://www.linkedin.com/in/shiningwaseem)
