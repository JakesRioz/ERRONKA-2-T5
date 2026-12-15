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

![](img/65.jpg)

### 4.1.2 Alderantzizko eremuak

Bi alderantzizko eremu daude: `0.168.192.in-addr.arpa` zerbitzarien sarerako eta `1.168.192.in-addr.arpa` DMZrako. Haiei esker, IP bakoitzari dagokion izena lor daiteke (PTR erregistroak).

![](img/66.jpg)

> Zuzentzeko:
> - 192.168.0.2 helbideak bi PTR ditu: bata glpi-ra eta bestea `intranet.eklipse.lan`-era, eta domeinu hori ez da existitzen.
> - 192.168.0.3 helbidearen PTRa falta da (`jitsi.eklipse.eus`).
>
> Zuzendu ondoren, argazkia berriro atera behar da. `1.168.192` eremuaren argazkia ere falta da. **Argazkia falta da.**

### 4.1.3 Birbidaltzaile baldintzatuak

- **enjoy.lan → 10.2.85.232**: beste domeinuko izenak ebazteko. Konfiantza-harremanak eta DFSak horren beharra dute.

  ![](img/67.jpg)

- **google.com → 8.8.8.8**: argazkia falta da. **Argazkia falta da.**

### 4.1.4 DNS publikoa

Errubrikak eremu pribatuak eta publikoak eskatzen ditu. Eremu publikoan Internetetik ikusi behar diren izenak egongo lirateke, IP publikoekin: `www`, eta posta-zerbitzaria balego `mail` eta `MX` erregistroa. Eremu hori domeinuaren hornitzailean edo DMZko DNS batean egongo litzateke, eta barneko izenak (glpi, intranet...) ez lirateke inoiz agertuko. Ez dago eginda. **Argazkia falta da.**

### 4.1.5 Probak

`nslookup www.eklipse.eus` eta `nslookup 192.168.0.2` bezero batetik. **Argazkia falta da.**

## 4.2 DHCP (IE2)

DHCP rola EklipseWS-n dago instalatuta eta baimenduta. Zerbitzariek IP finkoa dute, tartetik kanpo (.1etik .4ra), DHCParekin talka egin ez dezaten.

| Esparrua | Izena | Tartea | Aukerak |
|---|---|---|---|
| 192.168.0.0 | eklipse DHCP | 192.168.0.100 – 192.168.0.200 | 003 Router 192.168.0.254 · 006 DNS 192.168.0.1 |
| 192.168.2.0 | Bezeroak | Bezeroen sarea | – |

Bi esparruak aktibo daude:

![](img/68.jpg)

Esparruaren aukerak (atebidea eta DNSa) bezeroei automatikoki ematen zaizkie:

![](img/69.jpg)

`ekipsebez` ekipoak erreserba bat du (192.168.0.191), beti IP bera izateko:

![](img/70.jpg)

Bezero baten `ipconfig /all` IPa DHCPtik jasota eta 192.168.2.0 esparruaren aukerak. **Argazkia falta da.**

## 4.3 Web zerbitzaria (IE3)

VM 100 makinan XAMPP dago (`/opt/lampp`: Apache, MariaDB eta PHP), WordPressekin. 80, 443 eta 3306 atakak irekita daude. Gauero 2:30etan WordPressen kopia egiten da cron bidez (`backup-wp.sh`).

**Egungo egoera:**
- Ez dago ostalari birtual propiorik: `httpd.conf`-en `httpd-vhosts.conf`-en `Include` lerroa iruzkinduta dago.
- HTTPSak XAMPPeko adibideko ziurtagiria erabiltzen du (CN=localhost), eta 2010ean iraungi zen.

**Egiteke dagoena:**
1. `Include etc/extra/httpd-vhosts.conf` aktibatu eta behar diren ostalari birtualak sortu: `www.eklipse.eus` (publikoa) eta `intranet.eklipse.eus` (pribatua).
2. Izen horietarako ziurtagiri propioa sortu (autosinatua edo EklipseWS-ko CAk sinatua) eta `httpd-ssl.conf`-en jarri.
3. HTTPtik HTTPSra birbideratu.
4. `apachectl -t` eta nabigatzailearekin egiaztatu.

Argazki guztiak falta dira (vhosts fitxategia, `https://www.eklipse.eus` giltzarrapoarekin, ziurtagiriaren xehetasunak eta birbideraketa). **Argazkia falta da.**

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

![](img/71.jpg)

### 4.4.2 Taldeak, erabiltzaileak eta baimenak

Makina domeinuari lotuta dago, eta SFTPko taldeak ADko taldeak dira:
- `sftpeklipse@EKLIPSE.eus`
- `sftpenjoy@enjoy.lan`

Tokiko `sftp` erabiltzaileak (administratzailea) sudo taldean dago:

![](img/72.jpg)

`/srv/sftp` karpeta root-ena da eta 755 baimenak ditu, chroot-ak hala eskatzen duelako. `compartido` karpetak ACLak ditu, bi domeinuetako taldeentzat rwx baimenarekin. Lehenetsitako ACLek fitxategi berriek baimen horiek heredatzea bermatzen dute.

![](img/73.jpg)

### 4.4.3 Zerbitzua

`ssh.service` aktibo eta gaituta dago. Logean barne-saretik onartutako konexioak ikusten dira.

![](img/74.jpg)

### 4.4.4 Proba

Bezero batetik domeinuko erabiltzaile batekin konektatzea (`sftp erabiltzailea@IP` edo FileZilla). Ikusi behar da:
- erabiltzailea `/` karpetan sartzen dela (hau da, `/srv/sftp`);
- `compartido` karpetan idatz dezakeela;
- ezin duela ssh bidez shell bat ireki.

**Argazkia falta da.**
