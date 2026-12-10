*** Settings ***
Documentation       PPB Canteen UI suite. Test names follow docs/test-cases.xlsx.
Resource            common.resource

Suite Setup         Start Test Session
Suite Teardown      Close All Browsers
Test Setup          Reset To Login Page
Test Teardown       Run Keyword If Test Failed    Capture Page Screenshot    EMBED


*** Test Cases ***
TC-F01 Available Food Items And Prices Are Shown
    [Tags]    smoke
    Login As Customer
    Menu Item Should Show Price    Chicken Adobo    50.00
    Menu Item Should Show Price    Lumpia    30.00

TC-F02 User Can Create A Food Order
    [Tags]    smoke
    Login As Customer
    Place Order For    Lumpia    2
    Element Should Contain    css:#orders .order-row:first-child    Pending    ignore_case=True
    Element Should Contain    css:#orders .order-row:first-child    60.00

TC-F02 Order Quantity Boundaries
    [Documentation]    The cart allows at most 20 of one item. Columns are clicks and expected quantity.
    [Template]    Ordered Quantity Should Be
    1     1
    2     2
    19    19
    20    20
    21    20

TC-F03 User Can Update A Pending Order
    [Documentation]    Confirmation test for the fix of the TC-F03 defect.
    [Tags]    confirmation
    Login As Customer
    Place Order For    Lumpia    1
    Click When In View    css:#orders .order-row:first-child summary
    Input Text    css:#orders .order-row:first-child input[type="number"]    3
    Click When In View    css:#orders .order-row:first-child .edit-order-form button
    Wait Until Page Contains    updated. New total
    Element Should Contain    css:#orders .order-row:first-child    Lumpia x3
    Element Should Contain    css:#orders .order-row:first-child    90.00
    Element Should Contain    css:#orders .order-row:first-child    Pending    ignore_case=True

TC-F04 User Can Cancel A Pending Order
    [Tags]    smoke
    Login As Customer
    Place Order For    Lumpia    1
    Click When In View    css:#orders .order-row:first-child button.danger
    Wait Until Page Contains    cancelled.
    Element Should Contain    css:#orders .order-row:first-child    Cancelled    ignore_case=True

TC-F05 User Can View Current Order Status And Details
    [Documentation]    Confirmation test for the fix of the TC-F05 defect: Recent orders lists food names and quantities.
    [Tags]    confirmation
    Login As Customer
    Place Order For    Lumpia    2
    Element Should Contain    css:#orders .order-row:first-child    Pending    ignore_case=True
    Element Should Contain    css:#orders .order-row:first-child    Lumpia x2

TC-F06 User Can View Previous Orders And Details
    Login As Customer
    Place Order For    Chicken Adobo    1
    Element Should Contain    css:#history tbody tr:first-child    Chicken Adobo x1
    Element Should Contain    css:#history tbody tr:first-child    50.00

TC-F07 User Can Update Personal Profile
    Login As Customer
    Go To    ${BASE_URL}/profile.php
    Input Text    name:full_name    ${CUSTOMER_NAME} Updated
    Click Button    Save Profile
    Wait Until Page Contains    Profile updated successfully.
    Textfield Value Should Be    name:full_name    ${CUSTOMER_NAME} Updated

TC-F08 Staff Can View Incoming Orders
    Login As Customer
    Place Order For    Lumpia    1
    Login As    ${STAFF_USERNAME}    ${STAFF_PASSWORD}
    Wait Until Page Contains    Customer orders
    Input Text    name:search    ${CUSTOMER_USERNAME}
    Click Button    Search
    Wait Until Page Contains    ${CUSTOMER_USERNAME}
    Page Should Contain    Lumpia x1

TC-F17 Administrator Can Update A User Account
    [Documentation]    Confirmation test for the fix of the TC-F17 defect.
    [Tags]    confirmation
    Login As    ${ADMIN_USERNAME}    ${ADMIN_PASSWORD}
    Go To    ${BASE_URL}/admin/users.php
    ${row}=    Set Variable    xpath://tr[.//td[text()="${CUSTOMER_USERNAME}"]]
    Click When In View    ${row}//summary
    Input Text    ${row}//input[@name="full_name"]    ${CUSTOMER_NAME} Edited
    Select From List By Value    ${row}//select[@name="role"]    employee
    Click When In View    ${row}//button[contains(.,"Save account")]
    Wait Until Page Contains    User account updated.
    Element Should Contain    xpath://tr[.//td[text()="${CUSTOMER_USERNAME}"]]    ${CUSTOMER_NAME} Edited
    Element Should Contain    xpath://tr[.//td[text()="${CUSTOMER_USERNAME}"]]    Employee
