# Sareen erasotzea eta defendatzea

## Sarean makina sartu

Gure sarearen pentesting-a egiteko, taldeak makina zaurgarri bat prestatu du Proxmox-ekin: Windows 7 bat. Hutsetik instalatu eta konfiguratu dugu, ahultasun batzuekin gero probak egin ahal izateko.

Sare Konexioa: Makina ipini dugu LAN sarean baina ez diogu internetari sarbiderik Default Gateway eta DNS hutsik utzita. Ip 192.168.2.40 ipini diogu, eta kali linuxari 192.168.2.15.  
![](img/75.png)

Zerbitzuak eta zaurgarritasunak: Makinan zerbitzu hauek aktibatu ditugu: SMB (445 portua), RDP (3389 portua) eta RPC/NetBIOS (135 eta 139 portuak). 

Hauek dira prest utzi ditugun 3 zaurgarritasunak:

1. SMBv1 aktibatuta eta eguneratu gabe: Windows 7 honek SMBv1 zerbitzua du martxan partxerik gabe.  
2. Pasahitz ahula duen erabiltzailea: Administratzaile baimenak dituen kontu bat sortu dugu pasahitz erraz batekin (Admin123), indar gorriko erasoak probatzeko.  
3. Suebakia itzalita eta RDP irekita: Windows-eko suebakia desgaitu dugu eta urruneko mahaigaina aktibatu dugu edozein ekipok konektatzeko aukera izan dezan.

![](img/76.png)

## Auditoriak egin

Helburuak eta mugak: Auditoretza honen helburu nagusia enpresako zerbitzarien eta sarean sartutako makina zaurgarriaren (Windows7) ahultasunak detektatzea eta aztertzea da, horien segurtasun-maila ikusteko. Azterketa 192.168.2.0/24 sare-segmentura mugatzen da. Sareko gainerako ekipoak eta kanpoko sareak auditoretza honetatik kanpo geratzen dira. 

Informazio bilketa: Fase honetan eskaner-tresnak erabiltzen dira (hala nola Nmap edo ftp) sarearen mapa bat osatzeko eta zein makina dauden identifikatzeko. Makina horietan dauden portu irekiak, zerbitzuak eta software-bertsio zehatzak detektaketa ahultasunak bilatu ahal izateko. 

Analisi eta sailkapena: Aurreko fasean aurkitutako ahultasun guztiak aztertu eta haien larritasunaren arabera sailkatzen dira. Sailkapen honek makina eta sistema bakoitzaren arrisku-maila zehazteko balio du eta lehentasunak ezar daitezke: hau da, jakin daiteke zein ahultasun konpondu behar diren lehenengo eta zein kalte eragin dezakeen bakoitzak. 

![](img/77.png)

![](img/78.png)

![](img/79.png) 
Aurkitutako ahultasunen analisia eta sailkapena (Windows 7 \- 192.168.2.40):

Nmap-eko \--script vuln eskanerrarekin aurkitutako akatsak larritasunaren arabera sailkatu ditugu lehentasunak ezartzeko:

1. Altua: SMBv1 protokoloan (445 portua) urruneko kode-exekuzioa (*RCE*) ahalbidetzen duen zaurgarritasuna. Erasotzaile batek sistema osoaren kontrola har dezake pasahitzik jakin gabe. Konpondu beharreko lehenengo gauza da.  
2. Ertaina – SMB Message Signing desgaituta: Sareko trafikoa sinatu gabe bidaltzen da (message\_signing: disabled), eta horrek *Man-in-the-Middle* (MITM) edo *SMB Relay* erasoak ekar ditzake.  
3. Ertaina – RDP zerbitzua (3389 portua) irekita eta pasahitz ahulak: Urruneko mahaigaina kanpotik eskuragarri dago suebakirik gabe, eta administratzaile-kontuak pasahitz erraza duenez, indar gorriko (*brute-force*) erasoekin sartzeko arrisku handia dago.

## 

## Ustiapen frogak

Ustiapena: Aurreko faseetan lortutako datuez baliatuz, detektatutako segurtasun-akatsak aprobetxatu egiten dira. Horretarako, zerbitzu ahulak edo pasahitz ahulak erabiltzen dira sistemaren segurtasuna gainditzeko eta makinen barruan baimenik gabeko sarbidea lortzeko. 

Post-ustiapena: Behin makina baten barruan egiten diren proben multzoa da. Fase honen helburua erasotzaile erreal batek sarean sartzean eragin lezakeen benetako kaltea eta inpaktua neurtzea da. Besteak beste, pribilegioak eskalatzea, informazio konfidentziala edo pasahitzak ateratzea, sarbidea ziurtatzea erabiltzaile berriekin, eta sareko beste zerbitzari batzuei erasotzea. 

Aurreko faseetan detektatutako MS17-010 ahultasuna eta pasahitz ahula (Admin123) aprobetxatzeko, Kali Linux-eko Metasploit tresna erabili dugu (exploit/windows/smb/ms17\_010\_psexec). Helburuaren IP-a (192.168.2.40), gure IP erasotzailea (192.168.2.15) eta kredentzialak konfiguratu ondoren, erasoa exekutatu dugu (run) eta Meterpreter saio bat irekitzea lortu dugu SYSTEM baimenekin. 

![](img/80.png)
![](img/81.png)

Post-ustiapen frogak: Behin sistemaren barruan gaudela, ekintza hauek egin ditugu eragin daitekeen benetako kaltea neurtzeko:

* getuid komandoarekin egiaztatu dugu NT AUTHORITY\\SYSTEM pribilegioekin gaudela (sistemaren kontrol osoa).  
* hashdump exekutatuta, makinan dauden erabiltzaile pasahitzen hash-ak atera ditugu.  
* shell ireki eta Kalihack izeneko admin kontu berri bat sortu dugu (Administrators taldean) etorkizunean sarbidea ziurtatzeko.

![](img/82.png)

Defentsa neurriak (Konponbideak):

Auditoretzan aurkitutako ahultasunak konpontzeko eta enpresako sarea babesteko, neurri hauek aplikatu behar dira:

1. Sistema eguneratu eta SMBv1 desgaitu: Windows-eko segurtasun-partxeak instalatu eta SMBv1 protokolo zaharkitua itzali.  
2. Pasahitz politika sendoak ezarri: Pasahitz luze eta konplexuak derrigortu (gutxienez 12 karaktere, maiuskulak, zenbakiak eta sinboloak) eta pasahitz errazak (Admin123) debekatu.  
3. Suebakia aktibatu eta portuak itxi: Windows-eko suebakia piztu eta beharrezkoak ez diren zerbitzuak (3389 portua, NetBIOS) iragazi edo blokeatu.  
4. SMB Message Signing aktibatu: Sareko trafikoa sinatzea derrigortu.
