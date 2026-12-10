# PPB Canteen

PPB Canteen is an online canteen ordering system for **Students, Employees, Faculty, Canteen Staff, and Canteen Administrators**.

The system is designed to reduce waiting time and make campus food ordering more organized.

## 1\. Technology used

The project uses more than PHP only:

* **PHP** - server-side logic, authentication, CRUD, and database processing
* **HTML** - page structure
* **CSS** - layout, glassmorphism design, responsive design, hover effects, and animations
* **JavaScript** - shopping cart interaction and button/tab behavior
* **MySQL** - application and audit-log databases

## 2\. Three system roles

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
10. Explicitly confirm payment using the **Confirm Payment** button before completing an order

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

## 3\. Login accounts

The SQL setup (`database/01_ppb_canteen.sql`) creates one Administrator (`admin@ppbcanteen.com`) and one Canteen Staff (`staff@ppbcanteen.com`) account. **Their passwords are not stored in this README.** Ask the Test Lead for the lab password, or change it directly in the `users` table with `password_hash()`.

Students, Employees, and Faculty can create their own accounts from the **Sign Up** tab. For user-created accounts, the username must contain `@` and the password must be at least 6 characters.

## 4\. Database setup

This project uses **two MySQL databases**. You do not need a third database for the Staff and Administrator roles.

### Database 1: `ppb\_canteen`

Main application data:

```text
users
food\_items
orders
order\_items
payments
```

### Database 2: `ppb\_canteen\_logs`

System activity records:

```text
audit\_logs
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
database/01\_ppb\_canteen.sql
```

7. Import:

```text
database/02\_ppb\_canteen\_logs.sql
```

8. Import the fake seed records (menu items) used by the tests:

```text
database/03\_seed\_m4.sql
```

The database configuration is:

```text
Host:     127.0.0.1
Port:     3306
Username: root
Password: empty
```

If your MySQL password or port is different, edit `config.php`.

## 5\. Run the website

Put the project folder inside:

```text
C:/xampp/htdocs/
```

For example:

```text
C:/xampp/htdocs/PPB\_Canteen/
```

Then make sure Apache and MySQL are running.

Open:

```text
http://localhost/PPB\_Canteen/
```

The first page is the PPB Canteen sign-in/sign-up page.

## 6\. How login routing works

There is one main login page, but each role is sent to the correct part of the system after authentication.

```text
index.php
    |
    +-- Student / Employee / Faculty
    |       -> canteen\_shop.php
    |
    +-- Canteen Staff
    |       -> staff/staff\_dashboard.php
    |
    +-- Administrator
            -> admin/admin\_dashboard.php
```

This keeps authentication centralized while keeping the Staff and Administrator interfaces separate.

## 7\. CRUD implementation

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

The Administrator can edit a customer account (full name, username, role) and activate or deactivate non-admin accounts (fixed in `final`, TC-F17).

### Customer order editing

While an order is still **Pending**, the customer can open **Edit order** in *Recent orders*, change item quantities (0 removes an item, maximum 20) and save. The total is recomputed on the server (fixed in `final`, TC-F03). *Recent orders* now lists the food names and quantities (fixed in `final`, TC-F05).

## 8\. Payment/transaction table

The `payments` table was added so the Administrator can see transaction/payment information and the Staff can mark a completed order as paid.

Important fields include:

```text
id
order\_id
amount
payment\_method
payment\_status
processed\_by
paid\_at
created\_at
```

The current ordering flow creates a payment record with `unpaid` status. Staff must first click **Confirm Payment**. The order can only be changed to `Completed` after its payment status is `paid`.

## 9\. Staff assignment

The `orders.staff\_id` field records which Canteen Staff member handled the order.

This gives the system a simple accountability record:

```text
Order #105
Customer: Student
Staff: PPB Canteen Staff
Status: Completed
Payment: Paid
```

## 10\. Animations and interaction

The interface is not intentionally static.

The CSS includes:

* Button hover movement
* Button press animation
* Card hover lift
* Fade-up page elements
* Slide-in alert messages
* Smooth page scrolling
* Focus effects for input fields
* Animated-looking cart updates

These are implemented with CSS transitions/keyframes and small JavaScript interactions.



## 11\. Project structure

The project is organized into the following directories and files:



tqa-fp-campus-canteen-main/

│

├── app/

│   ├── index.php

│   ├── canteen\_shop.php

│   ├── config.php

│   ├── logout.php

│   ├── profile.php

│   │

│   ├── admin/

│   │   ├── admin\_dashboard.php

│   │   ├── food.php

│   │   ├── staff.php

│   │   └── users.php

│   │

│   ├── staff/

│   │   └── staff\_dashboard.php

│   │

│   ├── assets/

│   │   ├── app.js

│   │   ├── background.jpg

│   │   ├── ppb-logo.png

│   │   └── style.css

│   │

│   ├── database/

│   │   ├── 01\_ppb\_canteen.sql

│   │   └── 02\_ppb\_canteen\_logs.sql

│   │

│   └── food\_pictures/

│

├── docs/

├── evidence/

├── tests/

├── README.md

└── .gitignore

`

## 12\. Important files

### `index.php`

Handles:

* Sign in
* Sign up
* Student/Employee/Faculty registration
* Password verification
* Role-based redirect

### `canteen\_shop.php`

Handles:

* Menu
* Food images
* Food prices
* Shopping cart
* Order creation
* Pending order cancellation
* Order status display
* Order history

### `staff/staff\_dashboard.php`

Handles:

* Incoming orders
* Search/filter
* Customer order information
* Order status updates
* Staff assignment to orders
* Payment completion

### `admin/admin\_dashboard.php`

Handles:

* Dashboard statistics
* Food CRUD
* User management
* Order/transaction viewing
* Revenue
* Best-selling food report

### `config.php`

Handles:

* MySQL connections
* Sessions
* Role protection
* HTML escaping
* Audit logging

## 13\. Security used in the project

* Passwords use `password\_hash()`.
* Passwords are checked with `password\_verify()`.
* PDO prepared statements are used for database queries.
* Sessions protect role-specific pages.
* Student/Employee/Faculty registration cannot create Staff/Admin accounts.
* Database credentials stay on the server-side PHP files.
* Output is escaped before being displayed in HTML.

## 14\. Suggested testing

### Student / Employee / Faculty

* Register an account.
* Sign in.
* Add food to cart.
* Change quantity.
* Place an order.
* Confirm the order appears as Pending.
* Log in as Staff and change it to Preparing.
* Change it to Ready.
* Complete it.
* Return to the customer account and check the order history.

### Canteen Staff

* Sign in using the staff account.
* Search for an order.
* Change the order status.
* Confirm the staff member is recorded on the order.
* Complete the order and check that payment changes to Paid.

### Administrator

* Sign in using the administrator account.
* Add a food item.
* Edit its price/details.
* Deactivate it.
* Check user accounts.
* Check recent orders.
* Check revenue.
* Check best-selling food.



## 15. Running the tests

All commands are run from the project root. Fake data only; never commit passwords.

### Unit tests (PHPUnit, 19 tests)

```text
composer install
vendor/bin/phpunit --bootstrap vendor/autoload.php tests/unit
```

Windows/XAMPP: `C:\xampp\php\php.exe composer.phar test`

### Robot Framework UI suite (10 tests)

```text
pip install robotframework robotframework-seleniumlibrary
copy tests\robot\secrets.example.robot tests\robot\secrets.robot     (then fill in your own lab passwords)
robot --variable BASE_URL:http://localhost/PPB_Canteen --outputdir evidence/final tests/robot/automated.robot
```

`secrets.robot` is in `.gitignore`. Add `--include smoke` to run only the smoke tests, or `--include confirmation` to run only the confirmation tests of the fixed defects. A headless Chrome run needs a ChromeDriver matching your Chrome version.

### Postman / Newman API suite (13 requests, 27 assertions)

Import `tests/postman/PPB_Canteen.postman_collection.json` and `tests/postman/PPB_Canteen.postman_environment.json` into Postman, fill in `baseUrl` and the passwords in your *local* copy of the environment, and click **Run**. Command line:

```text
npm install -g newman
newman run tests/postman/PPB_Canteen.postman_collection.json -e <your-local-environment.json>
```

### Evidence

* `evidence/final/` - final regression run (`log.html`, `report.html`, `phpunit_run.txt`, `newman_run.*`, `screenshots/`).
* `docs/` - milestone PDFs, `test-case.xlsx` (with final results), `rtm.xlsx` (final RTM).

### Folder note

The running application is in the project root (`index.php`, `canteen_shop.php`, `admin/`, `staff/`, `api/`). The `app/` folder is the older Milestone 2 skeleton and is not used by the tests.
