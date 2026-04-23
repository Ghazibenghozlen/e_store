# TechShop - Premium E-Commerce Platform

TechShop is a high-performance, aesthetically pleasing electronics e-commerce platform built with PHP and MySQL. It features a modern design, verified user reviews, wishlist functionality, and a robust admin dashboard.

## 🚀 Features

### Customer Features
- **Modern UI/UX:** Premium design with glassmorphism effects and smooth animations.
- **Advanced Filtering:** Search and filter products by category, price, and newest arrivals.
- **verified Reviews:** Only customers who have purchased a product can leave a rating and comment.
- **Verified Wishlist:** Save items for later and manage them from a dedicated dashboard.
- **Shopping Cart:** Seamless add-to-cart experience with quantity management.
- **Secure Checkout:** Full order processing flow with order history.

### Admin Features
- **Dynamic Stats:** Dashboard overview of orders, products, and users.
- **Product Management:** Full CRUD (Create, Read, Update, Delete) for products with image uploads.
- **Category Management:** Manage categories with custom images and automated slug generation.
- **Order Management:** View and update order statuses (Pending, Processing, Shipped, Delivered).
- **User Management:** Monitor registered customers and their activities.

## 🛠️ Tech Stack
- **Backend:** PHP 8.x
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, Vanilla CSS3, JavaScript (ES6+)
- **Libraries:** Bootstrap 4, FontAwesome 5, jQuery, Slick Slider

## 📊 Class Diagram

```mermaid
classDiagram
    class User {
        +int id
        +string username
        +string email
        +string password
        +enum role
        +datetime created_at
        +isLoggedIn()
        +isAdmin()
    }

    class Product {
        +int id
        +int category_id
        +string name
        +string description
        +decimal price
        +int stock
        +string image
        +bool is_active
        +getAverageRating()
    }

    class Category {
        +int id
        +string name
        +string slug
        +string image
    }

    class Order {
        +int id
        +int user_id
        +decimal total_amount
        +enum status
        +string address
        +datetime created_at
    }

    class OrderItem {
        +int id
        +int order_id
        +int product_id
        +int quantity
        +decimal unit_price
    }

    class Review {
        +int id
        +int rating
        +text comment
    }

    class Wishlist {
        +int id
        +int product_id
    }

    class Message {
        +int id
        +string name
        +text message
    }

    class Setting {
        +string setting_key
        +text setting_value
    }

    User "1" -- "0..*" Order : places
    User "1" -- "0..*" Review : writes
    User "1" -- "0..*" Wishlist : saves
    User "1" -- "0..*" Message : sends
    User "1" -- "0..*" Setting : configures (Admin)
    Category "1" -- "0..*" Product : contains
    Order "1" -- "1..*" OrderItem : includes
    Product "1" -- "0..*" OrderItem : ordered_in
    Product "1" -- "0..*" Review : reviewed_in
    Product "1" -- "0..*" Wishlist : wishlisted_in
```

## ⚙️ Installation

1. **Clone the repository** to your local server (e.g., XAMPP htdocs).
2. **Import Database:** Run the `database.sql` script in your MySQL manager (PHPMyAdmin) to create the `estore_db` and tables.
3. **Configuration:** Check `includes/db.php` if you need to adjust database credentials.
4. **Access:**
   - **Frontend:** `http://localhost/techshop/`
   - **Admin:** `http://localhost/techshop/admin/` (Default: admin/admin123)

## 📁 Directory Structure
- `/admin`: Admin dashboard files.
- `/css`: Custom styles.
- `/includes`: Database connection, common functions, and header/footer components.
- `/img`: Product, category, and site assets.
- `/lib`: Third-party JS and CSS libraries.
