
# GreenCart — Multi-Vendor Eco-Friendly E-Commerce

A simple multi-vendor marketplace for eco-friendly products built with HTML, CSS and PHP (PDO + MySQL).
This repository is a clean, minimal starter scaffold for the GreenCart project. It includes 3 roles:
- **Admin** (manage sellers, products, orders, reviews, payments)
- **Seller** (manage own products, orders, profile, payouts)
- **Customer** (browse, add to cart, checkout, review)

The UI/UX design focuses on a clean, green, and professional aesthetic suitable for an eco-friendly brand.

---


## Project structure (high-level)

```text
Greencart/
├── admin/          # Admin dashboard and management pages
├── seller/         # Seller dashboard and product management
├── public/         # Publicly accessible entry points (index, product views)
├── includes/       # Core logic, DB connection, and utility functions
├── sql/            # Database schema and seed data
├── assets/         # Frontend assets (CSS, JS, images)
├── templates/      # Reusable HTML components (header, footer)
├── api/            # API endpoints for AJAX requests
└── .env            # Environment configuration (DB credentials)
```

---

## Quick local setup

> Requirements: PHP 8.x, MySQL/MariaDB, PDO extension, Apache/Nginx (point DocumentRoot to `public/`).

1. **Clone the repository** into your local development folder (e.g., `htdocs` for XAMPP).
2. **Configure Environment**: Copy `.env.example` -> `.env` and set your database credentials.
   ```bash
   DB_HOST=127.0.0.1
   DB_NAME=greencart
   DB_USER=root
   DB_PASS=
   BASE_URL=http://localhost/greencart/public
   ```
3. **Database Setup**: Create the database and import the schema/seed data:
   ```bash
   mysql -u root -p
   CREATE DATABASE greencart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   exit
   mysql -u root -p greencart < sql/greencart_schema.sql
   ```
4. **Dependencies**: (Optional) Run `composer install` if you've added any third-party packages.
5. **Start Server**: Open your browser and navigate to `http://localhost/greencart/public/`.

---

## Default Credentials

For testing purposes, you can use the following accounts included in the seed data:

| Role     | Email                | Password  |
|----------|----------------------|-----------|
| **Admin**    | `admin@greencart.com` | `admin123` |
| **Seller**   | `seller1@greencart.com` | `seller123` |
| **Customer** | `user1@gmail.com`  | `user123`  |

---

## Key Features

- **Multi-Role System**: Dedicated interfaces for Admins, Sellers, and Customers.
- **Product Management**: Sellers can add, edit, and track their eco-friendly products.
- **Order Tracking**: Real-time order status updates for customers and sellers.
- **Eco-Friendly Focus**: Built-in categories for sustainable and recycled products.
- **Admin Insights**: Commission tracking and user management.

---

## License

This project is open-source and available under the [MIT License](LICENSE).