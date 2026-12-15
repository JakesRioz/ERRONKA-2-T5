# 3. Sistema eragileen administrazioa (SEA)

## 3.1 Direktorio-zerbitzua (IE1)

### 3.1.1 Direktorioaren egitura

EKLIPSE.eus domeinua sailen araberako unitate antolatzaileetan (OU) banatuta dago:

| OU | Edukia |
|---|---|
| Atoietako_Operazioak | Atoietako langileak |
| Ekipo Korporatiboak | Enpresako ekipoak |
| Kudeaketa_Korporatiboa | Kudeaketako langileak |
| Sistemak_IT | Ekipoak eta Erabiltzaileak (IT saila) |
| Zerbitzariak | Zerbitzariak |

![](img/53.jpg)

### 3.1.2 Konfiantza-harremana

EKLIPSE.eus eta enjoy.lan (IsardVDIko bigarren zerbitzaria) domeinuen artean basoko konfiantza-harremana dago. Harremana bi noranzkoetakoa eta iragankorra da.

![](img/54.jpg)

Konfiantza-harremana probatzeko, W11 bezeroan enjoy.lan domeinuko erabiltzaile batekin hasi da saioa: `whoami` komandoak `enjoy\jagoba` itzultzen du.

![](img/55.jpg)

enjoy.laneko erabiltzaile batek lehen domeinuko DFS karpetan (Z:\Eklipse) fitxategi bat sortzen du. **Argazkia falta da.**

### 3.1.3 Biltegiratze banatua (DFS)

Domeinuko izen-espazioa `\\enjoy.lan\Compartido` da. Bi karpeta ditu:
- **Eklipse**: `\\eklipsews.eklipse.eus\DatosEklipse`
- **Isard**: enjoy.laneko zerbitzariko karpeta

Horrela, bi zerbitzarietako datuak bide bakar batetik ikusten dira.

![](img/56.jpg)

DatosEklipse karpeta partekatuaren baimen pertsonalizatuak (partekatzea eta NTFS). **Argazkia falta da.**

### 3.1.4 DFSrako sarbide automatikoa (GPO)

Domeinu bakoitzean "mapeo unidad dfs" GPOa dago domeinuari lotuta. GPOak Z: unitatea esleitzen dio `\\enjoy.lan\Compartido` bideari. Hau da enjoy.lan domeinuko GPOa:

![](img/57.jpg)

Eta hau EKLIPSE.eus domeinukoa:

![](img/58.jpg)

Erabiltzaileek DFSa ondo erabil dezaketela egiaztatzea: bezero batean Z: unitatea irekita eta fitxategi bat sortuta. **Argazkia falta da.**

## 3.2 Atazen automatizazioa (IE3)

### 3.2.1 Linux: cron

sftp makinan (VM 109) root-en crontab-ean bi ataka daude programatuta:

```
0 3 * * * /root/antirootkit.sh >> /var/log/antirootkit.log 2>&1
0 4 * * 0 /root/actualizar.sh >> /var/log/actualizar.log 2>&1
```

- **antirootkit.sh**: egunero 3:00etan exekutatzen da (rkhunter + chkrootkit). Syslog-ean ikusten da cron-ek noiz exekutatu duen, eta `/var/log/antirootkit.log` fitxategian zer atera den.

  ![](img/59.jpg)

- **actualizar.sh**: igandeetan 4:00etan eguneratzen du sistema. Crontab-aren eta `/var/log/actualizar.log` logaren argazkiak falta dira. **Argazkia falta da.**

### 3.2.2 Windows: biltegiratze partekatuaren segurtasun-kopia

EklipseWS-n "copia datos" ataka dago programatuta. Egunero 1:00etan SYSTEM gisa exekutatzen da, eta `robocopy c:\datos\eklipse c:\copias\datoseklipse /mir` egiten du. Ataka ondo amaitu da:

![](img/60.jpg)

Hau da robocopy-ren loga, akatsik gabe:

![](img/61.jpg)

Gainera, `C:\Scripts\Backup-Servidor.ps1` scriptak zerbitzari osoaren kopia egiten du wbadmin-ekin. Kopia OpenMediaVault NASean gordetzen da (`\\192.168.0.10\Copias-WindowsServer`):
- Kredentziala `omv-cred.xml` fitxategian dago.
- Egun bakoitzeko loga `C:\Scripts\Logs` karpetan gordetzen da.
- 14 egun baino zaharragoak diren kopiak ezabatzen ditu.

"backup servidor nas" atakak scripta egunero 23:00etan exekutatzen du.

![](img/62.jpg)

> Argazkiko scriptak NASaren IP zaharra du (192.168.71.114). Argazki berria falta da IP berriarekin, "backup servidor nas" atakarena, `BACKUP OK` duen logarena eta NASeko karpetarena. **Argazkia falta da.**

### 3.2.3 Windows: antibirusa automatikoki

"antivirus" atakak `MpCmdRun.exe -scan -scantype 1` exekutatzen du (Windows Defender, analisi azkarra) SYSTEM gisa. Bi zerbitzarietan dago: EklipseWS-n 2:30etan eta enjoy.lan-en 2:00etan.

![](img/63.jpg)

![](img/64.jpg)

Bezero Windows batean (ordenagailuan) programatutako antibirusa. **Argazkia falta da.**

### 3.2.4 Ataza automatikoen laburpena

| Ataza | Sistema | Noiz | Tresna |
|---|---|---|---|
| Antirootkit analisia | Linux (sftp) | Egunero 3:00 | cron + rkhunter/chkrootkit |
| Sistemaren eguneratzea | Linux (sftp) | Igandeetan 4:00 | cron + apt |
| Biltegi partekatuaren kopia | EklipseWS | Egunero 1:00 | Ataka-programatzailea + robocopy |
| Zerbitzariaren kopia NASera | EklipseWS | Egunero 23:00 | Ataka-programatzailea + wbadmin |
| Antibirusa | EklipseWS / enjoy.lan | Egunero 2:30 / 2:00 | Ataka-programatzailea + MpCmdRun |

## 3.3 Urruneko administrazioa (IE4)

Hauek ez daude eginda, eta argazkiak falta dira:
- Urruneko administrazioaren zergatia eta sistemak berak ematen duen tresna (RDP, MMC urrunetik). **Argazkia falta da.**
- Urruneko administrazio-tresna bat instalatu, konfiguratu eta erabili. **Argazkia falta da.**
- Sistema eragile desberdinen arteko urruneko sarbide-probak (adibidez Windowsetik SSH Linuxera). **Argazkia falta da.**

## 3.4 Gidoiak eta PowerShell (IE7)

Hauek ez daude eginda, eta argazkiak falta dira:
- Erabiltzaileak, taldeak eta OUak kudeatzeko komandoak (`New-ADUser`, `New-ADGroup`, `New-ADOrganizationalUnit`, `Add-ADGroupMember`). **Argazkia falta da.**
- ADko objektuak kontsultatzeko komandoak, iragazkiekin eta pipe-ekin. **Argazkia falta da.**
- Objektu mota bakoitzeko komando bat azalduta. **Argazkia falta da.**
