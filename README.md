# MyGameVault

Tomáš Tóth

5ZYI32

## Stručný opis projektu
MyGameVault je webová aplikácia určená hráčom, ktorí si chcú na jednom mieste spravovať svoju hernú kolekciu, sledovať hry, ktoré chcú hrať alebo už dohrali, a ukladať si vlastné hodnotenia a recenzie.
Aplikácia slúži zároveň ako katalóg hier, v ktorom je možné hry vyhľadávať, filtrovať podľa žánru, platformy a hodnotenia a zobrazovať ich podrobné informácie.

Používateľ si vytvára vlastnú hernú knižnicu (My Library), pridáva do nej hry a označuje ich stavom (Backlog, Playing, Completed, Abandoned) a časom hrania. Hry, ktoré ešte nemá, si ukladá do samostatnej záložky Wishlist.
K hrám píše recenzie s hodnotením a nahráva screenshoty. Každý používateľ má verejný profil s profilovým obrázkom, obľúbenou hrou, žánrom a platformou, štatistikami knižnice a zoznamom svojich recenzií a screenshotov.
Kurátor a administrátor spravujú herný katalóg (hry, žánre, platformy, covery) a používateľský obsah, administrátor navyše role používateľov.
Cieľom projektu je prehľadná webová aplikácia s dôrazom na jednoduchú správu hernej kolekcie a pohodlné objavovanie hier.

## Role v projekte
### Návštevník (Guest)
- Návštevník môže voľne prehliadať verejnú časť aplikácie bez vytvorenia účtu. Môže vyhľadávať a filtrovať hry, zobrazovať ich detail, čítať recenzie, prezerať screenshoty a verejné profily používateľov.
Nemôže si vytvárať vlastnú knižnicu ani wishlist, hodnotiť hry, písať recenzie ani nahrávať screenshoty.

### Registrovaný používateľ (User)
- Registrovaný používateľ má okrem funkcií návštevníka aj vlastnú hernú knižnicu a wishlist. Môže meniť stav hier a čas hrania, hodnotiť hry a písať recenzie, nahrávať screenshoty a mazať svoje recenzie a screenshoty.
Na svojom profile si nastaví profilový obrázok a obľúbenú hru, žáner a platformu; profil zobrazuje aj štatistiky jeho knižnice.

### Kurátor (Curator)
- Kurátor sa stará o obsah herného katalógu. Môže pridávať, upravovať a odstraňovať hry (vrátane coveru), žánre a platformy a mazať nevhodné recenzie a screenshoty iných používateľov.
Nemá oprávnenia na správu používateľských účtov.

### Administrátor (Administrator)
- Administrátor má najvyššie oprávnenia v systéme. Má všetky oprávnenia kurátora a navyše spravuje role používateľov (user, curator, admin). Vlastnú rolu si zmeniť nemôže.

## Prípady použitia podľa rolí
### Návštevník (Guest)
- Návštevník si prehliadne katalóg hier
- Návštevník vyhľadá hru podľa názvu
- Návštevník vyfiltruje hry podľa žánru, platformy alebo minimálneho hodnotenia a zoradí ich
- Návštevník si zobrazí detail vybranej hry
- Návštevník si prečíta hodnotenia a recenzie ostatných používateľov
- Návštevník si pozrie screenshoty hry a verejný profil používateľa
- Návštevník si zobrazí dostupné žánre a platformy
- Návštevník si vytvorí používateľský účet alebo sa prihlási

### Registrovaný používateľ (User)
- Používateľ si pridá alebo odstráni hru z vlastnej knižnice
- Používateľ zmení stav hry a čas hrania vo svojej knižnici
- Používateľ si pridá alebo odstráni hru z wishlistu, prípadne ju presunie do knižnice
- Používateľ ohodnotí hru
- Používateľ vytvorí, upraví alebo odstráni vlastnú recenziu na hru
- Používateľ nahrá screenshot ku hre
- Používateľ zmaže svoje nahrané screenshoty
- Používateľ si zobrazí štatistiky svojej knižnice
- Používateľ upraví svoj profil – profilový obrázok a obľúbenú hru, žáner a platformu

### Kurátor (Curator)
- Kurátor pridá, upraví alebo odstráni hru z katalógu (vrátane coveru)
- Kurátor pridá, upraví alebo odstráni žáner
- Kurátor pridá, upraví alebo odstráni platformu
- Kurátor odstráni nevhodnú recenziu alebo screenshot

### Administrátor (Administrator)
- Administrátor má všetky prípady použitia kurátora
- Administrátor zobrazí zoznam používateľov
- Administrátor zmení rolu používateľa

## Entity
### User
- Reprezentuje registrovaného používateľa aplikácie.
- **Hlavné atribúty:** id, meno, email, heslo (hash), rola, dátum registrácie, profilový obrázok, obľúbená hra, obľúbený žáner, obľúbená platforma.

### Game
- Predstavuje jednotlivé hry evidované v systéme.
- **Hlavné atribúty:** id, názov, popis, dátum vydania, vývojár, vydavateľ, dátum pridania, cover obrázok.

### Genre
- Predstavuje žáner hry.
- **Hlavné atribúty:** id, názov, popis, dátum pridania.

### Platform
- Predstavuje platformu, na ktorej je hra dostupná.
- **Hlavné atribúty:** id, názov.

### Review
- Predstavuje používateľské hodnotenie (1 – 10) a nepovinnú textovú recenziu hry. Používateľ môže hru ohodnotiť len raz.
- **Hlavné atribúty:** id, používateľ, hra, hodnotenie, text recenzie, dátum vytvorenia.

### GameImage
- Predstavuje screenshot hry nahraný používateľom.
- **Hlavné atribúty:** id, hra, používateľ, názov súboru, popis, dátum nahrania.

### UserGame
- Predstavuje hru v osobnom zozname používateľa: v knižnici (stav backlog, playing, completed alebo abandoned) alebo vo wishliste (stav wishlist). Hra je u používateľa najviac raz.
- **Hlavné atribúty:** id, používateľ, hra, stav, čas hrania, dátum pridania.

### GameGenre
- Spojovacia tabuľka medzi hrami a žánrami.
- **Hlavné atribúty:** game_id, genre_id.

### GamePlatform
- Spojovacia tabuľka medzi hrami a platformami.
- **Hlavné atribúty:** game_id, platform_id.

## Vzťahy medzi entitami
- Používateľ môže vytvoriť viac recenzií, pričom každá recenzia patrí jednému používateľovi. **User 1:N Review**
- Hra môže mať viac recenzií, pričom každá recenzia patrí jednej hre. **Game 1:N Review**
- Používateľ môže mať viac hier vo svojej knižnici alebo wishliste a jedna hra môže byť priradená viacerým používateľom. **User M:N Game**, realizované pomocou **UserGame** (so stavom a časom hrania)
- Hra môže patriť do viacerých žánrov a žáner môže byť priradený viacerým hrám. **Game M:N Genre**, realizované pomocou spojovacej tabuľky **GameGenre**
- Hra môže byť dostupná na viacerých platformách a platforma môže obsahovať viac hier. **Game M:N Platform**, realizované pomocou spojovacej tabuľky **GamePlatform**
- Používateľ môže nahrať viac screenshotov a každý screenshot patrí jednému používateľovi a jednej hre. **User 1:N GameImage** a **Game 1:N GameImage**
- Používateľ môže mať jednu obľúbenú hru, žáner a platformu (nepovinné). **User N:1 Game**, **User N:1 Genre**, **User N:1 Platform** – po zmazaní hry, žánru alebo platformy sa obľúbená položka vynuluje (ON DELETE SET NULL)

## Hlavné stránky aplikácie
### Domovská stránka
- Úvodná stránka aplikácie s naposledy pridanými hrami (Fresh into the Vault) a najlepšie hodnotenými hrami (Best in the Vault). Návštevník sa z nej môže dostať do katalógu hier alebo sa prihlásiť či zaregistrovať.

### Katalóg hier
- Stránka obsahujúca zoznam všetkých hier evidovaných v aplikácii. Umožňuje vyhľadávanie podľa názvu, filtrovanie podľa žánru, platformy a minimálneho hodnotenia a triedenie (podľa dátumu vydania, dátumu pridania, názvu alebo hodnotenia).

### Detail hry
- Stránka zobrazujúca podrobné informácie o vybranej hre: názov, cover, popis, dátum vydania, vývojára, vydavateľa, žánre, platformy a priemerné hodnotenie. Prihlásený používateľ tu hru pridá do knižnice alebo wishlistu, zmení jej stav a čas hrania alebo ju odstráni.
- Pod detailom sú záložky Reviews (recenzie a formulár na vlastnú recenziu) a Screenshots (galéria screenshotov a formulár na nahranie; obrázok sa po kliknutí otvorí v plnej veľkosti v novej karte).

### My Library
- Stránka dostupná prihlásenému používateľovi so záložkami Library a Wishlist. V záložke Library sú hry zo všetkých stavov okrem wishlistu so štítkom stavu a časom hrania a dajú sa filtrovať podľa stavu. Hry z wishlistu sa dajú presunúť do knižnice alebo odstrániť.

### Profil používateľa
- Verejná stránka profilu: meno, rola, dátum registrácie, profilový obrázok, obľúbená hra, žáner a platforma, štatistiky knižnice (počet hier v jednotlivých stavoch a celkový čas hrania) a záložky Reviews a Screenshots so všetkými recenziami a screenshotmi používateľa.
- Vlastník na svojom profile vidí aj email a formuláre na zmenu profilového obrázka a obľúbených položiek.

### Správa katalógu
- Stránky dostupné kurátorovi a administrátorovi cez menu Management v hlavičke: Manage Games (pridanie, úprava a odstránenie hry vrátane nahratia coveru), Manage Genres a Manage Platforms.

### Administrácia
- Stránka Manage Users dostupná administrátorovi so zoznamom používateľov a zmenou ich rolí.

## Rozdelenie funkcionality
### Základné funkcie
- registrácia a prihlásenie používateľa
- rozdelenie používateľov podľa rolí a kontrola oprávnení
- prehliadanie katalógu hier
- vyhľadávanie, filtrovanie a triedenie hier (v prehliadači pomocou JavaScriptu)
- zobrazenie detailu hry
- pridávanie, úprava a odstraňovanie hier z katalógu vrátane nahrávania coverov
- správa žánrov a platforiem
- pridanie, odstránenie a zmena stavu a času hrania hry v osobnej knižnici
- wishlist
- hodnotenie hier a pridávanie, úprava a odstraňovanie vlastných recenzií
- nahrávanie a mazanie screenshotov
- verejný profil s profilovým obrázkom, obľúbenými položkami a štatistikami knižnice
- administrácia rolí používateľov
- kontrola vstupov na strane klienta (HTML atribúty, JavaScript) aj servera
- zabezpečenie používateľských účtov (hashované heslá) a ochrana aplikácie pred neoprávneným prístupom
- AJAX pri mazaní v správe katalógu, kontrole voľného používateľského mena pri registrácii a zmene roly používateľa
- responzívne používateľské rozhranie prispôsobené mobilným zariadeniam

### Možné rozšírenia
- deaktivácia a aktivácia používateľských účtov administrátorom
- úprava emailu a hesla na profile
- stránkovanie katalógu a filtrovanie na serveri cez AJAX
- napojenie na externé API poskytujúce informácie o hrách a automatické dopĺňanie údajov pri pridávaní novej hry
- detailnejšie štatistiky používateľovej hernej kolekcie a ich zobrazovanie v grafoch
- odporúčanie hier na základe žánrov alebo používateľovej knižnice

## Obrázky
- Covery hier, screenshoty a profilové obrázky sa nahrávajú vo formáte JPG, PNG alebo WebP s veľkosťou najviac 2 MB. Typ súboru sa overuje podľa jeho obsahu, nie podľa prípony.
- Súbory sa ukladajú do priečinka `public/uploads` pod novým náhodným názvom, v databáze je uložený len názov súboru. Profilové obrázky sa na štvorec (kruh) orezávajú pri zobrazení pomocou CSS.
- Ukážkové covery hier z dát v databáze sú súčasťou repozitára, súbory nahrané cez aplikáciu (`cover-*`, `screenshot-*`, `avatar-*`) nie.

## Testovacie účty

| Používateľské meno | Heslo | Rola | Oprávnenia | Ukážkové dáta |
|---|---|---|---|---|
| admin | admin123 | admin | všetko + správa rolí používateľov | 3 recenzie, prázdna knižnica |
| curator | curator123 | curator | správa hier, žánrov a platforiem, mazanie recenzií a screenshotov | 4 recenzie, 2 hry v knižnici, 1 vo wishliste, obľúbené (RDR2, Adventure, PlayStation) |
| user | user1234 | user | vlastná knižnica, wishlist, recenzie, screenshoty a profil | 6 recenzií, 4 hry v knižnici, 2 vo wishliste, obľúbené (The Witcher 3, RPG, PC) |

Návštevník bez prihlásenia môže prezerať Home, katalóg a detail hier (aj s recenziami a screenshotmi) a verejné profily používateľov a môže sa zaregistrovať (nový účet dostane rolu `user`).
