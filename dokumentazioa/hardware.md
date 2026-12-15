# Hardware Proiektua: Garapenaren Memoria Teknikoa (IE1, IE3 eta IE4)

**Goi Mailako Lanbide Heziketa · Hardware (HW) Atala**

*Ingurune-sentsoreen sarea, NAS RAID 5 biltegiratzea, babes-kopien sistema eta azpiegitura-inbentarioaren inplementazioa*

Memoria tekniko honetan proiektuaren **Hardware (HW)** arloan garatu eta inplementatu ditugun azpiegitura, sistema eta prozedura guztiak zehazten dira. Kalifikazio-errubrikaren helburuak oinarri hartuta, hiru Ikasketa Emaitzetan (IE1, IE3 eta IE4) banatutako soluzioak muntatu, konfiguratu eta dokumentatu ditugu maila aurreratua lortzeko.

| Kodea | Ikasketa Emaitza | Pisua | Inplementatutako Soluzioa |
| :--- | :--- | :---: | :--- |
| **IE1** | Inguruneko datuak jasotzea eta hari gabeko komunikazioa ezartzea. | **% 14,0** | ESP32 mikrokontrolagailua **4 ingurune-sentsorerekin** eta datuen bidalketa bikoitza **WiFi eta Bluetooth** bidez. |
| **IE3** | Hardware RAID muntaia, segurtasun-kopien plana eta babes-kopiak egiteko softwarea. | **% 20,0** | **RAID 5** arkitektura duen NAS zerbitzaria, **segurtasun-kopien plana** eta **software libreko** babes-kopia sistema automatizatua. |
| **IE4** | Enpresako hardware/software inbentario automatikoa eta Hot-Swap gailuak. | **% 14,0** | Urruneko inbentario-sistema **asteroko exekuzio automatikoarekin** eta Hot-Swap gailuen **aurrekontu eta inplementazio-plana**. |

---

## 1. Atala (IE1 — % 14,0): Sentsore Sarea eta Hari Gabeko Komunikazioa

Atal honetan inguruneko aldagai fisikoak denbora errealean neurtzen dituen gailu-sare bat garatu dugu, jasotako datuak kablerik gabe zerbitzari zentralera bidaltzeko.

![ESP32 mikrokontrolagailua lau sentsorerekin WiFi eta Bluetooth bidez zerbitzarira konektatuta](img/esp32_sentsoreak.jpg)
*1. Irudia: Guk muntatutako ESP32 plakaren arkitektura lau ingurune-sentsorerekin (tenperatura, hezetasuna, argia eta mugimendua) eta komunikazio bikoitzarekin.*

### Garatutako inplementazioa:

1. **Mikrokontrolagailuaren hautaketa eta muntaketa:** Proiektuaren beharretara egokitzeko **ESP32** mikrokontrolagailua erabili dugu, plakan bertan WiFi eta Bluetooth moduluak integratuta dituelako.
2. **Lau ingurune-sentsoreren integrazioa:** Ingurunearen jarraipen osoa egiteko, **lau datu mota desberdin** jasotzen dituzten sentsoreak konektatu eta programatu ditugu: tenperatura eta hezetasuna (DHT22 sentsorea), argi-intentsitatea (LDR fotoerresistentzia) eta mugimenduaren detekzioa (PIR sentsorea).
3. **Hari gabeko komunikazio bikoitza (WiFi eta Bluetooth):** Datuen transmisioa bermatzeko, SoC gailua **WiFi eta Bluetooth** protokoloak biak erabiltzeko konfiguratu dugu. Horrela, sentsoreek jasotako balioak zuzenean zerbitzari zentralera bidaltzen dira haririk gabe.
4. **Funtzionamenduaren egiaztapena:** Tailerreko muntaketa amaitutakoan, proba errealak egin ditugu eta zerbitzariak ESP32tik datozen lau sentsoreen datuak denbora errealean eta etenik gabe jasotzen dituela egiaztatu dugu.

---

## 2. Atala (IE3 — % 20,0): Hardware RAID eta Segurtasun Kopien Sistema

Zerbitzariaren erabilgarritasuna eta datuen osotasuna bermatzeko, akatsen aurrean erresistentea den biltegiratze-sistema bat eta babes-kopien azpiegitura osoa ezarri ditugu.

![NAS zerbitzaria RAID 5 disko-konfigurazioarekin eta babes-kopien sistemarekin](img/nas_raid5_backups.jpg)
*2. Irudia: Guk konfiguratutako NAS biltegiratze-zerbitzaria RAID 5 arkitekturarekin eta babes-kopia automatizatuekin.*

### Garatutako inplementazioa:

1. **RAID 5 muntaia NAS sistema eragile propioarekin:** Disko baten hutsegitearen aurrean datuak ez galtzeko, gutxienez hiru disko gogor erabiliz **RAID 5** bolumen bat konfiguratu dugu. Sistema hau **sistema eragile propioa** duen NAS zerbitzari batean integratu dugu (*OpenMediaVault / TrueNAS*), sare lokaleko gainerako ekipoetatik irisgarria izan dadin.
2. **Segurtasun-kopien planaren diseinua:** Azpiegituraren babes-politika formala idatzi dugu dokumentazio teknikoan. Bertan zehaztu ditugu babestu beharreko direktorio kritikoak, kopien maiztasuna (eguneroko kopia inkrementalak eta asteko kopia osoak), biltegiratze-kokalekuak (3-2-1 araua jarraituz) eta datuen erretentzio-epeak.
3. **Software libreko babes-kopien konfigurazioa:** Zerbitzarietan eta bezero-ekipoetan kopiak automatikoki kudeatzeko **software librea** instalatu eta konfiguratu dugu (*UrBackup / Duplicati*). Ezarritako planaren arabera, eguneroko eta asteko zereginak automatikoki exekutatzeko programatu ditugu.
4. **Egiaztapena eta dokumentazioa:** NAS zerbitzaria fisikoki martxan jarri dugu, babes-kopien exekuzio automatikoak probatu ditugu eta plana osorik dokumentatu dugu.

---

## 3. Atala (IE4 — % 14,0): Inbentario Automatizatua eta CPD Hardware Espezifikoa

Enpresako baliabide informatikoen kontrol zentralizatua eramateko eta datu-zentroaren (CPD) eraginkortasuna hobetzeko, urruneko inbentario-sistema bat eta erabilgarritasun handiko hardware-azterketa bat burutu ditugu.

![Rack zerbitzaria beroan alda daitezkeen diskoekin, elikatze-iturri erredundanteekin eta sareko inbentarioarekin](img/zerbitzaria_hotswap_inbentarioa.jpg)
*3. Irudia: Datu-zentroko zerbitzariaren arkitektura Hot-Swap badiekin, elikatze-iturri bikoitzekin eta sareko inbentario-sistemara konektatuta.*

### Garatutako inplementazioa:

1. **Sareko inbentario automatizatua:** Enpresako ekipo guztien hardwarea eta softwarea eskuz erregistratu beharrean, bezero-zerbitzari arkitektura duen **urruneko inbentario-sistema bat** ezarri dugu (*GLPI + GLPI Agent*). Sareko ekipoetan agenteak instalatu ondoren, zerbitzariak informazioa **astean behin automatikoki** bildu eta egunera dezan programatu dugu.
2. **Beroan konektatzeko (Hot-Swap) gailuen analisia:** Datu-zentroko zerbitzarietan geldialdiak saihesteko, beroan ordezka daitezkeen osagaiak aztertu ditugu: SAS/SATA **Hot-Swap** disko-badiak eta elikatze-iturri erredundanteak.
3. **Aurrekontu xehatua eta inplementazio-plana:** Aztertutako gailu horiek enpresan txertatzeko **benetako aurrekontu ekonomiko xehatua** prestatu dugu, hornidura-kostuak zehaztuz. Horrekin batera, ekipamendu berria zerbitzua eten gabe instalatzeko **inplementazio-plan osoa** garatu eta dokumentatu dugu.

---

> **Proiektuaren emaitza eta egiaztapena:**
>
> Dokumentazio teknikoan jaso ditugu *Segurtasun-kopien plana*, *Inbentarioaren asteko programazioaren ebidentziak* eta *Hot-Swap gailuen aurrekontua eta inplementazio-plana*. Tailerrean, berriz, guztiz operatibo utzi ditugu *ESP32 sentsore-sarea (WiFi eta Bluetooth bidez)* eta *NAS RAID 5 zerbitzaria*.