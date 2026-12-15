# 2. Sistema banatuak

## 2.1 Jarraikortasuna eta erabilgarritasuna

Zerbitzari bat erortzen denean ez da denbora bakarrik galtzen: langileek ezin dute lan egin, eta batzuetan datuak ere galtzen dira. Jarraikortasunaren helburua hutsegite-puntu bakarrik (SPOF) ez egotea da, hau da, pieza bat hondatzen bada beste batek bere lana hartzea.

Erabilgarritasuna ehunekotan neurtzen da. % 99,9 urtean 9 ordu inguru etenda egotea da, eta % 99,99 ordu bat baino gutxiago. Kontingentzia planean RTO 4 ordu (zerbitzua berreskuratzeko denbora) eta RPO 24 ordu (galdu daitezkeen datuak) jarri ditugu. Ez da gauza bera HA eta fault tolerance: HArekin makina beste nodoan berrabiarazten da eta minutu batzuk galtzen dira; fault tolerancerekin ez dago etenik, baina hardware guztia bikoitza behar da eta askoz garestiagoa da.

### 2.1.1 Hardware-soluzioak

Hardware aldetik pieza bakoitzak bere soluzioa du. Diskoetarako RAIDa eta beroan alda daitezkeen diskoak (hot-swap); elikadurarako iturri bikoitza eta SAIa; sarerako txartel bat baino gehiago (bonding) eta bi switch; eta zerbitzari osoarentzat, cluster bat biltegi partekatuarekin. Lehenengoek pieza bat babesten dute, baina zerbitzari osoa erortzen bada clusterrak bakarrik mantentzen ditu zerbitzuak martxan.

### 2.1.2 Zer aukeratu dugun eta zergatik

Gure bi zerbitzariak HP ProLiant dira, HP Smart Array RAID txartelarekin, beraz disko baten hutsegitea zerbitzari bakoitzaren barruan babestuta dago jada. Falta zitzaiguna zerbitzari oso bat erortzea zen, eta horregatik Proxmox cluster bat muntatu dugu bi nodoekin: proxmox (192.168.71.160) eta eklipse (192.168.71.225), biak Proxmox VE 9.3.1ekin eta zubi berdinekin (vmbr0-vmbr3), makinak nodo batetik bestera pasa ahal izateko.

VMware vSphere eta Hyper-V ere begiratu genituen, baina lizentziak behar dituzte. Proxmox software librea da: ez dugu lizentziarik ordaintzen eta ez gaude inongo hornitzaileren menpe, guk geuk administratzen dugu dena. Gainera zerbitzuak makina birtualetan eta edukiontzietan izateak asko errazten du kudeaketa: babes-kopiak, nodoz mugitzea edo makina berri bat sortzea minutu batzuetako lana da. Proxmoxen barruan ZFS erreplikazioa ere badago, merkeagoa, baina azken minutuetako datuak gal daitezke; Cephek idazketa bakoitza bi nodoetan gordetzen du. Bi nodorekin arazo bat dago: bat erortzen bada, geratzen denak boto bakarra du bitik eta ez du kuorumik, eta orduan HAk ez du ezer egiten. Horregatik HA oraindik ez dago aktibatuta (behean). SAIa eta hirugarren nodoa kontingentzia planeko aurrekontuan daude.

## 2.2 Ceph eta Corosync (2 nodoko clusterra)

Proxmox nodoa (192.168.71.160) 9.3ra eguneratu ondoren, bigarren nodoa (192.168.71.225, eklipse) ere 9.3n zegoela, 2 nodoko **clusterra** osatu genuen. Helburua erabilgarritasun handia eta erredundantzia lortzea da: **Corosync**-ekin nodoek clusterra osatzen dute eta quoruma dute, eta **Ceph**-ekin biltegi banatua sortzen dugu, makinen datuak bi nodoetan errepikatuta egon daitezen. Horrela nodo bat eroriz gero datuak ez dira galtzen.

### 2.2.1 Corosync: clusterra osatzea

192.168.71.160 nodoak eklipse-cluster clusterra sortuta zuen jada. 192.168.71.225 nodoa bertara lotu genuen, Proxmoxen web interfazetik: **Centro de datos → Clúster → Unirse a clúster**. Hor .160 nodoaren join information (clusterraren informazio kodetua) itsatsi, .160 nodoaren root pasahitza sartu, eta **Unir** sakatu genuen. Lotu bitartean .225eko web saioa deskonektatu egin zen (ziurtagiria aldatu eta pveproxy berrabiarazi egiten baita); minutu bat itxaron, berriro sartu, eta bi nodoak clusterrean agertu ziren.

pvecm status komandoak clusterra ondo osatuta dagoela baieztatzen du:

| Parametroa | Balioa |
|---|---|
| Clusterraren izena | eklipse-cluster |
| Nodo kopurua | 2 (192.168.71.160 + 192.168.71.225) |
| Quoratea | **Yes** (2/2 boto) |
| Garraioa | knet (zifratua) |

![](img/21.png)

![](img/22.jpg)

### 2.2.2 Ceph: biltegi banatua

Ceph **Tentacle 20.2.5** bertsioa instalatu genuen bi nodoetan, no-subscription errepositoriotik (bi nodoek bertsio bera izateko).

**Arazoa: disko librerik ez:** bi zerbitzariak HP ProLiant dira, HP Smart Array **RAID hardwarearekin**. Sistema eragileak disko logiko bakarra ikusten du (sda), eta 600 GBko diskoak RAID horren barruan daude; beraz, ez dago disko fisiko librerik Ceph OSD batentzat. **Konponbidea (lab ingurunea):** pve bolumen-taldean (VG) 10 GBko **LVM bolumen** bat sortu nodo bakoitzean (lvcreate -L 10G -n cephosd0 pve) eta bolumen hori OSD gisa erabili (ceph-volume lvm create).

Honako osagai hauek sortu genituen:

| Osagaia | .160 (proxmox) | .225 (eklipse) |
|---|---|---|
| Monitorea (MON) | mon.proxmox | mon.eklipse |
| Kudeatzailea (MGR) | mgr.proxmox (aktibo) | mgr.eklipse (standby) |
| OSDa | osd.0 (10 GB LVM) | osd.1 (10 GB LVM) |

- **.160 nodoan:** Ceph hasieratu genuen (sare publikoa 192.168.71.0/24), monitorea eta kudeatzailea sortu, OSD.0 LVM gainean, eta cephpool igerilekua (size 2, min_size 1, 32 pg), clusterreko biltegi gisa gehituta.
- **.225 nodoan:** clusterrean lotu ondoren instalatu genuen Ceph. Konfigurazioa clusterretik heredatu zuen (Configuration already initialized), beraz ez zen berriro hasieratu. Gero mon.eklipse, mgr.eklipse eta OSD.1 (10 GB LVM) sortu genituen.

Bukaeran 2 monitore ditugu (quoruman), 2 kudeatzaile (bat aktibo eta bestea standby) eta 2 OSD (up/in).

#### Pantaila-argazkiak

![](img/23.jpg)

![](img/24.jpg)

![](img/25.jpg)

![](img/26.jpg)

![](img/27.jpg)

![](img/28.jpg)

![](img/29.jpg)

![](img/30.jpg)

![](img/31.jpg)

![](img/32.jpg)

## 2.3 Corosync eta Cephentzako sare bereiziak

Hasieran dena 192.168.71.0/24 sarean zegoen: kudeaketa, corosync eta Ceph. Hori ez da ona, Cephek datuak errepikatzean sarea betetzen badu corosyncen mezuak berandu iristen direlako eta nodo bat clusterretik kanpo gera daitekeelako. Horregatik bi sare berri sortu genituen, bakoitza bere sare-txartelean eta switchean bere VLANean.

Corosyncentzat 172.31.10.0/24 sarea jarri genuen eno2 txartelean (proxmox .160, eklipse .225). Clusterrak bi link ditu: link 0 192.168.71.x sarean eta link 1 172.31.10.x sarean, eta bat erortzen bada bestea erabiltzen du. corosync-cfgtool -s komandoarekin bi linkak connected ageri dira.

![](img/33.png)

Cephentzat 172.31.20.0/24 sarea eno3 txartelean. /etc/pve/ceph.conf fitxategian public_network eta cluster_network biak 172.31.20.0/24 dira, eta monitoreak 172.31.20.160 eta 172.31.20.225 helbideetan daude. Horrela Cephen trafiko guztia sare horretatik doa eta ez du kudeaketa-sarea betetzen.

![](img/34.png)

## 2.4 Ceph egoera

Ceph 20.2.5 bertsioa dago, OSD bat nodo bakoitzean (osd.0 eta osd.1) eta cephpool pool-a RBD biltegi gisa. Pool-ak size 2 du, beraz datu bakoitza bi nodoetan gordetzen da. Egoera HEALTH_OK da eta 33 PG-ak active+clean daude.

![](img/35.png)

## 2.5 HA egoera

HA probatzeko VM 105 makina eta 108 edukiontzia (Ubuntu) erabili ditugu. Lehenik bien diskoak local-lvm-tik cephpool-era pasatu ditugu (qm disk move eta pct move-volume), HAk makina beste nodoan pizteko diskoa bi nodoek ikusi behar dutelako. Gero HAn sartu ditugu ha-manager add vm:105 --state started eta ha-manager add ct:108 --state started komandoekin.

![](img/36.png)

Proba HA bidez bi baliabideak eklipse nodora mugitzea izan da (ha-manager migrate). Lehen saiakerak huts egin zuen, eklipse nodoak ez zuelako vmbr1 bridgea; eklipsen vmbr1 sortu ondoren bi baliabideak eklipsen piztuta geratu dira. VMa zuzenean mugitu da (live migration) eta edukiontzia berrabiarazi egin da beste nodoan.

![](img/37.png)

Nodo bat itzaltzeko proba ez dugu egin. Bi nodorekin bat erortzen bada besteak boto bakarra du bitik eta kuoruma galtzen du, eta Cephek ere bi monitore bakarrik ditu. Hurrengo pausua hirugarren boto bat jartzea da (hirugarren nodo bat edo QDevice bat) eta orduan nodo bat itzaliz probatuko dugu.
