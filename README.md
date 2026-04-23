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
- **Ads Management:** Configure site banners and promotional content through AdsSettings.

## 🛠️ Tech Stack
- **Backend:** PHP 8.x
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, Vanilla CSS3, JavaScript (ES6+)
- **Libraries:** Bootstrap 4, FontAwesome 5, jQuery, Slick Slider

## 📊 Class Diagram

```mermaid
classDiagram
    class User {
        +Long id
        +String role
        +String firstName
        +String lastName
        +String email
        +String phoneNumber
        +String passwordHash
        +Address billingAddress
        +Address shippingAddress
        +login()
        +updateProfile()
    }

    class Customer {
        +Cart cart
        +Wishlist wishlist
        +placeOrder()
        +addToCart(product)
        +removeFromCart(productId)
        +addToWishlist(product)
        +moveToCart(productId)
    }

    class Admin {
        +addProduct(product)
        +updateProduct(productId, data)
        +deleteProduct(productId)
        +approveOrder(orderId)
        +updateOrderStatus(orderId, status)
        +manageCategories()
    }

    class Product {
        +Long id
        +String name
        +String description
        +Double price
        +Integer stockQuantity
        +String imageUrl
        +Double rating
        +Category category
        +List~Review~ reviews
    }

    class Category {
        +Long id
        +String name
        +String icon
        +List~Product~ products
    }

    class Cart {
        +Long id
        +User user
        +List~CartItem~ items
        +getTotal()
        +addItem(product, quantity)
        +removeItem(productId)
    }

    class CartItem {
        +Long id
        +Product product
        +Integer quantity
    }

    class Wishlist {
        +Long id
        +User user
        +List~Product~ products
        +addProduct(product)
        +removeProduct(productId)
    }

    class Order {
        +Long id
        +User user
        +DateTime orderDate
        +Double totalAmount
        +OrderStatus status
        +String shippingAddress
        +List~OrderItem~ items
    }

    class OrderItem {
        +Long id
        +Product product
        +Integer quantity
        +Double priceAtPurchase
    }

    class Review {
        +Long id
        +User user
        +Integer rating
        +String comment
        +DateTime createdAt
    }

    class AdsSettings {
        +Long id
        +String bannerUrl
        +String targetUrl
        +String position
        +Boolean isActive
        +DateTime startDate
        +DateTime endDate
        +updateAds()
    }

    User <|-- Customer
    User <|-- Admin
    User "1" -- "0..*" Review : writes
    User "1" -- "0..*" Order : places
    
    Customer "1" -- "0..1" Cart : possesses
    Customer "1" -- "0..1" Wishlist : manages
    
    Category "1" -- "0..*" Product : contains
    Product "1" -- "0..*" Review : receives
    
    Cart "1" -- "0..*" CartItem : contains
    CartItem "*" -- "1" Product : references
    
    Wishlist "*" -- "*" Product : saves
    
    Admin "1" -- "0..*" Product : manages
    Admin "1" -- "0..*" Category : manages
    Admin "1" -- "0..*" Order : approves
    Admin "1" -- "0..*" AdsSettings : manages
    
    Order "1" -- "1..*" OrderItem : consists of
    OrderItem "*" -- "1" Product : snapshot of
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
