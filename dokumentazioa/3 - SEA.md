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

![](img/83.jpg)

### 3.1.2 Konfiantza-harremana

EKLIPSE.eus eta enjoy.lan (IsardVDIko bigarren zerbitzaria) domeinuen artean basoko konfiantza-harremana dago. Harremana bi noranzkoetakoa eta iragankorra da.

![](img/84.jpg)

Konfiantza-harremana probatzeko, W11 bezeroan enjoy.lan domeinuko erabiltzaile batekin hasi da saioa: `whoami` komandoak `enjoy\jagoba` itzultzen du.

![](img/85.jpg)

### 3.1.3 Biltegiratze banatua (DFS)

Domeinuko izen-espazioa `\\enjoy.lan\Compartido` da. Bi karpeta ditu:
- **Eklipse**: `\\eklipsews.eklipse.eus\DatosEklipse`
- **Isard**: enjoy.laneko zerbitzariko karpeta

Horrela, bi zerbitzarietako datuak bide bakar batetik ikusten dira.

![](img/86.jpg)

### 3.1.4 DFSrako sarbide automatikoa (GPO)

Domeinu bakoitzean "mapeo unidad dfs" GPOa dago domeinuari lotuta. GPOak Z: unitatea esleitzen dio `\\enjoy.lan\Compartido` bideari. Hau da enjoy.lan domeinuko GPOa:

![](img/87.jpg)

Eta hau EKLIPSE.eus domeinukoa:

![](img/88.jpg)

### 3.1.5 Proba bezeroan

IsardVDIko W11 bezeroan `enjoy\jagoba` erabiltzailearekin saioa hasita, GPOak Z: unitatea automatikoki muntatzen du ("Ubicaciones de red" atalean):

![](img/89.jpg)

Z: unitatean DFSko bi karpetak ikusten dira, Eklipse eta Isard:

![](img/90.jpg)

Erabiltzaileak DFSko karpetan idatz dezake. "proba dfs isard" fitxategia sortu da Z:\Isard karpetan:

![](img/91.jpg)

`whoami` eta `net use` komandoekin, erabiltzailea enjoy domeinukoa dela eta Z: unitatea `\\enjoy.lan\Compartido` izen-espaziora lotuta dagoela ikusten da:

![](img/92.jpg)

## 3.2 Atazen automatizazioa (IE3)

### 3.2.1 Linux: cron

sftp makinan (VM 109) root-en crontab-ean bi ataka daude programatuta:

```
0 3 * * * /root/antirootkit.sh >> /var/log/antirootkit.log 2>&1
0 4 * * 0 /root/actualizar.sh >> /var/log/actualizar.log 2>&1
```

- **antirootkit.sh**: egunero 3:00etan exekutatzen da (rkhunter + chkrootkit). Syslog-ean ikusten da cron-ek noiz exekutatu duen, eta `/var/log/antirootkit.log` fitxategian zer atera den.
- **actualizar.sh**: igandeetan 4:00etan eguneratzen du sistema, eta emaitza `/var/log/actualizar.log` fitxategian gordetzen du.

![](img/93.jpg)

### 3.2.2 Windows: biltegiratze partekatuaren segurtasun-kopia

EklipseWS-n "copia datos" ataka dago programatuta. Egunero 1:00etan SYSTEM gisa exekutatzen da, eta `robocopy c:\datos\eklipse c:\copias\datoseklipse /mir` egiten du. Ataka ondo amaitu da:

![](img/94.jpg)

Hau da robocopy-ren loga, akatsik gabe:

![](img/95.jpg)

### 3.2.3 Windows: zerbitzariaren kopia NASera

`C:\Scripts\Backup-Servidor.ps1` scriptak zerbitzari osoaren kopia egiten du wbadmin-ekin, eta OpenMediaVault NASean gordetzen du:

```powershell
$Servidor = "\\192.168.0.10\Copias-WindowsServer"
$NAS      = "$Servidor\$env:COMPUTERNAME"
$Dias     = 14
...
wbadmin start backup -backupTarget:$Destino -allCritical -systemState -vssFull -quiet
```

- Kredentziala `omv-cred.xml` fitxategian dago, zifratuta.
- Egun bakoitzeko loga `C:\Scripts\Logs` karpetan gordetzen da.
- 14 egun baino zaharragoak diren kopiak ezabatzen ditu.

"backup servidor nas" atakak scripta egunero 23:00etan exekutatzen du, Administrador gisa eta pribilegio altuenekin. Historialean ikusten da 23:00etan hasi eta 23:29an amaitu zela, 0 kodearekin:

![](img/96.jpg)

Logean ikusten da wbadmin-ek hiru bolumenak (EFI, C: eta berreskurapena) ondo kopiatu dituela, eta scriptak `BACKUP OK` idatzi duela:

![](img/97.jpg)

### 3.2.4 Windows: antibirusa automatikoki

"antivirus" atakak `MpCmdRun.exe -scan -scantype 1` exekutatzen du (Windows Defender, analisi azkarra) SYSTEM gisa. Bi zerbitzarietan dago: EklipseWS-n 2:30etan eta enjoy.lan-en 2:00etan.

![](img/98.jpg)

![](img/99.jpg)

### 3.2.5 Ataza automatikoen laburpena

| Ataza | Sistema | Noiz | Tresna |
|---|---|---|---|
| Antirootkit analisia | Linux (sftp) | Egunero 3:00 | cron + rkhunter/chkrootkit |
| Sistemaren eguneratzea | Linux (sftp) | Igandeetan 4:00 | cron + apt |
| Biltegi partekatuaren kopia | EklipseWS | Egunero 1:00 | Ataka-programatzailea + robocopy |
| Zerbitzariaren kopia NASera | EklipseWS | Egunero 23:00 | Ataka-programatzailea + wbadmin |
| Antibirusa | EklipseWS / enjoy.lan | Egunero 2:30 / 2:00 | Ataka-programatzailea + MpCmdRun |

## 3.3 Urruneko administrazioa (IE4)

Zerbitzariak datu-zentroan edo makina birtualetan daude, eta ez dute pantailarik ezta teklaturik. Horregatik urrunetik kudeatzen dira: denbora aurrezten da, ez da kontsolara joan behar, eta konexio guztiak zifratuta doaz.

**Windows: Urruneko mahaigaina (RDP).** EklipseWS-n Urruneko mahaigaina eta Urruneko administrazioa gaituta daude (Zerbitzari-kudeatzailea → Zerbitzari lokala). Sareko autentifikazioa (NLA) erabiltzen da, eta suhesiak 3389 ataka irekitzen du. Administratzaileek bakarrik dute sarbidea. Beste talde bati sarbidea emateko, "Usuarios de escritorio remoto" taldean sartu behar da, eta Default Domain Controllers Policy-ko "Permitir inicio de sesión a través de Servicios de Escritorio remoto" eskubidean gehitu.

![](img/100.jpg)

**Sistema eragile desberdinen artean: SSH.** Windows 11 ordenagailuko PowerShell-etik, OpenSSH bezeroarekin, web zerbitzariaren (Ubuntu, 192.168.1.2) kontsolara sartzen gara. Konexio horretatik `scp` bidez scripta igo eta `sudo` bidez exekutatu da web zerbitzariaren HTTPS konfigurazioa egiteko:

```powershell
scp $HOME\Downloads\setup_web.sh eklipsewp@192.168.1.2:/tmp/
ssh -t eklipsewp@192.168.1.2 "sudo bash /tmp/setup_web.sh"
```

![](img/101.jpg)
