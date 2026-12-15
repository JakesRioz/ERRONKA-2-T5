# 1. Segurtasuna

## 1.1 Sare-diseinua

Sarea lau zatitan banatu dugu pfSensearen atzean: zerbitzariak (LAN), bezeroak (OPT1), DMZ (LAN1) eta VPNak. Horrela zerbait hackeatzen badute, kaltea zati horretan geratzen da.

Bezeroek zerbitzarien zerbitzu zehatzetara bakarrik iristen dira, eta DMZk ez du barneko sareetara sarbiderik.

![](img/01.jpg)

## 1.2 Suebakia (pfSense)

pfSense 2.7.0 erabili dugu suebaki gisa, Proxmoxeko 101 makinan. Librea da, sare guztien artean bideratzen du eta VPNa eta ziurtagiriak leku berean kudeatzen dira. Baimentzen ez dena blokeatuta geratzen da.

### 1.2.1 Aliasak

Arauak errazago irakurtzeko eta IP edo ataka bat leku bakarrean aldatzeko aliasak sortu ditugu (Firewall → Aliases). Zerbitzari baten IPa aldatzen bada, aliasa bakarrik aldatzen da eta arau guztiak eguneratuta geratzen dira.

| Izena | Balioak | Zertarako |
|---|---|---|
| SRV_WINSERV | 192.168.0.1 | Windows Server (DNS eta AD) |
| SRV_GLPI | 192.168.0.2 | GLPI zerbitzaria |
| SRV_JITSI_CUPS | 192.168.0.3 | Jitsi eta CUPS |
| srvdcs | 192.168.0.1, 10.2.85.232 | Domeinu-kontrolatzaileak |
| P_WEB | 80, 443 | HTTP eta HTTPS |
| P_WINSERV | 53, 88, 123, 135, 389, 445, 464, 636, 3268, 49152:65535 | DNS eta Active Directory |
| P_JITSI_CUPS | 443, 10000, 631 | Bideo-deiak eta inprimatzea |
| padsftp | 88, 123, 389, 464, 3268 | Kerberos, NTP, LDAP eta GC, SFTP zerbitzariarentzat |

### 1.2.2 Bezeroen arauak (OPT1)

pfSensek goitik behera aplikatzen ditu arauak eta lehenengo bat datorrena erabiltzen du. Horregatik baimenak lehenengo jarri ditugu eta blokeoak gero.

| # | Ekintza | Protokoloa | Helmuga | Atakak | Zergatik |
|---|---|---|---|---|---|
| 1 | Baimendu | TCP/UDP | SRV_WINSERV | P_WINSERV | DNSa eta ADa (saioa hasi, GPOak) |
| 2 | Baimendu | TCP | SRV_GLPI | P_WEB | GLPI |
| 3 | Baimendu | TCP/UDP | SRV_JITSI_CUPS | P_JITSI_CUPS | Bideo-deiak eta inprimatzea |
| 4 | Baimendu | TCP | LAN1 net | P_WEB | DMZko webgunea |
| 5 | Baimendu | TCP | 192.168.1.10 | 22 | DMZko SFTP zerbitzaria |
| 6 | Blokeatu | TCP | OPT1 address | P_WEB | Bezeroek ez dute pfSenseren panela ikusten |
| 7 | Blokeatu | Edozein | LAN net | Edozein | Zerbitzarien sarearen gainerakoa |
| 8 | Blokeatu | Edozein | LAN1 net | Edozein | DMZko gainerakoa |
| 9 | Baimendu | Edozein | Edozein | Edozein | Internetera irteteko; barneko sareak aurreko arauek blokeatzen dituzte |

### 1.2.3 DMZko arauak (LAN1)

DMZn WordPress (192.168.1.2) eta SFTP zerbitzaria (192.168.1.10) daude. Norbaitek hackeatzen baditu, ez dugu nahi handik barneko sareetara pasatzea.

| # | Ekintza | Iturburua | Helmuga | Atakak | Zergatik |
|---|---|---|---|---|---|
| 1 | Baimendu | 192.168.1.10 | 192.168.0.10 (NAS) | 445 | SFTP zerbitzariaren babes-kopia NASera |
| 2 | Baimendu | 192.168.1.2 | 192.168.0.10 (NAS) | 445 | WordPressen babes-kopia NASera |
| 3 | Baimendu | 192.168.1.10 | srvdcs | padsftp | SFTPko erabiltzaileak ADarekin autentifikatzeko |
| 4 | Baimendu | LAN1 net | LAN1 address | 53 | pfSenseren DNSa |
| 5 | Blokeatu | LAN1 net | LAN net | Edozein | DMZtik ez da zerbitzarien sarera pasatzen |
| 6 | Blokeatu | LAN1 net | OPT1 net | Edozein | DMZtik ez da bezeroen sarera pasatzen |
| 7 | Blokeatu | LAN1 net | 192.168.0.0 | Edozein | Barneko sareetara ezer ez |
| 8 | Baimendu | LAN1 net | Edozein | P_WEB | Internetera HTTP/HTTPS bakarrik (eguneraketak) |

Zerbitzarien sareak (LAN) irteera-araua irekita mantentzen du (LAN net → edozein), sare horretatik kudeatzen ditugulako beste makinak eta zerbitzariek (AD, GLPI) bezeroekin hitz egin behar dutelako (GPOak, inbentario-agentea). Sare horretan administratzaileek bakarrik dute saioa, eta trafikoa Suricatak eta pfSenseren logek ikusten dute.

### 1.2.4 WAN arauak eta NAT (Internetetik sartzen dena)

WAN interfazean pfSensek lehenetsiz dena blokeatzen du. VPNen atakak bakarrik daude irekita; ez dago web zerbitzaririk Internetera zabalduta. NAT arauak ISARDVPN interfazean daude: 22 ataka DMZko SFTP zerbitzarira (192.168.1.10) eta gainerakoa domeinu-kontrolatzailera (192.168.0.1).

| # | Ekintza | Protokoloa | Atakak | Zertarako |
|---|---|---|---|---|
| 1 | Blokeatu | Edozein | Edozein | Bogon sareak |
| 2 | Desaktibatuta | TCP | 80 | temporal webgui pc admin (192.168.71.205) |
| 3 | Baimendu | UDP | 51820 | WireGuard |
| 4 | Baimendu | UDP | 1194 | OpenVPN vpn admin |
| 5 | Baimendu | UDP | 1195 | OpenVPN vpn langileak |
| 6 | Baimendu | UDP | 1197 | OpenVPN vpn2 adminak (10.0.2.0/24) |
| 7 | Baimendu | UDP | 1196 | OpenVPN vpn1 langileak (10.0.1.0/24) |

"temporal webgui pc admin" araua (WANetik pfSenseren panelera sartzeko) desaktibatu dugu, ez genuelako erabiltzen. Panela LANetik edo admin VPNtik bakarrik kudeatzen da. pfSenseren WAN IPa pribatua denez (192.168.71.138), WANean "Block private networks" kenduta dago; bestela ikastetxeko saretik ezin litzateke VPNra konektatu.

### 1.2.5 OpenVPN interfazeko arauak (rolen araberako sarbidea)

VPN bakoitzak bere tunel-sarea duenez (10.0.1.0/24 langileak, 10.0.2.0/24 adminak), iturburuaren arabera iragazten dugu. vpn1eko langileek DMZa eta DNSa bakarrik ikusten dituzte; vpn2ko adminek hiru sareak.

| # | Iturburua | Helmuga | Atakak | Zertarako |
|---|---|---|---|---|
| 1 | 10.8.0.0/24 | Edozein | Edozein | vpn admin: sarbide osoa |
| 2 | 10.8.1.0/24 | LAN net | Edozein | vpn langileak: zerbitzarien sarea |
| 3 | 10.0.1.0/24 | LAN1 net | Edozein | vpn1 langileak: DMZ |
| 4 | 10.0.2.0/24 | LAN1 net | Edozein | vpn2 adminak: DMZ |
| 5 | 10.0.2.0/24 | LAN net | Edozein | vpn2 adminak: zerbitzarien sarea |
| 6 | 10.0.2.0/24 | OPT1 net | Edozein | vpn2 adminak: bezeroen sarea |
| 7 | 10.0.1.0/24 | 192.168.0.1 | 53 | vpn1 langileak: DNSa |

### 1.2.6 Suebakiaren egiaztapena

Arauak ondo zeudela ikusteko bezero batetik (192.168.2.101) GLPI ireki genuen eta kargatu zen, baina ssh 192.168.0.2 ez zen iristen. WordPress makinatik ping 192.168.0.1 egin genuen eta ez zuen erantzunik eman. Blokeo guztiak pfSenseren logean ageri ziren (Status → System Logs → Firewall), dagokion arauarekin.

![](img/02.png)

![](img/03.png)

![](img/04.png)

## 1.3 VPN sarbidea (OpenVPN)

Bi VPN berri sortu ditugu pfSensen: bata langileentzat eta bestea administratzaileentzat. Lehendik zeuden bi VPNak (1194 eta 1195, konfiantza-harremanerako) ez ditugu ukitu.

| VPNa | Ataka | Tunela | Zer sare ikus ditzake | CA |
|---|---|---|---|---|
| vpn1 langileak | UDP 1196 | 10.0.1.0/24 | 192.168.0.0/24 (DNS, GLPI, intraneta, Jitsi/CUPS bakarrik) | cavpnusers |
| vpn2 adminak | UDP 1197 | 10.0.2.0/24 | 192.168.0.0/24, 192.168.1.0/24, 192.168.2.0/24 | cavpnadmins |

### 1.3.1 Zergatik horrela

- OpenVPN pfSensen bertan jarri dugu, eta horrela VPNtik datorren trafiko guztiak suebakiaren arauak pasatzen ditu. Bezeroa doakoa da Windows, Mac, Android eta iOSerako. WireGuard ISARDVPNrako genuen jada, eta IPsec konplexuagoa da kanpoko bezeroentzat.
- Bi VPN egin ditugu, bakoitza bere CArekin. Rol bakoitzak bere tunel-sarea du eta arauak jatorriaren arabera jar daitezke. Langile baten ziurtagiriak ez du balio adminen VPNan.
- Konektatzeko ziurtagiria eta ADko erabiltzailea eta pasahitza behar dira.
- AES-256-GCM, SHA256 eta DH 2048 erabiltzen ditu.
- tun modua erabili dugu, mugikorretan dabilelako eta LANeko broadcast-ak ez direlako VPNtik pasatzen.
- Erabiltzaile bakoitzak IP finkoa du, eta horrela logetan nor den ikusten da (adibidez zengotita.eneko = 10.0.2.11).
### 1.3.2 Autentifikazioa Active Directoryren kontra

Erabiltzaileak ez ditugu pfSensen bikoiztu: bi VPNek LDAP bidez galdetzen diote ADari (EKLIPSE.eus, 192.168.0.1:389). VPN bakoitzak OU bat begiratzen du: adminek Sistemak_IT → Erabiltzaileak, langileek Atoietako_Operazioak eta Kudeaketa_Korporatiboa.

### 1.3.3 Proba

![](img/05.png)

## 1.4 HTTPS

Bezeroetatik GLPI ez zen kargatzen. pfSensen trafikoa harrapatuta ikusi genuen DNSa eta suebakia ondo zebiltzala, baina nabigatzaileak 443 atakan sartzen zela eta zerbitzariak 80an bakarrik entzuten zuela; horregatik ukatzen zuen konexioa (RST paketeak, 192.168.2.101 → 192.168.0.2:443).

| Elementua | Balioa |
|---|---|
| Zerbitzaria | GLPI, 192.168.0.2, glpi.eklipse.eus (eta 192.168.0.4, intranet.eklipse.eus) |
| Aldaketa | Apacheren ssl modulua aktibatu eta glpi-ssl gune berria 443 atakan |
| Ziurtagiria | Sistemaren autofirmatua (ssl-cert-snakeoil); lehen aldian nabigatzaileak abisua ematen du |
| Egiaztatuta | 80 eta 443 atakak entzuten; https://glpi.eklipse.eus HTTP 200 |

### 1.4.1 Enpresaren CA eta ziurtagiriak

Autofirmatutako ziurtagiriaren ordez, enpresaren CA bat sortu dugu (Eklipse Root CA) eta harekin sinatu ditugu web zerbitzari guztien ziurtagiriak. CA hori ordenagailuetan konfiantzazkotzat jartzen denean, nabigatzaileak ez du abisurik ematen. Hori da autofirmatuaren (7) eta CA batek sinatutakoaren (10) arteko aldea rubrikan.

| Ziurtagiria | Izena (CN eta SAN) | IP | Iraupena |
|---|---|---|---|
| Eklipse Root CA | Eklipse Root CA (RSA 4096) | - | 2036-12-08 arte |
| GLPI | glpi.eklipse.eus | 192.168.0.2 | 2029-03-15 arte |
| Intraneta | intranet.eklipse.eus | 192.168.0.4 | 2029-03-15 arte |
| WordPress | eklipse.eus, www.eklipse.eus, wp.eklipse.eus | 192.168.1.2 | 2029-03-15 arte |
| Jitsi | jitsi.eklipse.eus | 192.168.0.3 | 2029-03-15 arte |
| pfSense (web kudeaketa) | pfsense.eklipse.eus | .0.254, .1.254, .2.254, .71.138 | 2029-03-15 arte |

Nola egin dugun:

- CA sortu OpenSSLrekin: RSA 4096 gakoa, 10 urte, CA:TRUE eta keyCertSign erabilerarekin.
- Zerbitzari bakoitzarentzat RSA 2048 gakoa eta eskaera (CSR) sortu, eta CArekin sinatu: serverAuth erabilera eta Subject Alternative Name izenarekin eta IParekin.
- openssl verify bidez egiaztatu ziurtagiriak CArekin bat datozela (OK).
- instalatu.sh script bat prestatu: Apache edo nginx detektatzen du, konfigurazioaren babeskopia egiten du, ziurtagiria jartzen du, HTTP → HTTPS birbideratzea gehitzen du eta, konfigurazioak huts egiten badu, babeskopia berreskuratzen du.
- Scripta Apache proba-zerbitzari batean probatu (Verify return code: 0 (ok), HTTP 301 HTTPSra).

CAren gako pribatua ez dago zerbitzarietan; leku seguru batean gordeta dago.

![](img/06.png)

#### GLPI zerbitzarian instalatzea

Fitxategiak MobaXtermen SFTP bidez kopiatu genituen GLPIko /tmp/zt karpetara eta bash /tmp/zt/instalatu.sh glpi exekutatu genuen. Scriptak glpi-ssl.conf gunea aldatu zuen, Apacheren konfigurazioa egiaztatu zuen (Syntax OK) eta zerbitzua birkargatu zuen. Zerbitzariak CN=glpi.eklipse.eus ziurtagiria aurkezten du, Eklipse Root CAk sinatua (Verify return code: 0 (ok)).

![](img/07.png)

CA instalatuta ez duen ordenagailu batean nabigatzaileak abisua ematen du; CA GPO bidez banatzean desagertzen da.

#### pfSense web kudeaketa HTTPS

pfSenseren web kudeaketa HTTP hutsean zegoen (80 ataka). HTTPSra pasatu dugu enpresaren CArekin, eta pfSensen gako pribatua ez da sarean ibili: pfSensek berak sortu du gakoa eta eskaera (CSR), eta guk CArekin sinatu dugu.

- **System → Cert. Manager → CAs → Add**: Eklipse Root CA inportatu, ziurtagiria bakarrik (gako pribaturik gabe), eta Trust Store-n gehitu.
- **Certificates → Add/Sign → Create a Certificate Signing Request**: pfsense-webgui, RSA 2048, SHA256, CN=pfsense.eklipse.eus, Server Certificate.
- CSRa CArekin sinatu (825 egun, serverAuth, SAN: pfsense.eklipse.eus eta 192.168.0.254, 192.168.1.254, 192.168.2.254, 192.168.71.138) eta pfSensen itsatsi (Update CSR).
- **System → Advanced → Admin Access**: Protocol HTTPS (SSL/TLS), ziurtagiria pfsense-webgui, 443 ataka. 80 atakako birbideratzea mantendu da (HTTP → HTTPS).

Orain helbidea https://192.168.0.254 da.

![](img/08.jpg)

![](img/09.jpg)

![](img/10.jpg)

![](img/11.jpg)

![](img/12.jpg)

![](img/13.jpg)

GLPI eta pfSense CArekin sinatutako ziurtagiriekin daude. WordPress, Jitsi eta intranetean instalatu.sh script bera erabiltzen da, eta CA GPO bidez banatzen da ordenagailu guztietara (Trusted Root Certification Authorities).

## 1.5 IDS (Suricata)

Suricata 7.0.10 NIDS gisa instalatu dugu Proxmox nodoan (192.168.71.160), DMZko zubian (vmbr3) entzuten. pfSensek ez du ikusten DMZko makinen arteko trafikoa (Kali eta honeypota sare berean daude), eta zubian entzunda DMZko trafiko guztia ikusten du.

| Elementua | Balioa |
|---|---|
| Softwarea | Suricata 7.0.10 (IDS modua, alertak bakarrik) |
| Non | Proxmox nodoa, af-packet vmbr3 zubian (DMZ, 192.168.1.0/24) |
| HOME_NET | 192.168.0.0/24, 192.168.1.0/24, 192.168.2.0/24, 10.0.1.0/24, 10.0.2.0/24 |
| Arauak | Emerging Threats Open (53.717 arau) + 3 arau lokal |
| Logak | /var/log/suricata/fast.log eta eve.json |
| Abiaraztea | systemctl enable suricata |

### 1.5.1 Zergatik Suricata eta zergatik hor

Snort eta Zeek ere begiratu genituen. Snorten arau onenak ordainpekoak dira edo hilabete beranduago iristen dira, eta Zeek sarea aztertzeko ona da baina ez da sinaduretan oinarritutako IDS bat. Suricata librea da, ET Open arauak doan ditu eta logak JSONen ateratzen ditu, beraz hori aukeratu genuen. pfSenseko Suricata paketea ere bazegoen, baina pfSensek ez du DMZ barruko trafikoa ikusten (Kali eta honeypota sare berean daude), eta horregatik Proxmoxen vmbr3 zubian jarri genuen, han DMZko trafiko guztia pasatzen baita. IDS moduan utzi dugu, ez IPS: alerta faltsu batek ez du webgunea moztuko.

Arau lokalak (/etc/suricata/rules/local.rules):

- 9000001: honeypotera (192.168.1.50) 22 edo 23 atakara doan konexio-saiakera.
- 9000002: barne-sarera doan ICMP ping-a.
- 9000003: ataka-eskaneoa (iturburu batek 10 segundotan 30 SYN baino gehiago).

Hasieran "truncated packet" alerta faltsu asko agertu ziren (virtio eta GRO). snaplen 65535 jarri eta DMZko ataketan GRO/LRO desaktibatuta konpondu genuen.

Funtzionamendu-proba: honeypotetik WordPressera HTTP eskaera bat egin eta Suricatak 192.168.1.50 → 192.168.1.2:80 fluxua erregistratu zuen.

![](img/14.png)

### 1.5.2 Proba

![](img/15.png)

## 1.6 Honeypota

Honeypota erasotzaileak engainatzeko jartzen den zerbitzari faltsua da: benetakoa dirudi, baina ez du ezer baliotsurik, eta bertan sartzen den guztia erregistratzen da. Gure kasuan Cowrie aukeratu dugu, SSH eta Telnet zerbitzari faltsu bat.

| Erabakia | Aukera | Zergatik |
|---|---|---|
| Softwarea | Cowrie | Librea eta ezaguna. SSH/Telnet saioak simulatzen ditu eta erasotzaileak idazten dituen komandoak eta deskargatzen dituen fitxategiak gordetzen ditu |
| Kokapena | DMZ (vmbr3), 192.168.1.50 | Kanpotik ikusten den sarean dago, WordPressekin batera. Suebakiak DMZtik barrura ez du ezer uzten, beraz hackeatzen badute ere ezin dute LANera salto egin |
| Makina | LXC edukiontzia 111 (honeypot), Ubuntu 24.04, 1 CPU, 512 MB, 8 GB | Gutxi kontsumitzen du eta ez du lan-makinekin ezer partekatzen |
| Itxura | srv-fitxategiak izena | Fitxategi-zerbitzari bat dirudi, erakargarria erasotzaile batentzat |
| Atakak | 22 (SSH) eta 23 (Telnet) | Eraso automatikoenak atakak hauetara doaz |
| Kudeaketa | Proxmoxetik (pct enter 111) | 22 ataka Cowrierentzat geratzen da; edukiontzia Proxmoxetik bakarrik kudeatuko da |

Beste aukera batzuk ere begiratu genituen. T-Pot oso osoa da baina 8 GB RAM baino gehiago behar ditu, Dionaea ia ez dute mantentzen eta OpenCanaryk alerta bat ematen du baina ez du saiorik simulatzen. Cowriek 512 MBrekin funtzionatzen du eta erasotzaileak idazten duen guztia gordetzen du, eta Interneteko eraso gehienak SSH eta Telnet atakatara doazenez, hori zen guretzat egokiena.

Honeypota bera arrisku bihur ez dadin, edukiontzia pribilegiorik gabea da, Cowrie ez da root moduan exekutatzen, benetako SSHa itzalita dago eta suebakiak ez dio barne-sareetara irteten uzten (DMZko 5.-7. arauak).

### 1.6.1 Zer egin dugun

- Proxmoxen Ubuntu 24.04 txantiloitik 111 edukiontzia sortu dugu, vmbr3 zubian (DMZ), pribilegiorik gabea (unprivileged), eta abioan pizteko.
- DMZn DHCPrik ez dagoenez, IP finkoa jarri diogu: 192.168.1.50/24, atebidea eta DNSa 192.168.1.254 (pfSense).
- Internetera irten daitekeela egiaztatu dugu (apt-get update, ondo).

![](img/16.jpg)

![](img/17.jpg)

- Edukiontzian script bat exekutatu dugu: beharrezko paketeak (git, python3-venv, authbind…) instalatu, edukiontziaren benetako SSHa itzali, cowrie erabiltzailea sortu eta Cowrie GitHubetik deskargatu Python ingurune birtual batean.
- Cowrie ez da root moduan exekutatzen. 22 eta 23 atakak (1024tik beherakoak) erabiltzeko authbind erabili dugu, cowrie erabiltzaileari bakarrik baimena emanez.
- etc/cowrie.cfg fitxategian ostalari-izena (srv-fitxategiak) eta SSH eta Telnet atakak jarri ditugu.
- cowrie.service systemd zerbitzua sortu dugu, makina pizten denean bera ere abiarazteko eta erortzen bada berriz pizteko.

![](img/18.jpg)

![](img/19.jpg)

## 1.7 Kontingentzia plana

### 1.7.1 Sarrera eta helburuak

Plan honetan zerbait erortzen bada zer egin azaltzen dugu, sarea, domeinua, intraneta eta datuak ahalik eta lasterren berreskuratzeko eta ahalik eta datu gutxien galtzeko.

- Planak Proxmox klusterra (bi nodo), pfSense, zerbitzariak (Windows Server, GLPI, WordPress, SFTP, Jitsi/CUPS), bezeroen ordenagailuak eta OpenMediaVault NASa hartzen ditu.
- Zerbitzu kritikoak 4 ordutan berreskuratu nahi ditugu (RTO), eta gehienez egun bateko datuak gal daitezke (RPO 24 ordu), kopia egunero egiten delako.
- Arriskuak MAGERIT metodologiarekin aztertzen ditugu, CCN-CERTen PILAR tresnarekin.
### 1.7.2 Enpresaren deskribapena

Uni Center (Eklipse) bere zerbitzu informatiko guztiak etxean birtualizatuta dituen enpresa da: Proxmox kluster batean exekutatzen dira, pfSense suebakiak lau sare-segmentutan banatuta. Langileek intranetaren, GLPIren eta domeinuaren bidez lan egiten dute, eta kanpora WordPress webgunea eta SFTP zerbitzua eskaintzen dira.

| Sarea | Proxmox bridge | Helbideak | Zer dago |
|---|---|---|---|
| WAN | vmbr0 | 192.168.71.0/24 | pfSense WAN eta Proxmox nodoak (.160, .225) |
| LAN (zerbitzariak) | vmbr1 | 192.168.0.0/24 | Windows Server (DC, DNS), GLPI, EklipseWS intraneta, Jitsi-CUPS, Ubuntu edukiontzia, NASa (.10) |
| Bezeroak | vmbr2 | 192.168.2.0/24 | Windows 11 eta Linux bezeroak |
| DMZ | vmbr3 | 192.168.1.0/24 | WordPress, SFTP zerbitzaria, honeypota |
| VPN erabiltzaileak | OpenVPN | 10.0.1.0/24 | DMZra eta DNSra soilik |
| VPN administratzaileak | OpenVPN | 10.0.2.0/24 | LAN, DMZ eta bezeroen sarera |

Segmentazio-arauak: bezeroek ezin dute zerbitzarien sarean sartu, zerbitzuetara baizik; DMZak ez du beste sareetara sarbiderik; DNSa LANeko Windows Serverra da.

Uni Center diskoteka bat da eta bi egoitza ditu, bata Bilbon eta bestea Donostian. Bulegoa Bilbon dago, eta bertan 15 bat langilek egiten dute lan.

### 1.7.3 Aktiboen azterketa (PILAR / MAGERIT)

Aktibo kritikoenak pfSense, Windows Server (DC) eta NASa dira: horietako bat erortzen bada, enpresa osoak galtzen du sarbidea, autentifikazioa edo babes-kopiak. Balorazioa MAGERITen 0-10 eskalan egin da bost dimentsiotan: Erabilgarritasuna (D), Osotasuna (I), Konfidentzialtasuna (C), Benetakotasuna (A) eta Trazabilitatea (T).

| Aktiboa | Mota (MAGERIT) | D | I | C | A | T |
|---|---|---|---|---|---|---|
| pfSense suebakia eta VPNa | [COM] Komunikazioak | 10 | 9 | 8 | 9 | 8 |
| Windows Server (AD, DNS, DFS) | [SW] / [HW] Zerbitzaria | 10 | 9 | 9 | 10 | 8 |
| Proxmox klusterra (2 nodo) | [HW] Hardwarea | 10 | 8 | 7 | 7 | 6 |
| NAS OMV, RAID 5 (babes-kopiak) | [HW] Biltegiratzea | 8 | 10 | 9 | 7 | 7 |
| GLPI (inbentarioa, txartelak) | [SW] Aplikazioa | 6 | 8 | 7 | 7 | 7 |
| EklipseWS intraneta + MySQL | [SW] / [D] Datuak | 7 | 8 | 8 | 8 | 7 |
| WordPress webgunea (DMZ) | [S] Zerbitzu publikoa | 6 | 8 | 4 | 6 | 5 |
| SFTP zerbitzaria (DMZ) | [S] Zerbitzu publikoa | 7 | 8 | 9 | 8 | 8 |
| Jitsi eta CUPS | [S] Zerbitzu barnekoa | 5 | 5 | 6 | 5 | 4 |
| Bezero-ekipoak (W11, Linux) | [HW] Lanpostuak | 5 | 6 | 7 | 6 | 5 |
| Langileen eta bezeroen datu pertsonalak | [D] Datuak | 6 | 9 | 10 | 8 | 9 |
| Administratzaileak (pertsonala) | [P] Pertsonak | 8 | 7 | 8 | 7 | 6 |

Balio hauek PILARen sartzen dira, eta tresnak kalkulatzen duen arrisku metatua hurrengo atalekin alderatzen da.

#### PILAR tresna

Arrisku-analisia PILAR tresnarekin egingo dugu (CCN-CERT, MAGERIT v3). Goiko aktiboak geruzaka sartuko ditugu (datuak, zerbitzuak, aplikazioak, ekipoak, komunikazioak eta pertsonak), taulako balioekin eta mendekotasunekin (GLPI Proxmoxen dago, eta Proxmoxen kopiak NASean). PILARek mehatxuak aktibo motaren arabera esleitzen ditu, eta ezarrita ditugun babesgarriak (suebakia, VPNa, IDSa, kopiak, RAIDa, HTTPS) markatuta arrisku potentziala eta egungoa alderatu ahal izango ditugu.

### 1.7.4 Mehatxuak eta arrisku-analisia

Hiru arrisku daude maila altuan: ransomwarea (C), Proxmox nodo baten erorketa (A) eta RAIDeko disko-akatsa (B). B agertokia une honetan gertatzen ari da: RAID 5a degradatuta dago (3 diskotik 2rekin), eta beste disko bat hondatzen bada datu guztiak galtzen dira.

![](img/20.png)

Arrisku altuko agertokiek babesgarri bat baino gehiago dute: HA eta Ceph (A), ordezko diskoa eta eguneroko kopia (B), eta Suricata, segmentazioa eta kopia isolatuak (C).

### 1.7.5 Arrisku-kasuak eta erantzun-planak

Zazpi agertoki definitu dira; bakoitzak hiru urrats ditu eta arduradun bakarra.

| Agertokia | Abiarazlea | 1. Berehalako erreakzioa (0-15 min) | 2. Kontrola eta arintzea (15 min-2 h) | 3. Berrezartzea | Arduraduna |
|---|---|---|---|---|---|
| A. Proxmox nodo baten erorketa | Nodoa ez dago eskuragarri klusterrean, edo hardware-akatsa | Klusterraren egoera egiaztatu (pvecm status) | Makina kritikoak beste nodoan abiarazi (HA, Ceph) | Nodoa konpondu, klusterrera itzuli eta HA egiaztatu | Sistema-administratzailea |
| B. Disko-akatsa NASeko RAID 5ean | OMVk RAIDa degradatuta erakusten du | Kopia berririk ez egin RAIDa egonkortu arte | Disko berria jarri eta RAIDera gehitu (mdadm -add) | Berreraikuntza amaitu eta SMART egiaztatu | Sistema-administratzailea |
| C. Ransomwarea edo malwarea | Fitxategi zifratuak, IDS alertak, antibirusa | Kaltetutako ekipoa saretik isolatu | Hedapena aztertu (Suricata, logak), kredentzialak aldatu | NASeko azken kopia garbitik berreskuratu | Segurtasun-arduraduna |
| D. pfSense suebakiaren erorketa | Sarerik ez, VPNa ez dabil | Kontsolatik egiaztatu, VM berrabiarazi | Azken konfigurazio-kopia (config.xml) berrezarri | Arauak eta VPNak probatu | Sare-administratzailea |
| E. DMZko zerbitzari baten intrusioa | Suricata edo honeypot alerta | DMZko zerbitzaria isolatu (suebaki-araua) | Logak gorde, ahultasuna adabakitu | Zerbitzaria kopia garbitik berreraiki | Segurtasun-arduraduna |
| F. Datuak ezabatzea edo hondatzea | Erabiltzaile baten akatsa, aplikazio-errorea | Idazketak gelditu kaltetutako zerbitzuan | Proxmox babes-kopia NAStik hautatu | VM edo fitxategiak berreskuratu eta egiaztatu | Sistema-administratzailea |
| G. Elektrizitate-etena | Argindarra joan da | SAIak ekipoak elikatzen ditu | Itzalaldi kontrolatua 10 minutu baino gehiago bada | Ordena honetan piztu: NAS, Proxmox, pfSense, DC, gainerakoak | Sistema-administratzailea |

### 1.7.6 Beharrezko baliabideen matrizea

| Baliabidea | Mota | Agertokiak | Funtzioa |
|---|---|---|---|
| Proxmox klusterra + Ceph (HA) | Birtualizazioa | A, F | Nodo bat erortzean makinak beste nodoan abiarazten ditu |
| NAS OMV, RAID 5 + Proxmox eguneroko babes-kopia | Biltegiratzea | B, C, E, F | Diskoen akatsa jasaten du eta makinak berreskuratzeko kopiak gordetzen ditu |
| Ordezko diskoa (500 GB) | Hardwarea | B | RAIDa berehala berreraikitzeko |
| pfSense + config.xml kopia | Sarea / segurtasuna | C, D, E | Segmentazioa, VPNa eta konfigurazioa minutu gutxitan berrezartzeko |
| Suricata IDS + honeypota | Segurtasuna | C, E | Erasoak goiz detektatzeko |
| SAI/UPS (1,5 kVA) | Energia | G | Etenaldian itzalaldi kontrolatua egiteko denbora ematen du |
| Kontsola fisikoa / KVM | Hardwarea | A, D | Sarerik gabe zerbitzariak kudeatzeko |
| Sistema-administratzailea (guardian) | Pertsonala | A, B, D, F, G | Azpiegituraren berreskuratzea |
| Segurtasun-arduraduna | Pertsonala | C, E | Gorabeheren analisia eta erantzuna |

### 1.7.7 Segurtasun-politikak

**Pasahitzak.** Gutxienez 12 karaktere, letra larri eta xehe bat, zenbaki bat eta sinbolo bat. Ez da pasahitzik errepikatzen sistemen artean, eta 180 egunean behin aldatzen dira. Administratzaileen kontuek bi faktoreko autentifikazioa dute (VPNa, Proxmox). Pasahitzak ez dira inoiz dokumentuetan idazten: pasahitz-kudeatzaile batean gordetzen dira.

**Sarbide fisikoa eta ingurunea.** Zerbitzariak eta NASa gela itxi eta klimatizatu batean daude, goiko solairuan eta lurretik altxatuta, ur-ihesetatik babesteko. Gelan sartzeko langile bakoitzak bere kodea du, eta sarrerak erregistratzen dira.

**Babes-kopiak (3-2-1 araua).** Proxmoxek makina guztien kopia egiten du egunero NASera (NFS, nas-copias), snapshot moduan eta zstd konpresioarekin. NASak RAID 5 erabiltzen du. Asteko kopia bat sistematik kanpo gordetzen da. Hilean behin berreskuratze-proba bat egiten da.

**Eguneraketak.** Sistemak astean behin eguneratzen dira, mantentze-leiho batean; pfSense eta Proxmox eguneratu aurretik haien konfigurazioaren kopia egiten da.

### 1.7.8 Aurrekontua

Inbertsioa (CAPEX) 2.300-3.950 € artekoa da, eta hileko kostua (OPEX) 230-470 €. Software guztia librea da (Proxmox, pfSense, Suricata, OpenMediaVault, Cowrie), beraz lizentziek ez dute kosturik.

| Kontzeptua | Kategoria | Deskribapena | Kostua (€) |
|---|---|---|---|
| Hirugarren Proxmox nodoa edo QDevice-a | CAPEX | Klusterraren kuoruma bermatzeko (bi nodorekin, bat erortzean klusterra blokeatzen da) | 600-1.200 |
| Ordezko diskoak NASerako (2) | CAPEX | RAID 5a berehala berreraikitzeko | 120-200 |
| SAI/UPS 1,5 kVA | CAPEX | Rack-a etenen eta tentsio-jaitsieren aurrean babesteko | 400-700 |
| Kanpoko babes-kopiarako diskoa edo bigarren NASa | CAPEX | 3-2-1 arauaren kanpoko kopia | 300-650 |
| Sare-txartelak (Ceph eta corosync sare dedikatuak) | CAPEX | Trafikoa bereizteko | 80-200 |
| Lan-ordua: ezarpena eta dokumentazioa | CAPEX | 40 ordu | 800-1.000 |
| Kanpoko hodeiko biltegia | OPEX | Kopia zifratua kanpoan (1 TB) | 10-30 / hilabete |
| Guardiako teknikaria | OPEX | Urruneko eta aurrez aurreko laguntza | 200-400 / hilabete |
| Ordezko linea (5G SIM) | OPEX | ISParen erorketan | 20-40 / hilabete |

### 1.7.9 Proba, mantentze eta eguneratze plana

Plana urtean behin berrikusten da, eta azpiegituran aldaketa handi bat dagoen bakoitzean.

| Proba | Maiztasuna | Nola egiaztatzen den | Arduraduna |
|---|---|---|---|
| Babes-kopia baten berreskuratzea | Hilean behin | VM bat NAStik berreskuratu eta abiarazi | Sistema-administratzailea |
| HA proba (nodo bat itzali) | Hiru hilean behin | Makinak beste nodoan martxan jarraitzen dute | Sistema-administratzailea |
| RAIDaren egoera eta SMART | Astean behin | OMVko txostena | Sistema-administratzailea |
| Suricata eta honeypot alertak | Egunero | Alerten berrikuspena | Segurtasun-arduraduna |
| pfSense konfigurazio-kopia | Aldaketa bakoitzean | config.xml NASean gordeta | Sare-administratzailea |
| Simulakroa (C eta E agertokiak) | Urtean behin | Erantzun-denbora RTOren barruan | Segurtasun-arduraduna |

## 1.8 Datuak Babesteko Lege Organikoaren (DBLO) plana

### 1.8.1 Aplikatu beharreko legeak

Uni Centerrek datu pertsonalak tratatzen dituenez, Europako RGPDa eta Espainiako LOPDGDD bete behar ditu; webgunea eta intraneta dituenez, LSSI ere bai.

| Araua | Zer arautzen du | Uni Centerri nola eragiten dio |
|---|---|---|
| (EB) 2016/679 Erregelamendua (RGPD) | Datu pertsonalen tratamendua Europan | Tratamendu-jardueren erregistroa, segurtasun-neurriak, eskubideak, urraketen jakinarazpena 72 orduan |
| 3/2018 Lege Organikoa (LOPDGDD) | RGPDaren egokitzapena eta eskubide digitalak | Langileen deskonexio digitala, bideozaintza, langileen gailuen erabilera |
| 34/2002 Legea (LSSI-CE) | Informazio-gizarteko zerbitzuak | WordPress webguneko lege-oharra, cookieak, pribatutasun-politika |
| 16/2023 Legea, Datuak Babesteko Euskal Autoritatearena | Euskadiko sektore publikoko tratamenduak eta Euskal Autoritatea | Euskal sektore publikoarekin lan egiten bada aplikatzen da (ikus azken atala) |
| Segurtasun Eskema Nazionala (ENS, 311/2022 ED) | Sektore publikoko sistemen segurtasuna | Administrazio publikoarentzako zerbitzuak ematen badira |

Iturriak: 16/2023 Legea, BOE, BOPV.

### 1.8.2 Gordetako datu-motak eta tratamendu-jarduerak

Bost tratamendu-jarduera daude; arriskutsuena langileen datuena da, osasun-datuak (bajak) eta banku-datuak barne hartzen dituelako.

| Tratamendua | Datu-motak | Interesdunak | Oinarri juridikoa | Non | Gordetze-epea |
|---|---|---|---|---|---|
| Langileen kudeaketa | Identifikazioa, kontaktua, NAN, banku-kontua, nomina, bajak (osasuna) | Langileak | Kontratua eta lege-betebeharra (6.1.b eta c) | Windows Server (DFS), NAS | Harreman laborala + 4 urte |
| Erabiltzaile-kontuak (AD, intraneta, GLPI) | Izena, erabiltzailea, posta, IP, saio-logak | Langileak | Kontratua (6.1.b) | Windows Server, EklipseWS MySQL, GLPI | Kontua aktibo dagoen bitartean + 1 urte |
| Bezeroak eta hornitzaileak | Izena, IFZ, kontaktua, fakturak | Bezeroak, hornitzaileak | Kontratua eta lege-betebeharra | DFS, NAS | 6 urte (Merkataritza Kodea) |
| Webgunea eta SFTP | Formularioetako datuak, IP, cookieak, SFTP kontuak | Webguneko erabiltzaileak, bezeroak | Baimena (6.1.a) eta kontratua | WordPress eta SFTP (DMZ) | 1 urte |
| Segurtasun-logak (pfSense, Suricata, honeypot) | IP helbideak, konexio-orduak | Langileak, erasotzaileak | Interes legitimoa (6.1.f) | pfSense, NAS | 1 urte |

Kategoria berezietako datuak (osasuna, 9. art.) langileen bajetan soilik daude, eta giza baliabideek bakarrik ikus ditzakete.

### 1.8.3 Babes-maila eta segurtasun-neurriak

Osasun-datuak daudenez, langileen tratamenduari babes-maila **altua** ematen zaio; gainerakoei **ertaina**. Neurriak RGPDaren 32. artikuluan eta ENSan oinarritzen dira.

| Neurria | Mota | Nola aplikatzen den Uni Centerren |
|---|---|---|
| Sare-segmentazioa | Teknikoa | pfSensek LAN, bezeroak eta DMZ bereizten ditu; datuak LANean soilik |
| Sarbide-kontrola | Teknikoa | ADko taldeak eta DFS baimenak; GLPI eta intranetean rolak; pasahitz-politika (12 karaktere) |
| Zifratzea garraioan | Teknikoa | HTTPS (enpresaren CAk sinatutako ziurtagiriak), SFTP, OpenVPN |
| Urruneko sarbidea | Teknikoa | OpenVPN bakarrik; administratzaileek beren VPN sarea (10.0.2.0/24) |
| Detekzioa | Teknikoa | Suricata IDS eta honeypota; alertak egunero berrikusten dira |
| Babes-kopiak | Teknikoa | Eguneroko kopia NASera (RAID 5) eta hileko berreskuratze-proba |
| Logak | Teknikoa | Sarbideen eta suebakiaren erregistroak urtebetez gordeta |
| Konfidentzialtasun-konpromisoa | Antolakuntzakoa | Langile guztiek sinatzen dute |
| Prestakuntza | Antolakuntzakoa | Urtean behin segurtasun- eta phishing-saioa |
| Urraketen prozedura | Antolakuntzakoa | Urraketa bat 72 orduan jakinarazi agintaritzari eta, arrisku altua bada, interesdunei |
| Datuen minimizazioa | Antolakuntzakoa | Beharrezkoak diren datuak bakarrik biltzen dira, eta epea igarotzean ezabatzen dira |

### 1.8.4 Datuetara sarbidea duten langileak

Pribilegio txikienaren printzipioa aplikatzen da: bakoitzak bere lanerako behar dituen datuak bakarrik ikusten ditu.

| Profila | Barnekoa / kanpokoa | Zer datu ikus ditzake | Baldintzak |
|---|---|---|---|
| Sistema-administratzaileak | Barnekoa | Sistema guztiak (teknikoki) | Konfidentzialtasun-konpromisoa, VPN administratzailea, ekintzak erregistratuta |
| Giza baliabideak | Barnekoa | Langileen datuak, osasun-datuak barne | DFSko karpeta mugatua |
| Administrazioa / fakturazioa | Barnekoa | Bezeroen eta hornitzaileen datuak | DFSko karpeta mugatua |
| Langile orokorrak | Barnekoa | Beren datuak eta lanerako karpetak | AD taldeen bidez |
| Mantentze-teknikaria (guardia) | Kanpokoa | Sistemak, gorabehera batean | Tratamendu-arduradunaren kontratua (RGPD 28. art.), sarbidea aldi baterako |
| Hosting / hodeiko kopia | Kanpokoa | Kopia zifratuak soilik | 28. artikuluko kontratua, datuak EBn |

### 1.8.5 Datuak eta ekipo informatikoak non gordetzen diren

Datu pertsonal guztiak enpresaren egoitzan gordetzen dira, gela itxi eta klimatizatu batean; kanpoko kopia bakarra zifratuta dago.

| Kokapena | Ekipoa | Zer datu | Babesa |
|---|---|---|---|
| Zerbitzari-gela | Proxmox klusterra (192.168.71.160 eta .225) | Makina birtual guztiak | Sarbide-kodea, SAI, LAN segmentua |
| LAN (192.168.0.0/24) | Windows Server, DFS | Langileen, bezeroen eta hornitzaileen fitxategiak | AD baimenak, ez dago Internetetik ikusgai |
| LAN | EklipseWS (MySQL), GLPI | Erabiltzaile-kontuak, inbentarioa, iruzkinak | Pasahitz enkriptatuak, HTTPS |
| DMZ (192.168.1.0/24) | WordPress, SFTP | Webgunearen formularioak, bezeroen fitxategiak | LANerako sarbiderik ez, Suricata |
| Zerbitzari-gela | NAS OpenMediaVault (RAID 5) | Makina guztien babes-kopiak | NFS Proxmoxentzat bakarrik |
| Lanpostuak | W11 eta Linux bezeroak | Ez da datu pertsonalik gordetzen lokalean | Datuak DFSn, ez mahaigainean |

### 1.8.6 Datuak Babesteko Euskal Autoritatearentzako informazioa

2024tik, Datuak Babesteko Euskal Agentziaren ordez **Datuak Babesteko** **Euskal Autoritatea** dago (16/2023 Legea). Euskal Autoritateak Euskadiko sektore publikoko tratamenduak kontrolatzen ditu; Uni Center enpresa pribatua bada, kontrol-agintaritza Espainiako Datuak Babesteko Agentzia (AEPD) da. Biei ematen zaien informazioa bera da:

- **Arduraduna:** Uni Center (Eklipse), IFZ eta helbidea.
- **Datuak babesteko ordezkaria (DBO):** kontaktua; ez da derrigorrezkoa datu sentikorrak eskala handian tratatzen ez badira, baina gomendatzen da.
- **Tratamendu-jardueren erregistroa:** bigarren ataleko taula (RGPD 30. art.).
- **Urraketen jakinarazpena:** 72 orduan, agintaritzaren egoitza elektronikoan.
- **Interesdunen eskubideak:** sarbidea, zuzenketa, ezabaketa, aurkaratzea, mugapena eta eramangarritasuna; eskaerak posta elektronikoz edo bulegoan, hilabeteko epean erantzuten dira.
- **Erreklamazioa:** interesdunak agintaritza eskudunari egin diezaioke.

Iturriak: 16/2023 Legea, BOE.
