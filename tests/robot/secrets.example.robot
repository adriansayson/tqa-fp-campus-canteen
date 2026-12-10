*** Comments ***
Copy this file to secrets.robot (same folder) and replace the placeholders.
secrets.robot is listed in .gitignore. Never commit it.


*** Variables ***
# Any password with 8 or more characters. The suite creates its own test customer with it.
${CUSTOMER_PASSWORD}    CHANGE_ME
# Any text that is NOT the customer password.
${WRONG_PASSWORD}       CHANGE_ME_TOO
# The seeded staff account.
${STAFF_USERNAME}       staff@ppbcanteen.com
${STAFF_PASSWORD}       CHANGE_ME
# The seeded administrator account.
${ADMIN_USERNAME}       admin@ppbcanteen.com
${ADMIN_PASSWORD}       CHANGE_ME
