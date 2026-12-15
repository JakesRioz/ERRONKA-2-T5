# Wordpress

## Segurtasun Kopiak

## Laburpena

Gauero 3:30ean (Madrilgo ordua) WordPress zerbitzariak (100 VMa, 192.168.1.2) bere fitxategiak eta datu-basea NASeko **Copias-WP** karpetara (192.168.0.10) kopiatzen ditu. Igandeetan fitxategien kopia osoa da, eta gainerako egunetan inkrementala; datu-basea oso-osorik iraulten da exekuzio bakoitzean. 35 egun baino zaharragoak diren kopiak berez ezabatzen dira.

| Zer | Jatorria | NASeko fitxategia | Maiztasuna |
| :---- | :---- | :---- | :---- |
| WordPress-en fitxategiak | /opt/lampp/htdocs/wordpress | wp-files-UUUU-HH-EE\_OOMM-completa.tar.gz edo \-incremental.tar.gz | Egunero (osoa igandean) |
| Datu-basea | XAMPPeko MySQL/MariaDB, `wordpress` datu-basea | wp-db-UUUU-HH-EE\_OOMM.sql.gz | Egunero, beti osoa |

Kopia hau Proxmoxek egunero 100 VMaren makina osoaz egiten duen babeskopiatik bereizita dago; hura `nas-copias` biltegian gordetzen da (NFS, NASeko /export/copias). Lehen kopia osoa 2026/12/14an egin zen: 255 MB fitxategi eta 820 KB datu-base.

## Nola muntatu zen

1. **Araua pfSensean** (Firewall → Rules → LAN1), 192.168.1.2 → 192.168.0.10 TCP 445 bidez baimentzeko, goian azaldu bezala.

2. **NASeko kredentzialak** `/root/.smb-nas` fitxategian, root-en jabetzakoa eta 600 baimenekin:

```
username=NAS_ERABILTZAILEA
password=NAS_PASAHITZA
```

3. **Scripta** `/home/eklipseup/backup-wp.sh`, exekuzio-baimenarekin. Ez du pasahitzik: NASekoa `/root/.smb-nas`\-etik irakurtzen du, eta MySQLekoa `wp-config.php`\-tik exekutatzean.

4. **Lehen kopia osoa**, eskuz abiarazia root gisa: `sudo /home/eklipseup/backup-wp.sh`.

5. **Programatutako ataza** root-en crontab-ean (`sudo crontab -l` ikusteko):

```
30 2 * * * /home/eklipseup/backup-wp.sh >> /var/log/backup-wp.log 2>&1
```

   VMaren erlojua UTCn dago; beraz, VMaren 2:30ak Madrilen 3:30ak dira (4:30ak udako orduan).

Kopia inkrementalaren egoera (zein fitxategi kopiatu diren dagoeneko) `/var/lib/backup-wp/wordpress.snar` fitxategian gordetzen da, zerbitzarian bertan. Fitxategi hori ezabatzen bada, hurrengo kopia osoa izango da.

## backup-wp.sh scripta

Scriptak NASeko karpeta muntatzen du, fitxategiak `tar` inkrementalarekin paketatzen ditu, datu-basea iraultzen du, kopia zaharrak ezabatzen ditu eta desmuntatzen du. (Scriptaren barruko iruzkina gaztelaniaz dago, zerbitzarian dagoen bezala.)

```sh
#!/bin/bash
# Copia de WordPress (VM 100) al NAS: completa los domingos, incremental el resto
set -euo pipefail
NAS=//192.168.0.10/Copias-WP
MNT=/mnt/copias-wp
CRED=/root/.smb-nas
WP=/opt/lampp/htdocs/wordpress
SNAR=/var/lib/backup-wp/wordpress.snar
FECHA=$(date +%F_%H%M)
mkdir -p "$MNT" /var/lib/backup-wp
mountpoint -q "$MNT" || mount -t cifs "$NAS" "$MNT" -o credentials=$CRED,vers=3.0,file_mode=0600,dir_mode=0700
if [ ! -f "$SNAR" ] || [ "$(date +%u)" = 7 ]; then rm -f "$SNAR"; TIPO=completa; else TIPO=incremental; fi
tar --listed-incremental="$SNAR" -czf "$MNT/wp-files-$FECHA-$TIPO.tar.gz" -C /opt/lampp/htdocs wordpress
DBPASS=$(grep DB_PASSWORD "$WP/wp-config.php" | cut -d"'" -f4)
MYSQL_PWD="$DBPASS" /opt/lampp/bin/mysqldump -u root --single-transaction wordpress | gzip > "$MNT/wp-db-$FECHA.sql.gz"
find "$MNT" -maxdepth 1 -name 'wp-*' -mtime +35 -delete
umount "$MNT"
echo "Copia $TIPO terminada: $FECHA"
```

| Urratsa | Zer egiten du |
| :---- | :---- |
| `mount -t cifs` | Copias-WP /mnt/copias-wp-n muntatzen du /root/.smb-nas-eko kredentzialekin, SMB 3.0 bidez |
| `if ... date +%u = 7` | Igandea bada edo aurreko egoerarik ez badago, .snar ezabatzen du eta kopia osoa da |
| `tar --listed-incremental` | Azken kopiaz geroztik aldatu dena bakarrik kopiatzen du eta .snar eguneratzen du |
| `mysqldump` | `wordpress` datu-basea iraultzen du MySQLeko root erabiltzailearekin; pasahitza wp-config.php-tik ateratzen da |
| `find ... -mtime +35 -delete` | 35 egun baino gehiagoko `wp-*` fitxategiak ezabatzen ditu NASetik |
| `umount` | NASa desmuntatuta uzten du hurrengo exekuziora arte |

`set -euo pipefail`\-ekin scripta lehen errorean gelditzen da; beraz, muntatze- edo iraulketa-errore bat log-ean geratzen da eta ez da ezer ezabatzen.

## Leheneratzea

Weba egun jakin batean zegoen bezala uzteko behar dira: igande horretako kopia **osoa**, ondorengo **kopia inkremental guztiak** egun horretara arte data-ordenan, eta egun horretako datu-basearen iraulketa. Dena 100 VMan egiten da root gisa (`sudo -i`).

Adibidez: 2026/12/23ko asteazkenera itzultzeko, 20ko igandeko kopia osoa, 21, 22 eta 23ko inkrementalak eta `wp-db-2026-12-23_*.sql.gz` fitxategia erabiltzen dira.

### Web osoa leheneratu

1. Muntatu NASa irakurtzeko soilik eta bilatu fitxategiak:

```
mkdir -p /mnt/copias-wp
mount -t cifs //192.168.0.10/Copias-WP /mnt/copias-wp -o credentials=/root/.smb-nas,vers=3.0,ro
ls -lh /mnt/copias-wp
```

2. Gelditu Apache, bitartean inork weba erabil ez dezan (MySQLek martxan jarraitzen du):

```
/opt/lampp/lampp stopapache
```

3. Gorde uneko karpeta alde batera, ezabatu beharrean, atzera egin behar bada ere:

```
mv /opt/lampp/htdocs/wordpress /opt/lampp/htdocs/wordpress.antes-$(date +%F)
```

4. Atera kopia osoa eta gero inkremental bakoitza, zaharrenetik berrienera. `--listed-incremental=/dev/null`\-ekin, kopia batetik bestera ezabatu ziren fitxategiak ere ezabatzen ditu tar-ek:

```
cd /mnt/copias-wp
tar --listed-incremental=/dev/null -xzf wp-files-2026-12-20_0230-completa.tar.gz -C /opt/lampp/htdocs
tar --listed-incremental=/dev/null -xzf wp-files-2026-12-21_0230-incremental.tar.gz -C /opt/lampp/htdocs
tar --listed-incremental=/dev/null -xzf wp-files-2026-12-22_0230-incremental.tar.gz -C /opt/lampp/htdocs
tar --listed-incremental=/dev/null -xzf wp-files-2026-12-23_0230-incremental.tar.gz -C /opt/lampp/htdocs
```

5. Leheneratu egun bereko datu-basea. Iraulketak taula bakoitza ezabatu eta berriro sortzen du. MySQLeko root pasahitza eskatuko dizu, wp-config.php-ko `DB_PASSWORD`\-en dagoena:

```
gunzip -c wp-db-2026-12-23_0230.sql.gz | /opt/lampp/bin/mysql -u root -p wordpress
```

   `wordpress` datu-basea ez badago, sortu aurretik: `/opt/lampp/bin/mysql -u root -p -e "CREATE DATABASE wordpress"`.

6. Abiarazi Apache, desmuntatu NASa eta egiaztatu weba:

```
/opt/lampp/lampp startapache
cd / && umount /mnt/copias-wp
```

7. Webak ondo funtzionatzen duenean, ezabatu 3\. urratsean alde batera utzitako karpeta (`rm -rf /opt/lampp/htdocs/wordpress.antes-UUUU-HH-EE`).

# GitHub

[GitHub esteka](https://github.com/users/JakesRioz/projects/6/views/4)  
Roadmap horrela ipini, mesedez.  
![](img/43.png)

## GitHub PROJECTen planifikazioa

![](img/44.png)

## GitHub-ekin Intraneta egin

Irudi hauetan ikusten da beste “branch” bat erabili dela, eta aldaketak egunero igo izan direla.  
![](img/45.png) 
![](img/46.png)

# 

# Web dokumentuak sortu scriptekin

## Intranetaren diseinua

Intraneta erabiltzeko, admin erabiltzaile sartu admin pasahitzarekin (edo beste erabiltzaile eta pasahitza sortuta baldin badago), eta nabigatzeko gohialdean dauden bi linkak erabili; hau da, “Datuen orria” iruzkineii bidaltzen saitu, “GLPI orria” GLPI-ra, eta hasierara bueltatzeko “Ongi Etorri orria” erabili dezakezu.

Komentarioak gehitzeko, “Izenburua”-ren azpian izenburu bat ipini behar duzu eta “Edukia”-ren azpian, edukia. Gero, “Gehitu” sakatu.   
Komentarioak editatzeko, “Editatu” sakatu, eta bi pop-up ezberdin azalduko dira, datu berriak eskatzen, lehen tituluarentzat eta bigarren edukiarentzat. Editatu ez duzuna nahi, utzik laga dezakezu, bestela datu berriak sartu.  
Komentarioak ezabatzeko, “Kendu” sakatu.  
![](img/47.png) 
![](img/48.png) 
![](img/49.png)

## Sarbidearen kudeaketa

Pasahitzak enkriptatuta daude eta login-a prestatuta dago hori irakurtzeko. Gainera, enkriptatzeko orri ezkutu bat dugu.![](img/50.png)  
![](img/51.png)

Logeatzean hasiera orrira bidaltzen du. 

## Kanpo liburutegiak

Jquery kendu egin da, eta formula batxuk aldatu egin dira: \$.ajax() fetch() bihurtu da, .ready document.addEventListener, eta horrelakoak; Hau da, kanpo fitxategiak kendu dira eta formula natiboak erabili dira haien ordez.

Ibilbide diagrama:

Erabiltzailea gertaera bidaltzen du  
 I  
V  
JS natiboa gertaerako datuak artzen ditu eta PHP-ari bidaltzen dio  
 I  
V  
PHP-a saioa egiastatzen du eta datuak kontsultatzen edo aldatzen ditu MariaDB-kin  
 I  
V  
MariaDB datuak aldatu eta PHP-ri bueltatzen ditu  
 I  
V  
PHP-ak erakusten hari diren datuak eguneratzen ditu erabiltzailearentzat

# Datu-baseetarako sarbidea

## Iruzkinen atala

Iruzkinak ikusten dira, nork egin dituen ere (data basean), berriak sartzeko aukera dago eta intranetaren diseinuan dago azalduta.  
![](img/52.png)

## Iruzkin kudeaketa

Iruzkinak egin, kendu eta editatu ere egin dezake, dena intranetaren diseinuan azalduta.
