*** Settings ***
Library     SeleniumLibrary    timeout=10s
Library     String
Resource    secrets.robot


*** Variables ***
${BASE_URL}     http://localhost/tqa-fp-campus-canteen-main
${BROWSER}      chrome
# Stops Chrome's password popups from covering the page.
${OPTIONS}      add_experimental_option("prefs", {"credentials_enable_service": False, "profile.password_manager_leak_detection": False})


*** Keywords ***
Start Test Session
    Open Browser    ${BASE_URL}/index.php    ${BROWSER}    options=${OPTIONS}
    Set Window Size    1366    900
    ${id}=    Generate Random String    8    [LOWER]
    Set Suite Variable    ${CUSTOMER_USERNAME}    robot_${id}@test.com
    Set Suite Variable    ${CUSTOMER_NAME}    Robot ${id}
    Register Account    ${CUSTOMER_NAME}    ${CUSTOMER_USERNAME}    ${CUSTOMER_PASSWORD}
    Wait Until Page Contains    Account created successfully

Reset To Login Page
    Delete All Cookies
    Go To    ${BASE_URL}/index.php

Register Account
    [Arguments]    ${full_name}    ${username}    ${password}    ${role}=student
    Reset To Login Page
    Click Button    Sign Up
    Wait Until Element Is Visible    css:#signupBox input[name="full_name"]
    Input Text    css:#signupBox input[name="full_name"]    ${full_name}
    Input Text    css:#signupBox input[name="username"]    ${username}
    Input Password    css:#signupBox input[name="password"]    ${password}
    Select From List By Value    css:#signupBox select[name="role"]    ${role}
    Click Button    Create Account

Login As
    [Arguments]    ${username}    ${password}
    Reset To Login Page
    Input Text    css:#loginBox input[name="username"]    ${username}
    Input Password    css:#loginBox input[name="password"]    ${password}
    Click Button    css:#loginBox button[type="submit"]

Login As Customer
    Login As    ${CUSTOMER_USERNAME}    ${CUSTOMER_PASSWORD}
    Wait Until Page Contains Element    id:foodGrid

Click When In View
    [Documentation]    The site scrolls smoothly, so jump to the element first, then click it.
    [Arguments]    ${locator}
    Wait Until Element Is Visible    ${locator}
    ${element}=    Get WebElement    ${locator}
    Execute Javascript    arguments[0].scrollIntoView({behavior: "instant", block: "center"});    ARGUMENTS    ${element}
    Wait Until Keyword Succeeds    5x    500ms    Click Element    ${locator}

Place Order For
    [Arguments]    ${food}    ${quantity}
    Wait Until Element Is Visible    css:button.add[data-name="${food}"]
    FOR    ${i}    IN RANGE    ${quantity}
        Click When In View    css:button.add[data-name="${food}"]
    END
    Element Text Should Be    id:cartCount    ${quantity}
    Click When In View    id:placeBtn
    Wait Until Page Contains    placed successfully

Menu Item Should Show Price
    [Arguments]    ${food}    ${price}
    Element Should Contain    xpath://article[contains(@class,"food-card")][.//h3[text()="${food}"]]    ${price}

Ordered Quantity Should Be
    [Documentation]    Template keyword. Clicks Add to cart, places the order and checks the saved quantity.
    [Arguments]    ${clicks}    ${expected}
    Login As Customer
    FOR    ${i}    IN RANGE    ${clicks}
        Click When In View    css:button.add[data-name="Lumpia"]
    END
    Element Text Should Be    id:cartCount    ${expected}
    Click When In View    id:placeBtn
    Wait Until Page Contains    placed successfully
    Element Should Contain    css:#history tbody tr:first-child    Lumpia x${expected}
