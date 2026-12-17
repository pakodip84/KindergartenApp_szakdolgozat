Webalapú óvodai nyilvántartó és programtervező alkalmazás

Óvodai nyilvántartó és programtervező webalkalmazás szakdolgozati 
célra, PHP 8.3 / MySQL 8.4 backenddel és HTML/CSS/JavaScript frontenddel.

A program futtatásához szükséges a WampServer. A program a wamp64/www/KindergartenApp_szakdolgozat
elérési útvonalon és a kindergarten_db adatbázis importálása után fog működni.
A config.php file miatt a WampServerben a phpmyadmin bejelentkezésnél a felhasználónév root legyen és a jelszó
mező üresen kell maradjon.

Localhost-tal a login.html file elérésével a bejelentkezési felületre irányítja a felhasználót.

DIRECTOR profillal a RBAC minden funkció használatát engedélyezi. Ehhez az igazgato@ovoda.hu e-mail cím
és a password123 jelszó szükséges. Minden profilhoz ugyanez a jelszó tartozik.

Az index.html oldal legördülő menüjéből elérhető a users.html és a plans.html felület is.
A legördülő menü szintén tartalmazza a kijelentkezés funkciót. 

https://github.com/pakodip84/KindergartenApp_szakdolgozat.git