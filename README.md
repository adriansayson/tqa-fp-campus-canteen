# PPB Canteen

PPB Canteen is an online canteen ordering system for **Students, Employees, Faculty, Canteen Staff, and Canteen Administrators**.

The system is designed to reduce waiting time and make campus food ordering more organized.

## 1. Technology used

The project uses more than PHP only:

- **PHP** - server-side logic, authentication, CRUD, and database processing
- **HTML** - page structure
- **CSS** - layout, glassmorphism design, responsive design, hover effects, and animations
- **JavaScript** - shopping cart interaction and button/tab behavior
- **MySQL** - application and audit-log databases

## 2. Three system roles

### Role 1 - Student / Employee / Faculty

Users can:

1. Create an account
2. Sign in
3. View the available menu
4. View food descriptions and prices
5. Add food to a cart
6. Create an order
7. Cancel a pending order
8. View current order status
9. View order history

### Role 2 - Canteen Staff

Staff can:

1. Sign in using a staff account
2. View incoming customer orders
3. Search orders
4. Filter orders by status
5. View customer order details
6. Change orders from Pending to Preparing
7. Change orders to Ready
8. Complete or cancel an order when appropriate
9. Record the staff member who handled an order
10. Mark the related payment as paid when the order is completed

### Role 3 - Canteen Administrator

The Administrator can:

1. View system dashboard statistics
2. Add food items
3. View food items
4. Edit food names, descriptions, prices, images, and availability
5. Delete or deactivate food items
6. View student, employee, faculty, and staff accounts
7. Activate or deactivate non-admin accounts
8. View orders
9. View transaction/payment status
10. View paid revenue
11. View best-selling food
12. Manage the overall canteen information

## 3. Login accounts

The SQL setup creates these two system accounts automatically.

### Administrator

```text
Username: admin@ppbcanteen.com
Password: PPBAdmin@123
```

### Canteen Staff

```text
Username: staff@ppbcanteen.com
Password: PPBStaff@123
```

Students, Employees, and Faculty can create their own accounts from the **Sign Up** tab.

For user-created accounts, the username must contain `@`.

## 4. Database setup

This project uses **two MySQL databases**. You do not need a third database for the Staff and Administrator roles.

### Database 1: `ppb_canteen`

Main application data:

```text
users
food_items
orders
order_items
payments
```

### Database 2: `ppb_canteen_logs`

System activity records:

```text
audit_logs
```

### Import the databases

1. Open XAMPP.
2. Start **Apache**.
3. Start **MySQL**.
4. Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

5. Click **Import**.
6. Import:

```text
database/01_ppb_canteen.sql
```

7. Import:

```text
database/02_ppb_canteen_logs.sql
```

The database configuration is:

```text
Host:     127.0.0.1
Port:     3306
Username: root
Password: empty
```

If your MySQL password or port is different, edit `config.php`.

## 5. Run the website

Put the project folder inside:

```text
C:/xampp/htdocs/
```

For example:

```text
C:/xampp/htdocs/PPB_Canteen/
```

Then make sure Apache and MySQL are running.

Open:

```text
http://localhost/PPB_Canteen/
```

The first page is the PPB Canteen sign-in/sign-up page.

## 6. How login routing works

There is one main login page, but each role is sent to the correct part of the system after authentication.

```text
index.php
    |
    +-- Student / Employee / Faculty
    |       -> canteen_shop.php
    |
    +-- Canteen Staff
    |       -> staff/staff_dashboard.php
    |
    +-- Administrator
            -> admin/admin_dashboard.php
```

This keeps authentication centralized while keeping the Staff and Administrator interfaces separate.

## 7. CRUD implementation

### Food CRUD

The Administrator can manage food items:

```text
CREATE  -> Add Food
READ    -> View Food
UPDATE  -> Edit Food / Price / Availability
DELETE  -> Delete or deactivate Food
```

### Order processing

Staff manage order records by updating their status:

```text
Pending
   ↓
Preparing
   ↓
Ready
   ↓
Completed
```

An order can also be cancelled when appropriate.

### User management

The Administrator can activate or deactivate non-admin accounts.

## 8. Payment/transaction table

The `payments` table was added so the Administrator can see transaction/payment information and the Staff can mark a completed order as paid.

Important fields include:

```text
id
order_id
amount
payment_method
payment_status
processed_by
paid_at
created_at
```

The current ordering flow creates a payment record with `unpaid` status. When Staff completes the order, the payment becomes `paid`.

## 9. Staff assignment

The `orders.staff_id` field records which Canteen Staff member handled the order.

This gives the system a simple accountability record:

```text
Order #105
Customer: Student
Staff: PPB Canteen Staff
Status: Completed
Payment: Paid
```

## 10. Animations and interaction

The interface is not intentionally static.

The CSS includes:

- Button hover movement
- Button press animation
- Card hover lift
- Fade-up page elements
- Slide-in alert messages
- Smooth page scrolling
- Focus effects for input fields
- Animated-looking cart updates

These are implemented with CSS transitions/keyframes and small JavaScript interactions.

## 11. Project structure

```text
PPB_Canteen/
│
├── index.php
├── canteen_shop.php
├── logout.php
├── config.php
├── README.md
│
├── admin/
│   └── admin_dashboard.php
│
├── staff/
│   └── staff_dashboard.php
│
├── assets/
│   ├── app.js
│   ├── background.jpg
│   ├── ppb-logo.png
│   └── style.css
│
├── database/
│   ├── 01_ppb_canteen.sql
│   └── 02_ppb_canteen_logs.sql
│
└── food_pictures/
    ├── afritada.jpg
    ├── beef_steak.jpg
    ├── chicekn_adobo.jpg
    ├── lumpia.jpg
    ├── mechado.jpg
    ├── menudo.jpg
    └── sinigang.jpg
```

## 12. Important files

### `index.php`

Handles:

- Sign in
- Sign up
- Student/Employee/Faculty registration
- Password verification
- Role-based redirect

### `canteen_shop.php`

Handles:

- Menu
- Food images
- Food prices
- Shopping cart
- Order creation
- Pending order cancellation
- Order status display
- Order history

### `staff/staff_dashboard.php`

Handles:

- Incoming orders
- Search/filter
- Customer order information
- Order status updates
- Staff assignment to orders
- Payment completion

### `admin/admin_dashboard.php`

Handles:

- Dashboard statistics
- Food CRUD
- User management
- Order/transaction viewing
- Revenue
- Best-selling food report

### `config.php`

Handles:

- MySQL connections
- Sessions
- Role protection
- HTML escaping
- Audit logging

## 13. Security used in the project

- Passwords use `password_hash()`.
- Passwords are checked with `password_verify()`.
- PDO prepared statements are used for database queries.
- Sessions protect role-specific pages.
- Student/Employee/Faculty registration cannot create Staff/Admin accounts.
- Database credentials stay on the server-side PHP files.
- Output is escaped before being displayed in HTML.

## 14. Suggested testing

### Student / Employee / Faculty

- Register an account.
- Sign in.
- Add food to cart.
- Change quantity.
- Place an order.
- Confirm the order appears as Pending.
- Log in as Staff and change it to Preparing.
- Change it to Ready.
- Complete it.
- Return to the customer account and check the order history.

### Canteen Staff

- Sign in using the staff account.
- Search for an order.
- Change the order status.
- Confirm the staff member is recorded on the order.
- Complete the order and check that payment changes to Paid.

### Administrator

- Sign in using the administrator account.
- Add a food item.
- Edit its price/details.
- Deactivate it.
- Check user accounts.
- Check recent orders.
- Check revenue.
- Check best-selling food.

## 15. Notes for the school project

This version keeps the system organized into separate role pages instead of putting all three roles into one dashboard.

The two databases are kept because the main application data and audit logs have different purposes.

The Staff and Administrator roles share the same main database as the customer role. This prevents unnecessary duplication of food, users, orders, and transaction data.

The PHP, HTML, CSS, JavaScript, and MySQL files are intentionally written in a readable, beginner-friendly style so the code is easier to explain during a project presentation.
