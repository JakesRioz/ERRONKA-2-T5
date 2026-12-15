# Eklipse Nightclub — Datu-Basearen Dokumentazio Teknikoa (`eklipse_intranet`)

Dokumentu honetan **Eklipse Nightclub** diskotekaren barne-kudeaketarako (Intranet) MariaDB datu-basearen diseinua, segurtasun-arkitektura, urruneko atzipena eta automatizazioak (ikuspegiak, funtzioak, prozedura biltegiratuak eta trigger-ak) azaltzen dira.

---

## 1. Arkitektura Orokorra eta Urruneko Atzipena

Proiektu honetan azpiegitura bi zerbitzari-ingurunetan banatzea erabaki dugu segurtasuna eta eskalagarritasuna bermatzeko: PROXMOX baten barruan dugu eta urrunetik egiten dugu atzipena.

* **Datu-base zerbitzaria (`192.168.0.2`):** MariaDB zerbitzua ostatatzen du (`eklipse_intranet` datu-basea).
* **Web-zerbitzaria (`192.168.0.4`):** Apache VirtualHost bat konfiguratu dugu Intraneteko PHP aplikazioa zerbitzatzeko (`/var/www/intranet`).

![Proxmox inguruneko zerbitzari birtualen antolaketa (102 GLPI/MariaDB zerbitzaria eta bezero-makinak)](img/01_proxmox_zerbitzariak.png)

### Nola gaitu dugu urruneko atzipena?

Modu lehenetsian, MariaDB-k makina lokaletik (`127.0.0.1`) datozen konexioak soilik onartzen ditu. Beste ekipoetatik (web-zerbitzaritik edo DBeaver kudeaketa-tresnatik) konektatzeko, pauso hauek jarraitu ditugu:

1. **Sare-interfaze finkoak (Netplan):** Zerbitzariari `192.168.0.2` eta `192.168.0.4` IP helbideak esleitu dizkiogu sare lokalean komunikazioa egonkorra izan dadin.
2. **MariaDB-ren entzute-helbidea aldatzea (`bind-address`):** `/etc/mysql/mariadb.conf.d/50-server.cnf` fitxategian `bind-address = 0.0.0.0` ezarri dugu eta zerbitzua berrabiarazi dugu (`sudo systemctl restart mariadb`), `3306` portua sare lokalera irekitzeko.
3. **Host bidezko sarbide-kontrola:** `root` erabiltzailea saretik blokeatuta mantendu dugu, eta IP zehatzetara mugatutako erabiltzaileak sortu ditugu (`@'192.168.0.4'` eta `@'192.168.0.%'`).

![Netplan sare-konfigurazioa (ip a komandoaren irteera 192.168.0.2 eta 192.168.0.4 helbideekin)](img/02_sarea_ip_konfigurazioa.png)

![Apache VirtualHost konfigurazioa (192.168.0.4:80) web-zerbitzaria martxan jartzeko](img/03_apache_virtualhost.png)

---

## 2. Erabiltzaileak, Taldeak (Rolak) eta Pribilegioen Kudeaketa

Segurtasuna maximizatzeko, **pribilegio minimoaren printzipioa** aplikatu dugu. Erabiltzaileak rol-taldeetan (`CREATE ROLE`) antolatu ditugu eta web-aplikazioak erabiltzen duen `intranet_web` erabiltzaileari oinarrizko tauletara zuzenean sartzeko baimen guztiak kendu dizkiogu (`REVOKE`).

Horrela, web-aplikazioak SQL injekzio bat jasango balu ere, erasotzaileak ezingo lituzke taulak zuzenean irakurri edo ezabatu; soilik ikuspegiak kontsultatu eta prozedurak exekutatu ditzake.

| Erabiltzailea / Taldea | Ostalaria (`Host`) | Rola / Helburua | Esleitutako Pribilegioak |
| :--- | :--- | :--- | :--- |
| **`intranet_web`** | `192.168.0.4` / `localhost` | Web-aplikazioa (`db.php`) | **Ez du baimenik oinarrizko tauletan.** Soilik `SELECT` ikuspegietan (`VIEW`) eta `EXECUTE` prozedura/funtzioetan. |
| **`rol_administratzaileak`** (`administratzailea`, `db_admin`) | `192.168.0.%` / `localhost` | DB Administratzaileak | `ALL PRIVILEGES` `eklipse_intranet.*` datu-base osoan. |
| **`rol_garatzaileak`** (`eneko`, `Admin`) | `10.0.2.%` / `localhost` | Garatzaile Taldea | Probak, mantentze-lanak eta garapenerako baimen kontrolatuak. |

### Erabiltzaileak eta rolak sortzeko exekutatutako SQL kodea:

```sql
-- 1. Taldeak (Rolak) sortzea eta baimenak esleitzea
CREATE ROLE IF NOT EXISTS 'rol_administratzaileak', 'rol_web_intranet';
GRANT ALL PRIVILEGES ON eklipse_intranet.* TO 'rol_administratzaileak';

-- 2. Web-aplikaziorako erabiltzaile mugatua sortzea
CREATE USER IF NOT EXISTS 'intranet_web'@'192.168.0.4' IDENTIFIED BY 'WebEklipse2026!';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'intranet_web'@'192.168.0.4';

-- 3. Ikuspegietan irakurtzeko baimena soilik
GRANT SELECT ON eklipse_intranet.v_iruzkin_publikoak TO 'rol_web_intranet';
GRANT SELECT ON eklipse_intranet.v_auditoria_laburpena TO 'rol_web_intranet';

-- 4. Prozedura eta funtzioak exekutatzeko baimena soilik
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_erabiltzailea_egiaztatu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_erabiltzailea_sortu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_iruzkinak_lortu TO 'rol_web_intranet';
GRANT EXECUTE ON PROCEDURE eklipse_intranet.sp_iruzkina_gehitu TO 'rol_web_intranet';
GRANT EXECUTE ON FUNCTION eklipse_intranet.fn_iruzkin_kopurua TO 'rol_web_intranet';

-- 5. Rola erabiltzaileari esleitu eta lehenetsi
GRANT 'rol_web_intranet' TO 'intranet_web'@'192.168.0.4';
SET DEFAULT ROLE 'rol_web_intranet' FOR 'intranet_web'@'192.168.0.4';
FLUSH PRIVILEGES;
```

![MariaDB kontsolan intranet_web@192.168.0.4 erabiltzailea eta rol_web_intranet rola sortzen](img/04_erabiltzaileak_eta_rolak.png)

---

## 3. Datu-Basearen Egitura eta Ikuspegiak (`VIEW`)

`eklipse_intranet` datu-baseak hiru taula nagusi ditu (`erabiltzaileak`, `iruzkinak` eta `aldaketen_historikoa`) eta horien gainean **bi ikuspegi (`VIEW`)** sortu ditugu:

1. Datu sentikorrak (adibidez, erabiltzaileen pasahitz zifratuak) ezkutatzeko.
2. PHP aplikazioan `JOIN` kontsulta konplexuak idaztea saihesteko.

![DBeaver-en eklipse_intranet datu-basearen zuhaitz osoa: taulak, v_auditoria_laburpena eta v_iruzkin_publikoak ikuspegiak beren zutabeekin, indizeak eta prozedurak](img/05_dbeaver_egitura_ikuspegiak.png)

### 3.1. `v_iruzkin_publikoak`

Langileek argitaratutako ohar eta gorabeherak web-orrian erakusteko sortu dugu. `iruzkinak` eta `erabiltzaileak` taulak lotzen ditu, erabiltzailearen izen-abizenak erakutsiz baina bere pasahitza eta barne-datuak ezkutatuz.

```sql
CREATE OR REPLACE VIEW v_iruzkin_publikoak AS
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

Administratzaileek sisteman egindako aldaketa eta ezabaketa kritikoak modu irakurgarrian ikuskatu ahal izateko sortutako ikuspegia da.

```sql
CREATE OR REPLACE VIEW v_auditoria_laburpena AS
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

Datu-basearen barruan kalkulu estatistikoak automatizatzeko eta kontsultetan zuzenean berrerabiltzeko bi funtzio propio programatu ditugu:

### 4.1. `fn_iruzkin_kopurua`

Erabiltzaile zehatz batek (`p_erabiltzaile_id`) intranetean zenbat iruzkin edo ohar idatzi dituen zenbatzen du.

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

* **Erabilera adibidea:** `SELECT erabiltzailea, fn_iruzkin_kopurua(id) AS iruzkinak_guztira FROM erabiltzaileak;`

### 4.2. `fn_erabiltzaile_kopurua`

Sisteman erregistratuta dauden langile edo erabiltzaile aktiboen guztizko kopurua itzultzen du.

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

* **Erabilera adibidea:** `SELECT fn_erabiltzaile_kopurua() AS langileak_guztira;`

---

## 5. Prozedura Biltegiratuak (`STORED PROCEDURES`)

Web-aplikazioak (PHP bidez) datu-basearekin egiten dituen eragiketa guztiak prozedura biltegiratuetan kapsulatu ditugu. Horrela, negozio-logika datu-basean bertan zentralizatzen da eta `intranet_web` erabiltzaileak ez du tauletan `INSERT` edo `SELECT` zuzenik egin beharrik.

* **`sp_erabiltzailea_egiaztatu(p_erabiltzailea)`:** Login formularioan sartutako erabiltzailea bilatzen du eta pasahitz zifratua itzultzen du PHP-k `password_verify()` bidez egiazta dezan.
* **`sp_erabiltzailea_sortu(...)`:** Langile berri bat sisteman alta ematen du.
* **`sp_iruzkinak_lortu()`:** `v_iruzkin_publikoak` ikuspegitik ohar guztiak eskuratzen ditu web-orrian erakusteko.
* **`sp_iruzkina_gehitu(...)`:** Langile batek idatzitako ohar berri bat `iruzkinak` taulan txertatzen du.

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

![MariaDB kontsolan egindako egiaztapena (SHOW TABLES eta SHOW PROCEDURE STATUS), non taulak, ikuspegiak eta 4 prozedura biltegiratuak ikusten diren](img/06_prozedurak_eta_egiaztapena.png)

---

## 6. Disparadoreak (`TRIGGERS`) eta Auditoria Historikoa

Datu-basean gertatzen diren aldaketa eta ezabaketa kritikoen trazabilitatea mantentzeko, auditoria-sistema automatiko bat inplementatu dugu **`aldaketen_historikoa`** taularen bidez.

### Nola funtzionatzen du?

Inork ez du eskuz idazten auditoria-taulan. `erabiltzaileak` edo `iruzkinak` tauletan erregistro bat aldatzen (`AFTER UPDATE`) edo ezabatzen (`AFTER DELETE`) den bakoitzean, triggerra automatikoki exekutatzen da eta aurreko datuen kopia (`OLD.*`) gordetzen du segurtasun-arrasto gisa.

```sql
DELIMITER //

-- Iruzkin bat aldatzean aurreko datuak gorde
CREATE TRIGGER trg_iruzkinak_update
AFTER UPDATE ON iruzkinak
FOR EACH ROW
BEGIN
    INSERT INTO aldaketen_historikoa (kaltetutako_taula, ekintza, erregistro_id, aurreko_datuak)
    VALUES (
        'iruzkinak',
        'UPDATE',
        OLD.id,
        CONCAT('Izenburua: ', OLD.izenburua, ' | Mezua: ', OLD.mezua)
    );
END //

-- Iruzkin bat ezabatzean aurreko datuak gorde
CREATE TRIGGER trg_iruzkinak_delete
AFTER DELETE ON iruzkinak
FOR EACH ROW
BEGIN
    INSERT INTO aldaketen_historikoa (kaltetutako_taula, ekintza, erregistro_id, aurreko_datuak)
    VALUES (
        'iruzkinak',
        'DELETE',
        OLD.id,
        CONCAT('Ezabatutako izenburua: ', OLD.izenburua, ' | Mezua: ', OLD.mezua)
    );
END //

DELIMITER ;
```

---

## 7. Datu baseetan egindakoaren laburpen motza:

Inplementatutako arkitekturari esker, **`eklipse_intranet`** datu-baseak segurtasun-geruza osoa betetzen du:

1. **Isolamendua:** Datu-basea (`192.168.0.2`) eta web-zerbitzaria (`192.168.0.4`) bereizita daude eta urruneko konexioak IP bidez mugatuta daude.
2. **Sarbide-kontrola:** Web-erabiltzaileak (`intranet_web`) ezin ditu taulak zuzenean ukitu; `VIEW` eta `PROCEDURE` bidez soilik lan egiten du.
3. **Trazabilitatea:** Trigger automatikoek edozein aldaketa edo ezabaketa erregistratzen dute `aldaketen_historikoa` taulan.
