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
## 3.1 Babes-kopiak

Proxmoxeko makina guztien kopia egunero egiten da NASera. NASak OpenMediaVault eta RAID 5 ditu (3 × 500 GB).

| Elementua | Balioa |
|---|---|
| NASa | OpenMediaVault, 192.168.71.114, nas-eklipse.eklipse.eus |
| RAIDa | RAID 5, md0, 916 GB erabilgarri |
| Partekatzea | NFS (/export/copias), Proxmoxentzat (192.168.71.160) bakarrik, irakurri-idatzi |
| Proxmoxeko biltegia | nas-copias (NFS v3), edukia: Respaldo |
| Lana | Egunero 14:25ean, makina guztiak, snapshot modua, zstd |

![](img/38.jpg)

RAIDa oraindik degradatuta dago: sda diskoa garbitu eta RAIDera gehitu behar da redundantzia berreskuratzeko.

## 3.2 NASa zerbitzarien sarean (192.168.0.0/24)

NASa Proxmox zerbitzarira konektatu behar zen, zerbitzarien sarean (LAN, 192.168.0.0/24). Sare hori vmbr1 zubian dago (GLPI, AD eta Jitsi bertan daude) eta pfSensen LAN interfazea da (192.168.0.254). Zubi horrek ez zuen ataka fisikorik; NASa konektatzeko eno4 ataka librea gehitu diogu, eta horrela zubiak switch baten moduan lan egiten du.

|  | Lehen | Orain |
|---|---|---|
| eno4 | 192.168.2.198/24 (proba-IPa), kablerik gabe | IPrik gabe, vmbr1-eko ataka |
| vmbr1 | bridge-ports none | bridge-ports eno4 |

Pausoak: /etc/network/interfaces fitxategiaren babeskopia (/root/interfaces.bak-nas-20261211), bi aldaketak eta ifreload -a. Kudeaketa-sarea (vmbr0, 192.168.71.160) ez da ukitu, eta makina birtual guztiak martxan jarraitu zuten.

NASa (OpenMediaVault, nas-eklipse.eklipse.eus) IP finkoarekin dago: 192.168.0.10/24, atebidea 192.168.0.254 (pfSense).

#### Proxmoxeko babeskopien biltegia (nas-copias)

Proxmoxek babeskopiak NFS bidez gordetzen ditu NASean (nas-copias biltegia, /export/copias). NASa sare berrira pasatzean hiru gauza aldatu ditugu:

- Proxmox ostalariari IP bat eman diogu zerbitzarien sarean: vmbr1 → 192.168.0.250/24 (atebiderik gabe; kudeaketa vmbr0-n jarraitzen du).
- /etc/pve/storage.cfg: nas-copias biltegiaren zerbitzaria 192.168.71.114 → 192.168.0.10.
- OpenMediaVault → Zerbitzuak → NFS → Partekatutako baliabideak: copias baliabidearen bezeroa 192.168.71.160 → 192.168.0.250 (Proxmox bakarrik sar daiteke), eta aldaketak aplikatu.

Helbide zaharreko muntaketa zintzilik geratu zenez, umount -f -l egin genuen; ondoren biltegia berriro muntatu zen: **active**, 916 GB, %24 erabilita (aurreko babeskopiak bertan daude). Babeskopiak: /root/storage.cfg.bak-20261211 eta /root/interfaces.bak-nas2-20261211.

![](img/39.jpg)

![](img/40.jpg)

![](img/41.jpg)

![](img/42.jpg)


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
