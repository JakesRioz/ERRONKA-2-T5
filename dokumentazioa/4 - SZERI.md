# 4. Sareko zerbitzuak (SZERI)

## 4.1 DNS (IE1)

DNS rola EklipseWS-n dago (192.168.0.1), Active Directoryn integratuta. Horrela, eremuak domeinuarekin batera erreplikatzen dira, eta domeinuko ekipoek erregistroak modu seguruan eguneratu ditzakete (eguneratze dinamiko seguruak).

### 4.1.1 Eremu zuzena: EKLIPSE.eus

ADn integratutako eremu primarioa da.

| Izena | Mota | Datua | Zerbitzua |
|---|---|---|---|
| (erroa) | SOA / NS | eklipsews.eklipse.eus | DNS zerbitzaria |
| eklipsews | A | 192.168.0.1 | Domeinu-kontrolatzailea |
| glpi | A | 192.168.0.2 | GLPI |
| jitsi | A | 192.168.0.3 | Jitsi / CUPS |
| intranet | A | 192.168.0.4 | Intraneta |
| www | A | 192.168.1.2 | Web zerbitzaria (DMZ) |

![](img/102.jpg)

### 4.1.2 Alderantzizko eremuak

Bi alderantzizko eremu daude: `0.168.192.in-addr.arpa` zerbitzarien sarerako eta `1.168.192.in-addr.arpa` DMZrako. Haiei esker, IP bakoitzari dagokion izena lor daiteke (PTR erregistroak).

![](img/103.jpg)

### 4.1.3 Birbidaltzaile baldintzatuak

- **enjoy.lan → 10.2.85.232**: beste domeinuko izenak ebazteko. Konfiantza-harremanak eta DFSak horren beharra dute.
- **google.com → 8.8.8.8**: kanpoko izenak ebazteko.

![](img/104.jpg)

### 4.1.4 DNS pribatua eta publikoa

Barneko eremuan (EKLIPSE.eus, EklipseWS-n) barneko zerbitzu guztiak daude: domeinu-kontrolatzailea, GLPI, Jitsi, intraneta eta web zerbitzaria. Kanpotik, berriz, Internetetik ikusi behar diren izenak bakarrik argitaratzen dira (`www`), IP publikoarekin. Horrela barneko izenak (glpi, intranet...) ez dira inoiz kanpora agertzen (split DNS).

## 4.2 DHCP (IE2)

DHCP rola EklipseWS-n dago instalatuta eta baimenduta. Zerbitzariek IP finkoa dute, tartetik kanpo (.1etik .4ra), DHCParekin talka egin ez dezaten.

| Esparrua | Izena | Tartea | Aukerak |
|---|---|---|---|
| 192.168.0.0 | eklipse DHCP | 192.168.0.100 – 192.168.0.200 | 003 Router 192.168.0.254 · 006 DNS 192.168.0.1 |
| 192.168.2.0 | Bezeroak | Bezeroen sarea | 003 Router 192.168.2.254 · 006 DNS 192.168.0.1 · 015 EKLIPSE.eus |

Bi esparruak aktibo daude:

![](img/105.jpg)

192.168.0.0 esparruaren aukerak (atebidea eta DNSa) bezeroei automatikoki ematen zaizkie:

![](img/106.jpg)

`ekipsebez` ekipoak erreserba bat du (192.168.0.191), beti IP bera izateko:

![](img/107.jpg)

192.168.2.0 esparruak (Bezeroak) atebidea, DNS zerbitzaria eta domeinuaren izena ematen ditu:

![](img/108.jpg)

Esparru horretan bi bezerok dute IPa hartuta:

![](img/109.jpg)

Linux bezeroan (VM 103) ikusten da IPa DHCPtik jaso duela. `ip a` komandoak 192.168.2.100 helbidea *dynamic* gisa erakusten du, `ip r` komandoak 192.168.2.254 atebidea (*proto dhcp*), eta `nmcli` komandoak DHCP zerbitzaria (192.168.0.1), DNSa, domeinua (EKLIPSE.eus) eta 8 eguneko lagapena:

![](img/110.jpg)

## 4.3 Web zerbitzaria (IE3)

VM 100 makinan (Ubuntu, 192.168.1.2) XAMPP dago (`/opt/lampp`: Apache 2.4, MariaDB eta PHP 8.2), WordPressekin (`/opt/lampp/htdocs/wordpress`). Gauero 2:30etan WordPressen kopia egiten da cron bidez (`backup-wp.sh`).

### 4.3.1 Ziurtagiri propioa

`www.eklipse.eus` domeinurako ziurtagiri propioa sortu da OpenSSL-ekin. 2 urteko iraupena du (2028ra arte), RSA 2048 gakoa, eta SAN eremuan `www.eklipse.eus`, `eklipse.eus` eta 192.168.1.2 IPa ditu:

```
openssl req -x509 -nodes -newkey rsa:2048 -days 730 \
  -keyout /opt/lampp/etc/ssl.key/eklipse.key \
  -out /opt/lampp/etc/ssl.crt/eklipse.crt -config eklipse-ssl.cnf
```

`httpd-ssl.conf` fitxategian ziurtagiri berria eta zerbitzariaren izena jarri dira:

```
ServerName www.eklipse.eus:443
SSLCertificateFile "/opt/lampp/etc/ssl.crt/eklipse.crt"
SSLCertificateKeyFile "/opt/lampp/etc/ssl.key/eklipse.key"
```

### 4.3.2 Ostalari birtuala eta HTTPS birbideraketa

`httpd.conf`-en `httpd-vhosts.conf` aktibatu da, eta 80 atakako ostalari birtualak dena HTTPSra birbideratzen du:

```
<VirtualHost *:80>
    ServerName www.eklipse.eus
    ServerAlias eklipse.eus 192.168.1.2
    DocumentRoot "/opt/lampp/htdocs"
    Redirect permanent / https://www.eklipse.eus/
    ErrorLog "logs/eklipse-http-error_log"
    CustomLog "logs/eklipse-http-access_log" common
</VirtualHost>
```

WordPressen `siteurl` eta `home` aukerak `https://www.eklipse.eus/wordpress` helbidera aldatu dira, webgunea beti HTTPS bidez kargatzeko.

### 4.3.3 Probak

Konfigurazioa SSH bidez aplikatu da, script baten bidez. Amaieran egiaztatu da:
- `apachectl -t`: sintaxia zuzena (*Syntax OK*);
- HTTP eskaerak `301 Moved Permanently` itzultzen du HTTPSra;
- HTTPSak erantzuten du, eta zerbitzariak ziurtagiri berria ematen du (CN=www.eklipse.eus, 2028ra arte).

![](img/101.jpg)

Nabigatzailetik `http://192.168.1.2/wordpress/` irekitzean, `https://www.eklipse.eus/wordpress/` helbidera birbideratzen da. Ziurtagiria autosinatua denez, nabigatzaileak abisua erakusten du lehen aldian; domeinuko ekipoetan ziurtagiria GPO bidez "konfiantzazko erro-ziurtagiri" gisa banatuz gero, abisua desagertzen da.

## 4.4 Fitxategien transferentzia: SFTP (IE4)

FTParen ordez **SFTP** erabiltzen dugu, VM 109 makinan (OpenSSHren azpisistema). Trafiko guztia zifratuta doa 22 atakatik, eta autentifikazioa domeinuaren kontra egiten da. Horrela ez da zerbitzu gehigarririk behar, eta pasahitzak ez dira testu argian bidaltzen, FTPan gertatzen den bezala.

### 4.4.1 Konfigurazioa

Konfigurazioa `/etc/ssh/sshd_config.d/50-sftp.conf` fitxategian dago:

```
AllowGroups sudo sftp sftp?*
Match Group sftp?*
    ChrootDirectory /srv/sftp
    ForceCommand internal-sftp
    AllowTcpForwarding no
    X11Forwarding no
```

- `AllowGroups`: SSHz administratzaileak (sudo) eta sftp taldeak bakarrik sar daitezke.
- `sftp?*` taldeak `/srv/sftp` karpetan itxita geratzen dira (chroot). `internal-sftp`-rekin ez dute shell-ik, eta ezin dute tunelik edo X11 birbidalketarik egin.

![](img/111.jpg)

### 4.4.2 Taldeak, erabiltzaileak eta baimenak

Makina domeinuari lotuta dago, eta SFTPko taldeak ADko taldeak dira:
- `sftpeklipse@EKLIPSE.eus`
- `sftpenjoy@enjoy.lan`

Tokiko `sftp` erabiltzaileak (administratzailea) sudo taldean dago:

![](img/112.jpg)

`/srv/sftp` karpeta root-ena da eta 755 baimenak ditu, chroot-ak hala eskatzen duelako. `compartido` karpetak ACLak ditu, bi domeinuetako taldeentzat rwx baimenarekin. Lehenetsitako ACLek fitxategi berriek baimen horiek heredatzea bermatzen dute.

![](img/113.jpg)

### 4.4.3 Zerbitzua

`ssh.service` aktibo eta gaituta dago. Logean barne-saretik onartutako konexioak ikusten dira.

![](img/114.jpg)
