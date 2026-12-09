# Postman API tests

1. Register one **student** account on the website (e.g. api@test.com, password of 8+ characters).
2. In Postman: Import both files in this folder.
3. Top right, pick the environment **PPB Canteen Local**, then open it (eye icon > Edit).
4. Set `baseUrl` to your site address, no slash at the end, e.g.
   http://localhost/testqua/canteen-m5-robot-only/tqa-fp-campus-canteen-main
5. In the **Current value** column only, fill in customerUsername, customerPassword, staffPassword, adminPassword.
   (staff@ppbcanteen.com and admin@ppbcanteen.com are already filled in.)
6. Collection > Run > Run PPB Canteen API. Keep the order. Screenshot the summary into evidence/m5/.
7. Export: collection (... > Export) and environment (Environments > ... > Export) into this folder.
   Export the environment while the Current values are still empty so no passwords are saved.
