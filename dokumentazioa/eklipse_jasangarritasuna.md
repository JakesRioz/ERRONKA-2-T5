# Jasangarritasun Plana: Garapenaren Memoria Teknikoa (IE1 eta IE4)

**Goi Mailako Lanbide Heziketa · Jasangarritasuna (JASAN) Atala**

*Proiektuaren ASG (Ingurumena, Gizartea eta Gobernantza) dimentsioak, 2030 Agendako Garapen Jasangarrirako Helburuak (GJH), ekonomia zirkularraren berrerabilpen-prozesua eta ekipamendu elektronikoaren osagaien kutsadura-aztarnaren azterketa*

Memoria tekniko honetan gure proiektuan txertatu dugun **Jasangarritasun Plana** aurkezten dugu. Lan honen bidez, enpresaren azpiegitura teknologikoak eta jarduera informatikoak ingurumenean, gizartean eta gobernantzan duten eragina aztertu eta kudeatu dugu, nazioarteko esparruak eta ekonomia zirkularraren printzipioak gure eguneroko eragiketetan integratuz.

## 1. Atala (IE1): Jasangarritasunaren Hiru Alderdiak (ASG) eta 2030 Agenda

Gure erakundearen garapen jasangarria bermatzeko, jasangarritasunaren hiru zutabe nagusiak (**Ingurumena, Gizartea eta Gobernantza — ASG**) identifikatu eta proiektuaren arkitekturan aplikatu ditugu, 2030 Agendako **Garapen Jasangarrirako Helburuekin (GJH)** zuzenean lotuz.

![Jasangarritasunaren hiru zutabeak: Ingurumena, Gizartea eta Gobernantza (ASG)](img/asg_hiru_alderdiak.jpg)

*1. Irudia: Gure azpiegitura teknologikoan integratutako jasangarritasunaren hiru dimentsioen (Ingurumena, Gizartea eta Gobernantza) eskema.*

### 1.1. Jasangarritasunaren Hiru Dimentsioen Aplikazioa

1. **Ingurumen-alderdia (*Environmental*):**

   * **Energia-eraginkortasuna eta kontsumoaren murrizketa:** Zerbitzarietan eta datu-zentroan (CPD) kontsumo baxuko hardwarea eta birtualizazioa lehenetsi ditugu, ekipo fisikoen kopurua eta hozte-beharrak murrizteko. Horrez gain, ESP32 sentsore-sarearen bidez inguruneko tenperatura eta argiztapena monitorizatzen ditugu energia-xahutzea saihesteko.

   * **Hondakin elektronikoen (RAEE) kudeaketa:** Gailuen bizi-zikloa luzatzeko eta hondakin teknologikoak gutxitzeko protokoloak ezarri ditugu.

2. **Gizarte-alderdia (*Social*):**

   * **Lan-ingurune segurua eta osasungarria:** Tailerrean eta bulegoetan ergonomia-irizpideak, argiztapen egokia eta zarata-kontrolak aplikatu ditugu, sentsoreen datuak lan-baldintzak hobetzeko erabiliz.

   * **Irisgarritasuna eta inklusio digitala:** Enpresako sistema informatikoak eta barne-komunikazio kanalak langile guztientzat irisgarriak izatea bermatu ditugu, baita prestakuntza teknologiko jarraitua eskaini ere.

3. **Gobernantza-alderdia (*Governance*):**

   * **Datuen segurtasuna, pribatutasuna eta etika:** RAID 5 biltegiratze-sistemaren eta segurtasun-kopia enkriptatuen bidez, enpresaren eta bezeroen datuen osotasuna eta konfidentzialtasuna babestu ditugu (DBEO/RGPD araudia betez).

   * **Software librearen aldeko apustua eta gardentasuna:** Lizentzia pribatiboen mendekotasuna saihesteko eta auditoria teknikoak errazteko, software librea (*OpenMediaVault, UrBackup, GLPI*) ezarri dugu enpresako azpiegitura kritikoan.

### 1.2. 2030 Agendako Garapen Jasangarrirako Helburuekiko (GJH) Lotura

Proiektuaren garapenean nazioarteko esparrua kontuan hartu dugu, eta gure jarduera teknologikoa **2030 Agendako 17 Garapen Jasangarrirako Helburu (GJH)** guztiekin erlazionatu dugu, gure ekarpen zuzena zein zeharkakoa zehaztuz:

| GJH | Helburua | Gure Proiektuan Egindako Ekarpena eta Lotura | 
| ----- | ----- | ----- | 
| **GJH 1** | Pobrezia desagerraraztea | Bidezko soldatak, tokiko hornitzaileen kontratazioa eta ekipo berrerabiliak gizarte-ekimenetara bideratzea. | 
| **GJH 2** | Goserik ez | Enpresako jantokian eta ekitaldietan elikagaien xahutzea saihesteko politika eta tokiko produktuak lehenestea. | 
| **GJH 3** | Osasuna eta ongizatea | Lan-postuen ergonomia, ingurune-sentsoreen bidezko airearen/tenperaturaren kontrola eta lan-arriskuen prebentzioa. | 
| **GJH 4** | Kalitatezko hezkuntza | Langileen etengabeko trebakuntza teknologikoa (software librea, zibersegurtasuna) eta dokumentazio irekia sortzea. | 
| **GJH 5** | Genero-berdintasuna | Aukera-berdintasuneko plana kontratazio teknikoetan, lidergo-postuetan eta soldata-gardentasunean. | 
| **GJH 6** | Ur garbia eta saneamendua | Datu-zentroko hozte-sistemetan ur-kontsumoa saihestea (aire bidezko hozte eraginkorra) eta bulegoko ur-erabilera arduratsua. | 
| **GJH 7** | Energia eskuragarria eta ez-kutsatzailea | Energia berriztagarrien hornitzaileak kontratatzea eta kontsumo baxuko hardwarea (*ESP32, iturri eraginkorrak*) erabiltzea. | 
| **GJH 8** | Lan duina eta hazkunde ekonomikoa | Kalitatezko enplegu teknologikoa sortzea eta azpiegitura fidagarrien (RAID 5, Hot-Swap) bidez enpresaren jarraitutasuna bermatzea. | 
| **GJH 9** | Industria, berrikuntza eta azpiegitura | Azpiegitura digital erresilientea, IoT sentsore-sarea eta inbentario automatizatua eraikitzea berrikuntza jasangarriaren bidez. | 
| **GJH 10** | Desberdintasunak murriztea | Tresna digital irisgarriak ezartzea eta eten digitala murrizteko ekipo zaharberrituak dohaintzan ematea. | 
| **GJH 11** | Hiri eta komunitate jasangarriak | Telelana errazteko sare seguruak prestatzea, langileen eguneroko joan-etorriak eta CO₂ isuriak murriztuz. | 
| **GJH 12** | Ekoizpen eta kontsumo arduratsuak | Ekonomia zirkularra aplikatzea: hardwarearen bizi-zikloa luzatzea, piezak konpontzea eta erosketa berdeko irizpideak ezartzea. | 
| **GJH 13** | Klimaren aldeko ekintza | Azpiegitura informatikoaren karbono-aztarna neurtzea eta zerbitzari fisikoen kopurua murriztea birtualizazioaren bidez. | 
| **GJH 14** | Itsaspeko bizitza | Hondakin elektronikoen metal astunak eta plastikoak uretara iristea saihestea, kudeatzaile baimenduen bidez birziklatuz. | 
| **GJH 15** | Lehorreko ekosistemak | Paperik gabeko bulegoa (*digitalizazio osoa*) ezartzea eta meatzaritza estentsiboa murriztea osagaiak berrerabiliz. | 
| **GJH 16** | Bakea, justizia eta erakunde sendoak | Datuen babesa, gardentasun korporatiboa, software librearen erabilera etikoa eta hornidura-kate arduratsua. | 
| **GJH 17** | Helburuak lortzeko aliantzak | Tokiko birziklatze-zentroekin, software libreko komunitateekin eta beste enpresekin lankidetza-sareak osatzea. | 

## 2. Atala (IE4): Ekonomia Zirkularra, Berrerabilpena eta Kutsadura Aztarna

Produktu eta zerbitzu arduratsuak eskaintzeko, ekonomia linealaren ("erabili eta bota") ordez **ekonomia zirkularraren eredua** ezarri dugu enpresako ekipamendu informatikoaren kudeaketan.

### 2.1. Ekipo Elektronikoen Berrerabilpen Prozesu Arautua

Jasangarritasun Planaren barruan, ekipo informatikoak zaharkituta geratzen direnean edo matxuratzen direnean jarraitu beharreko **berrerabilpen-prozesu formala** definitu eta dokumentatu dugu. Sareko inbentario automatizatua (*GLPI*) baliatuz, ekipo bakoitzaren egoera eta bizi-zikloa kontrolatzen ditugu urrats hauen bidez:

![Ekonomia zirkularraren zikloa eta ekipo elektronikoen berrerabilpen-prozesua](img/ekonomia_zirkularra_berrerabilera.jpg)

*2. Irudia: Ekipo informatikoen bizi-zikloa luzatzeko eta berrerabiltzeko gure enpresan ezarritako ekonomia zirkularraren fluxua.*

1. **Inbentarioa eta Egoeraren Diagnostikoa:** Asteroko inbentario automatikoaren bidez, errendimendu baxua duten edo berritu beharreko ekipoak identifikatzen ditugu eta auditoria teknikoa egiten diegu.

2. **Osagaien Berreskurapena eta Konponketa (*Upgrading*):** Ekipo osoa baztertu beharrean, funtzionatzen duten piezak (RAM memoriak, SSD/HDD diskoak, elikatze-iturriak, kableatuak) berreskuratzen ditugu beste ordenagailu batzuk handitzeko eta konpontzeko.

3. **Sistema Arinen Instalazioa (*Repurposing*):** Bulegoko lan astunetarako balio ez duten ordenagailuei sistema eragile arinak (GNU/Linux banaketak) instalatzen dizkiegu, terminal arin, inprimaketa-zerbitzari edo proba-ingurune gisa berrerabiltzeko.

4. **Barne-esleipena edo Gizarte-dohaintza:** Enpresan erabilerarik ez duten baina funtzionalak diren ekipoak datuez guztiz garbitzen ditugu (ezabatze segurua) eta hezkuntza-zentroetara edo irabazi-asmorik gabeko elkarteetara bideratzen ditugu.

5. **Kudeatzaile Baimenduetara Bideratzea:** Konpondu edo berrerabili ezin diren osagaiak Hondakin Elektriko eta Elektronikoen (RAEE) kudeatzaile ofizialetara eramaten ditugu, lehengaiak behar bezala berreskuratzeko.

### 2.2. Ekipo Elektronikoen Osagaien Kutsadura Aztarnaren Azterketa

Ekipo informatikoen bizi-ziklo osoan (lehengaien erauzketa, fabrikazioa, erabilera eta hondakinen kudeaketa) sortzen den ingurumen-inpaktua ulertzeko, gailuen **osagai desberdinek sortzen duten kutsadura-aztarna** aztertu dugu:

![Osagai elektronikoen kutsadura-aztarna: plaka inprimatuak, txipak, bateriak eta disko gogorrak](img/osagaien_kutsadura_aztarna.jpg)

*3. Irudia: Aztertutako hardware-osagai nagusiak (PCB plakak, prozesadoreak, bateriak eta biltegiratze-unitateak) eta haien ingurumen-inpaktua.*

* **Zirkuitu Inprimatuen Plakak (PCB — Ama-plakak eta txartelak):**

  * *Osagai kutsatzaileak:* Beruna (soldaduretan), bromodun su-atzeratzaileak (BFR), berilioa eta metal astunak (kadmioa, merkurioa).

  * *Ingurumen-aztarna:* Errausten badira dioxina eta furano oso toxikoak askatzen dituzte airera; zabortegietan uzten badira, lurzorua eta lurpeko urak kutsatzen dituzte.

* **Prozesadoreak (CPU), Txipsetak eta Memoria Txipak:**

  * *Osagai kutsatzaileak:* Silizio ultra-purua, urrea, kobrea, galioa eta lur arraroak (tantaloa, neodimoa).

  * *Ingurumen-aztarna:* Haien fabrikazioak energia-kontsumo izugarria eta ur garbi kantitate handiak eskatzen ditu, baita azido eta disolbatzaile kimiko arriskutsuen erabilera ere.

* **Bateriak eta Elikatze-sistemak (Litio-ioizko bateriak, SAI/UPS berun-azidozko bateriak):**

  * *Osagai kutsatzaileak:* Litioa, kobaltoa, nikela, manganesoa eta beruna (SAI sistemetan).

  * *Ingurumen-aztarna:* Meatzaritzak ekosistemak suntsitzen ditu eta ur-erreserbak agortzen ditu. Gainera, gaizki kudeatuz gero, sute-arrisku handia eta lurzoruaren kutsadura kimikoa eragiten dituzte.

* **Biltegiratze Unitateak (HDD disko mekanikoak eta SSD unitateak):**

  * *Osagai kutsatzaileak:* HDD diskoek neodimo-imanak (lur arraroak) eta aluminio/beira plakak dituzte; SSD unitateek, berriz, flash memoria-txipak eta kobrezko pista konplexuak.

  * *Ingurumen-aztarna:* Lur arraroen erauzketak hondakin erradioaktibo txikiak eta lurzoruaren azidotzea sortzen ditu. Horregatik da funtsezkoa gure NAS sisteman RAID 5 eta Hot-Swap teknologiak erabiltzea, diskoen bizi-zikloa optimizatzeko.

* **Pantailak eta Monitoreak (LCD/LED):**

  * *Osagai kutsatzaileak:* Kristal likidoak, merkurioa (CCFL atzeko argiztapena duten pantaila zaharretan), indioa eta estainu oxidoa.

  * *Ingurumen-aztarna:* Merkurioa neurotoxina arriskutsua da eta kate trofikoan metatzen da behar bezala birziklatzen ez bada.

* **Karkasak, Kableatuak eta Plastikoak:**

  * *Osagai kutsatzaileak:* PVC (polibinil kloruroa), ftalatoak, ABS plastikoak eta kobrea.

  * *Ingurumen-aztarna:* PVC kableak erretzean azido klorhidrikoa eta gas toxikoak sortzen dira, eta plastikoak mikroplastiko bihurtzen dira naturan mendeetan zehar deskonposatu gabe.

> **Jasangarritasun Planaren Ondorio Orokorra:**
>
> ASG irizpideak aplikatuz, 2030 Agendako 17 GJHak gure azpiegitura teknologikoarekin lerrokatuz, eta ekipo elektronikoen berrerabilpen-prozesu arautua zein osagaien kutsadura-aztarnaren azterketa gauzatuz, enpresaren eraginkortasun operatiboa eta ingurumen-erantzukizuna uztartzea lortu dugu.