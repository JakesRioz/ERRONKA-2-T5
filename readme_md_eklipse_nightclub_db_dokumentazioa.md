# 🪩 Eklipse Nightclub — Datu-Basearen Dokumentazio Teknikoa (`eklipse_intranet`)

Dokumentu honetan **Eklipse Nightclub** diskotekaren barne-kudeaketarako (Intranet) MariaDB datu-basearen diseinua, segurtasun-arkitektura, ikuspegiak, rutinak eta auditoria-sistema azaltzen dira.

---

## 📁 Errepositorioaren Egitura (GitHub)

Irudiak behar bezala ikusteko, sortu `img/` izeneko karpeta bat errepositorioaren erroan eta gorde bertan zure pantaila-argazkiak izen hauekin:

```text
├── README.md
└── img/
    ├── 01_proxmox_azpiegitura.png      # (Captura de pantalla 2026-11-24 141146.png)
    ├── 02_sarea_netplan.png            # (Captura de pantalla 2026-11-26 094121.png)
    ├── 03_apache_virtualhost.png       # (Captura de pantalla 2026-11-24 142143.png)
    ├── 04_erabiltzaileak_rolak.png     # (Captura de pantalla 2026-11-24 135744.png)
    ├── 05_dbeaver_egitura.png          # (Captura de pantalla 2026-12-14 115803.png)
    └── 06_mariadb_egiaztapena.png      # (Captura de pantalla 2026-11-26 102901.png)
```

---

## 1. Arkitektura Orokorra eta Urruneko Atzipena

Proiektu honetan **Eklipse Nightclub** diskotekaren barne-kudeaketarako datu-base seguru eta eskalagarri bat diseinatu eta inplementatu dugu (`eklipse_intranet`). Horretarako, azpiegitura bi zerbitzaritan banatzea erabaki dugu:

* **Datu-base zerbitzaria (`192.168.0.2`):** MariaDB datu-baseen kudeatzailea instalatuta duen makina.
* **Web-zerbitzaria (`192.168.0.4`):** Apache eta Intraneteko PHP aplikazioa ostatatzen dituen zerbitzaria.

Banaketa hau egin dugu datuak eta web-zerbitzua isolatuta mantentzeko eta segurtasuna handitzeko.

![Proxmox zerbitzari birtualen azpiegitura](img/01_proxmox_azpiegitura.png)
*1. irudia: Proxmox inguruneko zerbitzari birtualen antolaketa (102 GLPI/MariaDB zerbitzaria eta bezero-makinak).*

### Urruneko konexiorako urratsak

Enpresako beste ekipoetatik (web-zerbitzaritik edo DBeaver bezalako kudeaketa-tresnetatik) datu-basera konektatu ahal izateko, urrats hauek jarraitu ditugu:

1. **Sare-entzutea irekitzea (`bind-address`):** Zerbitzariko `/etc/mysql/mariadb.conf.d/50-server.cnf` konfigurazio-fitxategian `bind-address = 0.0.0.0` ezarri dugu. Modu lehenetsian MariaDB-k konexio lokalak (`127.0.0.1`) soilik onartzen ditu; aldaketa honekin, sare lokaleko (`192.168.0.0/24`) beste ekipoek `3306` portutik konektatzeko aukera dute.
2. **Sare-interfazeen konfigurazioa:** Zerbitzariko Netplan konfigurazioan IP finkoak esleitu ditugu (`192.168.0.2` eta `192.168.0.4`).
3. **Urruneko konexiorako erabiltzaile espezifikoak sortzea:** Sareko konexioak kontrolatzeko, ez dugu `root` erabiltzailea saretik ireki. Horren ordez, IP helbide edo azpisare zehatzetara mugatutako erabiltzaileak sortu ditugu (adibidez, `intranet_web@192.168.0.4`).

![Sare-interfazearen egiaztapena](img/02_sarea_netplan.png)
*2. irudia: Zerbitzariaren Netplan sare-konfigurazioa (`192.168.0.2` eta `192.168.0.4` IP helbide finkoak) urruneko konexioak jasotzeko prest.*

![Apache VirtualHost konfigurazioa](img/03_apache_virtualhost.png)
*3. irudia: Web-zerbitzariaren konfigurazioa (`192.168.0.4:80`), non intraneteko fitxategiek MariaDB datu-basera konektatzen duten.*

---

## 2. Erabiltzaileak, Taldeak (Rolak) eta Pribilegioen Kudeaketa

Datu-basearen segurtasuna bermatzeko, *pribilegio minimoaren printzipioa* aplikatu dugu. Erabiltzaile bakoitzari bere lana egiteko behar-beharrezkoak dituen baimenak soilik eman dizkiogu, eta kudeaketa errazteko rol-taldeak (`CREATE ROLE`) sortu ditugu.

Web-aplikazioak (`db.php` fitxategiaren bidez) `intranet_web` erabiltzailea erabiltzen du. Erabiltzaile honi **oinarrizko tauletara zuzenean sartzeko baimen guztiak kendu dizkiogu** (`REVOKE`). Horrela, web-orriak SQL injekzio bat jasango balu ere, erasotzaileak ezingo lituzke taulak ezabatu edo pasahitzak zuzenean irakurri; soilik guk sortutako ikuspegiak kontsultatu eta prozedurak exekutatu ditzake.

| Erabiltzailea / Taldea | Ostalaria (Host) | Rola / Helburua | Esleitutako Pribilegioak |
| :--- | :--- | :--- | :--- |
| `intranet_web` | `localhost` / `192.168.0.4` | Web-aplikazioa (`db.php`) | Ezin du oinarrizko tauletara zuzenean sartu. Soilik `SELECT` baimena du ikuspegietan (`VIEW`) eta `EXECUTE` prozedura/funtzioetan. |
| `rol_administratzaileak` (`administratzailea`, `db_admin`) | `localhost` / `192.168.0.%` | DB Administratzaileen Taldea | `ALL PRIVILEGES` `eklipse_intranet.*` datu-basean (taulak, ikuspegiak, rutinen eta triggerren kudeaketa osoa). |
| `rol_garatzaileak` (`eneko`, `Admin`) | `10.0.2.%` / `localhost` | Garatzaileen Taldea | Kudeaketa, probak eta mantentze-lanetarako baimenak. |

### SQL Inplementazioa

```sql
-- Taldeen (Rolen) sorrera eta esleipena
CREATE ROLE 'rol_administratzaileak', 'rol_garatzaileak', 'rol_web_intranet';
GRANT ALL PRIVILEGES ON eklipse_intranet.* TO 'rol_administratzaileak';
GRANT 'rol_administratzaileak' TO 'administratzailea'@'192.168.0.%', 'db_admin'@'192.168.0.%';

-- Web-erabiltzailearen sorrera eta baimen murriztuak
CREATE USER 'intranet_web'@'192.168.0.4' IDENTIFIED BY 'WebEklipse2026!';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'intranet_web'@'192.168.0.4';

-- Irakurketa soilik ikuspegietan
GRANT SELECT ON eklipse_intranet.v_auditoria_laburpena TO 'rol_web_intranet';
GRANT SELECT ON eklipse_intranet.v_iruzkin_publikoak TO 'rol_web_intranet';

-- Exekuzioa soilik prozedura eta funtzioetan
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_erabiltzailea_egiaztatu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_erabiltzailea_sortu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_iruzkinak_lortu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_iruzkina_gehitu TO 'rol_web_intranet';
GRANT EXECUTE ON FUNCTION eklipse_intranet.fn_iruzkin_kopurua TO 'rol_web_intranet';

GRANT rol_web_intranet TO 'intranet_web'@'192.168.0.4';
SET DEFAULT ROLE rol_web_intranet FOR 'intranet_web'@'192.168.0.4';
FLUSH PRIVILEGES;
```

![intranet_web erabiltzailea eta rol_web_intranet rola sortzen](img/04_erabiltzaileak_rolak.png)
*4. irudia: Web-aplikaziorako erabiltzaile espezifikoaren sorrera (`intranet_web@192.168.0.4`) eta `rol_web_intranet` rolaren esleipena MariaDB kontsolan.*

---

## 3. Ikuspegiak (`VIEW`)

Datu-baseko informazioa modu seguru eta garbian erakusteko bi ikuspegi sortu ditugu: `v_iruzkin_publikoak` eta `v_auditoria_laburpena`. Ikuspegi hauek bitartekari gisa funtzionatzen dute web-aplikazioaren eta benetako taulen artean: datu sentikorrak (erabiltzaileen pasahitz zifratuak) ezkutatzen dituzte eta PHP kodean kontsulta konplexuak (`JOIN`) idatzi beharra saihesten dute.

![DBeaver-en ikuspegiak, taulak, indizeak eta prozedurak](img/05_dbeaver_egitura.png)
*5. irudia: `eklipse_intranet` datu-basearen egitura DBeaver-en: taulak, `v_auditoria_laburpena` eta `v_iruzkin_publikoak` ikuspegiak beren zutabeekin, indizeak eta prozedurak.*

### 3.1. `v_iruzkin_publikoak`

Diskotekako langileek uzten dituzten ohar eta gorabeherak web-orrian erakustean, erabiltzailearen ID zenbakiaren ordez bere izen-abizenak ikusi behar dira, eta `erabiltzaileak` taulako pasahitz zifratua ezkutatu.

```sql
CREATE VIEW v_iruzkin_publikoak AS
SELECT 
    i.id, 
    i.izenburua, 
    i.mezua, 
    i.argitaratze_data,
    CONCAT(e.izena, ' ', e.abizena) AS izen_abizenak
FROM iruzkinak i
JOIN erabiltzaileak e ON i.erabiltzaile_id = e.id
ORDER BY i.argitaratze_data DESC;
```

### 3.2. `v_auditoria_laburpena`

Administratzaileek sisteman egindako aldaketa eta ezabaketa kritikoak modu irakurgarrian ikuskatu ahal izateko, `aldaketen_historikoa` taularen gainean sortutako ikuspegia.

```sql
CREATE VIEW v_auditoria_laburpena AS
SELECT 
    id, 
    kaltetutako_taula, 
    ekintza, 
    erregistro_id, 
    aurreko_datuak, 
    aldaketa_data
FROM aldaketen_historikoa
ORDER BY aldaketa_data DESC;
```

---

## 4. Funtzioak (`FUNCTION`)

Datu-basearen barruan kalkulu errepikakorrak automatizatzeko eta kodea berrerabiltzeko bi funtzio propio programatu ditugu.

### 4.1. `fn_iruzkin_kopurua`

Langile bakoitzak intranetean zenbat ohar edo gorabehera idatzi dituen zenbatzen du bere IDa parametro gisa jasota.

```sql
DELIMITER //
CREATE FUNCTION fn_iruzkin_kopurua(p_erabiltzaile_id INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE kopurua INT;
    SELECT COUNT(*) INTO kopurua 
    FROM iruzkinak 
    WHERE erabiltzaile_id = p_erabiltzaile_id;
    RETURN kopurua;
END //
DELIMITER ;
```

* **Exekuzio adibidea:** `SELECT izena, abizena, fn_iruzkin_kopurua(id) AS iruzkinak_guztira FROM erabiltzaileak;`

### 4.2. `fn_erabiltzaile_kopurua`

Administrazio-panelean diskotekako langile aktiboen guztizko kopurua laburpen gisa erakusteko funtzioa.

```sql
DELIMITER //
CREATE FUNCTION fn_erabiltzaile_kopurua()
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE guztira INT;
    SELECT COUNT(*) INTO guztira FROM erabiltzaileak;
    RETURN guztira;
END //
DELIMITER ;
```

* **Exekuzio adibidea:** `SELECT fn_erabiltzaile_kopurua() AS langileak_guztira;`

---

## 5. Prozedura Biltegiratuak (`STORED PROCEDURES`)

Web-aplikaziotik datu-basean egiten diren eragiketa guztiak prozedura biltegiratuen bidez kapsulatu ditugu, negozio-logika zentralizatzeko eta `intranet_web` erabiltzaileak tauletan kontsulta zuzenik egin behar ez izateko:

* **`sp_erabiltzailea_egiaztatu(p_erabiltzailea)`:** Login formularioan (`saioa_hasi.php`) sartutako erabiltzailea bilatzen du eta bere pasahitz zifratua itzultzen du PHP-k `password_verify()` bidez egiazta dezan.
* **`sp_erabiltzailea_sortu(...)`:** Langile berri bat sisteman alta ematen du.
* **`sp_iruzkinak_lortu()`:** `v_iruzkin_publikoak` ikuspegia kontsultatzen du ohar guztiak web-orrian (`iruzkinak.php`) kargatzeko.
* **`sp_iruzkina_gehitu(...)`:** Langile batek idatzitako ohar edo gorabehera berri bat txertatzen du `iruzkinak` taulan.

```sql
DELIMITER //
CREATE PROCEDURE sp_iruzkina_gehitu(
    IN p_erabiltzaile_id INT,
    IN p_izenburua VARCHAR(100),
    IN p_mezua TEXT
)
BEGIN
    INSERT INTO iruzkinak (erabiltzaile_id, izenburua, mezua)
    VALUES (p_erabiltzaile_id, p_izenburua, p_mezua);
END //
DELIMITER ;
```

* **Exekuzio adibidea PHP-tik:** `CALL sp_iruzkina_gehitu(1, 'Barra hornidura', 'Izotza falta da VIP gunean.');`

![Taulak, ikuspegiak eta prozedura biltegiratuen egiaztapena MariaDB kontsolan](img/06_mariadb_egiaztapena.png)
*6. irudia: MariaDB kontsolan egindako egiaztapena (`SHOW TABLES` eta `SHOW PROCEDURE STATUS`), non taulak, ikuspegiak eta prozedura biltegiratuak ikusten diren.*

---

## 6. Disparadoreak (`TRIGGERS`) eta Auditoria Historikoa

Datu-basean gertatzen diren aldaketa eta ezabaketa kritikoen trazabilitatea izateko, auditoria-sistema automatiko bat muntatu dugu `aldaketen_historikoa` taularen eta triggerren bidez.

Taula nagusietan (`erabiltzaileak` edo `iruzkinak`) erregistro bat aldatzen (`AFTER UPDATE`) edo ezabatzen (`AFTER DELETE`) denean, triggerra automatikoki jaurtitzen da eta aurreko datuen arrastoa gordetzen du.

```sql
DELIMITER //
CREATE TRIGGER trg_iruzkinak_update
AFTER UPDATE ON iruzkinak
FOR EACH ROW
BEGIN
    INSERT INTO aldaketen_historikoa (kaltetutako_taula, ekintza, erregistro_id, aurreko_datuak)
    VALUES ('iruzkinak', 'UPDATE', OLD.id, CONCAT('Izenburua: ', OLD.izenburua, ' | Mezua: ', OLD.mezua));
END //

CREATE TRIGGER trg_iruzkinak_delete
AFTER DELETE ON iruzkinak
FOR EACH ROW
BEGIN
    INSERT INTO aldaketen_historikoa (kaltetutako_taula, ekintza, erregistro_id, aurreko_datuak)
    VALUES ('iruzkinak', 'DELETE', OLD.id, CONCAT('Izenburua: ', OLD.izenburua, ' | Mezua: ', OLD.mezua));
END //
DELIMITER ;
```

---

> **Laburpena:** `eklipse_intranet` datu-baseak segurtasun-geruza osoa betetzen du: saretik modu kontrolatuan atzitzen da, web-aplikazioak ezin ditu taulak zuzenean ukitu (ikuspegiak eta prozedurak soilik erabiltzen ditu) eta aldaketa kritikoak automatikoki erregistratuta geratzen dira auditoria-taulan.