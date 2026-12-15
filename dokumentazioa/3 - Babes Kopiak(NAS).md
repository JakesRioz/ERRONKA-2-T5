# 3. Orokorra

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
