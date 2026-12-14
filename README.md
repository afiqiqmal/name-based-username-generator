# Name-Based Username Generator

[![tests](https://github.com/afiqiqmal/name-based-username-generator/actions/workflows/tests.yml/badge.svg)](https://github.com/afiqiqmal/name-based-username-generator/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/afiqiqmal/name-based-username-generator.svg)](https://packagist.org/packages/afiqiqmal/name-based-username-generator)
[![PHP Version](https://img.shields.io/packagist/php-v/afiqiqmal/name-based-username-generator.svg)](https://packagist.org/packages/afiqiqmal/name-based-username-generator)
[![License](https://img.shields.io/packagist/l/afiqiqmal/name-based-username-generator.svg)](LICENSE)

Generate usernames from people's real names in any culture and script.

```php
use Afiqiqmal\UsernameGenerator\UsernameGenerator;

$generator = UsernameGenerator::make();

$generator->generate('José María García');          // josegarcia
$generator->generate('Ahmad bin Abdullah');         // ahmadabdullah
$generator->generate('Tan Wei Ming');               // weimingtan
$generator->generate('王小明');                      // xiaomingwang
$generator->generate('김민준');                      // minjunkim
$generator->generate('Nguyễn Văn An');              // annguyen
$generator->generate('राहुल शर्मा');                  // rahulsharma
$generator->generate('محمد علي');                    // muhammadali

$generator->suggest('John Quincy Smith', 5);
// ['johnsmith', 'jsmith', 'johns', 'johnqsmith', 'smithjohn']

// With a separator
$generator->separator('.')->suggest('Ahmad Hakim bin Ismail', 3);
// ['ahmad.hakim', 'ahmad.ismail', 'a.hakim']
```

## Installation

```bash
composer require afiqiqmal/name-based-username-generator
```

Requires PHP 8.2+ with the `intl` and `mbstring` extensions. `intl` is included in most PHP builds, Laravel Forge, Laravel Herd and Docker's official PHP images (`docker-php-ext-install intl`), but some shared hosts leave it out: check with `php -m | grep intl`. For a host without it, the [Rust version](https://github.com/afiqiqmal/name-based-username-generator-rs) needs no system library.

## What it understands

| Input | Username | Why |
|---|---|---|
| `Dr. Martin Luther King Jr.` | `martinking` | Titles and suffixes are removed |
| `Tan Sri Dato' Haji Muhammad Ali bin Abu Bakar` | `muhammadali` | Malay honorifics; own given names before the father's name |
| `Ravi a/l Muthu` | `ravimuthu` | Malaysian Indian `a/l`, `a/p`, `s/o`, `d/o`; Iban `anak` |
| `Lee Kuan Yew` | `kuanyewlee` | Chinese, Korean and Vietnamese written in Latin letters, family name first |
| `Jason Tan Wei Ming` | `jasontan` | English name in front of a Chinese name |
| `Ludwig van Beethoven` | `ludwigvanbeethoven` | Particles stay with the family name (`van`, `de la`, `dos`, `von`, `al`…) |
| `Smith, John` | `johnsmith` | "Family, Given" is reordered |
| `Иванов Иван Иванович` | `ivanivanov` | Russian and Ukrainian forms with the patronymic last |
| `Mohammed bin Salman Al Saud` | `mohammedsalman` | Father's name without the grandfather's or tribe name |
| `Wang Bin` | `binwang` | "Bin" as a Chinese given name, not "son of" |
| `นายสมชาย ใจดี` | `somchaichaidi` | Thai in the official RTGS spelling; titles (นาย, นาง, นางสาว) with or without a space |
| `Budi Santoso, S.H., M.H.` | `budisantoso` | Degrees and post-nominals, including Indonesian ones |
| `Robert "Bob" Smith` | `robertsmith` | Nicknames in quotes or brackets are dropped |
| `Siobhán O'Brien` | `siobhanobrien` | Accents and apostrophes |
| `欧阳娜娜` | `nanaouyang` | Chinese surname split, including compound surnames |
| `김민준` | `minjunkim` | Korean surname split, customary spelling (Kim, Lee, Park) |
| `やまだ たろう` | `taroyamada` | Japanese, family name first, long vowels shortened |
| `山田太郎` | `taroyamada` | Common Japanese surnames and given names in kanji |
| `Nguyễn Văn An` | `annguyen` | Vietnamese detected as family name first |
| `阿诺德·施瓦辛格` | `anuodeshiwaxinge` | Foreign names written with `·` stay given name first |
| `Анна Иванова` | `annaivanova` | Cyrillic, Greek, Georgian, Armenian… via ICU |
| `कृष्ण चंद्र` | `krishnachandra` | Indic scripts with name-friendly spelling |
| `דוד כהן` | `davidcohen` | Common Arabic, Persian and Hebrew names |

## Examples

204 names from 72 cultures and scripts, all produced by this package with default settings unless the culture column says otherwise. Click a region to expand.

<details>
<summary><b>Europe and the Americas</b> (69 names)</summary>

| Culture | Name | `generate()` | `->separator('.')` |
|---|---|---|---|
| English | James Smith | `jamessmith` | `james.smith` |
| English | Emma Jones | `emmajones` | `emma.jones` |
| English | Amelia Taylor | `ameliataylor` | `amelia.taylor` |
| English with titles and suffixes | Dr. Robert Clark Jr. | `robertclark` | `robert.clark` |
| English with titles and suffixes | Dr. Margaret Allen Jr. | `margaretallen` | `margaret.allen` |
| English with titles and suffixes | Dr. Patricia Scott Jr. | `patriciascott` | `patricia.scott` |
| Irish and Scottish | Siobhán O'Brien | `siobhanobrien` | `siobhan.obrien` |
| Irish and Scottish | Niamh Ó Súilleabháin | `niamhosuilleabhain` | `niamh.osuilleabhain` |
| Irish and Scottish | Pádraig Doyle | `padraigdoyle` | `padraig.doyle` |
| Spanish | José García | `josegarcia` | `jose.garcia` |
| Spanish | Lucía González | `luciagonzalez` | `lucia.gonzalez` |
| Spanish | Carmen Ramírez | `carmenramirez` | `carmen.ramirez` |
| Spanish with particles | Diego de la Cruz | `diegodelacruz` | `diego.delacruz` |
| Spanish with particles | Camila de la Fuente | `camiladelafuente` | `camila.delafuente` |
| Spanish with particles | Gabriela del Pino | `gabrieladelpino` | `gabriela.delpino` |
| Portuguese and Brazilian | João Silva | `joaosilva` | `joao.silva` |
| Portuguese and Brazilian | Beatriz Pereira | `beatrizpereira` | `beatriz.pereira` |
| Portuguese and Brazilian | Larissa Gonçalves | `larissagoncalves` | `larissa.goncalves` |
| French | François Dubois | `francoisdubois` | `francois.dubois` |
| French | Chloé Rousseau | `chloerousseau` | `chloe.rousseau` |
| French | Théo Bonnet | `theobonnet` | `theo.bonnet` |
| German | Jürgen Müller | `jurgenmuller` | `jurgen.muller` |
| German | Maximilian Weber | `maximilianweber` | `maximilian.weber` |
| German | Jonas Groß | `jonasgross` | `jonas.gross` |
| Dutch | Daan de Jong | `daandejong` | `daan.dejong` |
| Dutch | Fleur van Dijk | `fleurvandijk` | `fleur.vandijk` |
| Dutch | Anouk Meijer | `anoukmeijer` | `anouk.meijer` |
| Italian | Giuseppe Rossi | `giusepperossi` | `giuseppe.rossi` |
| Italian | Giulia Bianchi | `giuliabianchi` | `giulia.bianchi` |
| Italian | Sofia Di Stefano | `sofiadistefano` | `sofia.distefano` |
| Polish | Łukasz Nowak | `lukasznowak` | `lukasz.nowak` |
| Polish | Małgorzata Kamiński | `malgorzatakaminski` | `malgorzata.kaminski` |
| Polish | Katarzyna Woźniak | `katarzynawozniak` | `katarzyna.wozniak` |
| Czech | Jiří Novák | `jirinovak` | `jiri.novak` |
| Czech | Lucie Procházka | `lucieprochazka` | `lucie.prochazka` |
| Czech | Kateřina Němec | `katerinanemec` | `katerina.nemec` |
| Hungarian (family name first), with `order(NameOrder::FamilyFirst)` | Nagy Gábor | `gabornagy` | `gabor.nagy` |
| Hungarian (family name first), with `order(NameOrder::FamilyFirst)` | Horváth Katalin | `katalinhorvath` | `katalin.horvath` |
| Hungarian (family name first), with `order(NameOrder::FamilyFirst)` | Németh Réka | `rekanemeth` | `reka.nemeth` |
| Scandinavian | Søren Hansen | `sorenhansen` | `soren.hansen` |
| Scandinavian | Ingrid Larsen | `ingridlarsen` | `ingrid.larsen` |
| Scandinavian | Freja Kristiansen | `frejakristiansen` | `freja.kristiansen` |
| Finnish | Mikko Korhonen | `mikkokorhonen` | `mikko.korhonen` |
| Finnish | Elina Hämäläinen | `elinahamalainen` | `elina.hamalainen` |
| Finnish | Päivi Järvinen | `paivijarvinen` | `paivi.jarvinen` |
| Balkan (Latin) | Luka Jovanović | `lukajovanovic` | `luka.jovanovic` |
| Balkan (Latin) | Jelena Ilić | `jelenailic` | `jelena.ilic` |
| Balkan (Latin) | Maja Popović | `majapopovic` | `maja.popovic` |
| Romanian | Andrei Popescu | `andreipopescu` | `andrei.popescu` |
| Romanian | Elena Dumitru | `elenadumitru` | `elena.dumitru` |
| Romanian | Bianca Rusu | `biancarusu` | `bianca.rusu` |
| Turkish | Mehmet Yılmaz | `mehmetyilmaz` | `mehmet.yilmaz` |
| Turkish | Fatma Çelik | `fatmacelik` | `fatma.celik` |
| Turkish | Elif Arslan | `elifarslan` | `elif.arslan` |
| Greek | Γιώργος Παπαδόπουλος | `giorgospapadopoulos` | `giorgos.papadopoulos` |
| Greek | Ελένη Βασιλείου | `elenivasileiou` | `eleni.vasileiou` |
| Greek | Σοφία Δημητρίου | `sofiadimitriou` | `sofia.dimitriou` |
| Russian | Дмитрий Иванов | `dmitryivanov` | `dmitry.ivanov` |
| Russian | Юлия Соколов | `yuliyasokolov` | `yuliya.sokolov` |
| Russian | Екатерина Морозов | `ekaterinamorozov` | `ekaterina.morozov` |
| Ukrainian | Олександр Шевченко | `oleksandrshevchenko` | `oleksandr.shevchenko` |
| Ukrainian | Андрій Кравченко | `andriykravchenko` | `andriy.kravchenko` |
| Ukrainian | Віктор Руденко | `viktorrudenko` | `viktor.rudenko` |
| Georgian | გიორგი ბერიძე | `giorgiberidze` | `giorgi.beridze` |
| Georgian | თამარ ლომიძე | `tamarlomidze` | `tamar.lomidze` |
| Georgian | მარიამ ტაბიძე | `mariamtabidze` | `mariam.tabidze` |
| Armenian | Արամ Խաչատրյան | `aramkhachatryan` | `aram.khachatryan` |
| Armenian | Լուսինե Պետրոսյան | `lusinepetrosyan` | `lusine.petrosyan` |
| Armenian | Անահիտ Ղազարյան | `anahitghazaryan` | `anahit.ghazaryan` |

</details>

<details>
<summary><b>Middle East and Africa</b> (34 names)</summary>

| Culture | Name | `generate()` | `->separator('.')` |
|---|---|---|---|
| Arabic (Latin letters) | Mohammed Al-Sayed | `mohammedalsayed` | `mohammed.alsayed` |
| Arabic (Latin letters) | Aisha Al-Farsi | `aishaalfarsi` | `aisha.alfarsi` |
| Arabic (Latin letters) | Noor Saleh | `noorsaleh` | `noor.saleh` |
| Arabic script | محمد حسن | `muhammadhassan` | `muhammad.hassan` |
| Arabic script | عمر محمود | `omarmahmoud` | `omar.mahmoud` |
| Arabic script | مريم المصري | `maryamalmasri` | `maryam.almasri` |
| Arabic script with bin | محمد بن عبدالله | `muhammadabdullah` | `muhammad.abdullah` |
| Arabic script with bin | عمر بن كريم | `omarkarim` | `omar.karim` |
| Arabic script with bin | فيصل بن سعد | `faisalsaad` | `faisal.saad` |
| Persian | رضا حسینی | `rezahosseini` | `reza.hosseini` |
| Persian | علی کریمی | `alikarimi` | `ali.karimi` |
| Persian | پریسا رحیمی | `parisarahimi` | `parisa.rahimi` |
| Hebrew | דוד כהן | `davidcohen` | `david.cohen` |
| Hebrew | שרה ביטון | `sarahbiton` | `sarah.biton` |
| Hebrew | יונתן שפירא | `yonatanshapira` | `yonatan.shapira` |
| Yoruba | Oluwaseun Adéyẹmí | `oluwaseunadeyemi` | `oluwaseun.adeyemi` |
| Yoruba | Babatunde Adewale | `babatundeadewale` | `babatunde.adewale` |
| Yoruba | Ayọ̀dèjì Ọlawale | `ayodejiolawale` | `ayodeji.olawale` |
| Igbo | Chinedu Okafor | `chineduokafor` | `chinedu.okafor` |
| Igbo | Chiamaka Okeke | `chiamakaokeke` | `chiamaka.okeke` |
| Igbo | Nneka Onyeka | `nnekaonyeka` | `nneka.onyeka` |
| Hausa | Aminu Abubakar | `aminuabubakar` | `aminu.abubakar` |
| Hausa | Zainab Usman | `zainabusman` | `zainab.usman` |
| Hausa | Aishatu Sule | `aishatusule` | `aishatu.sule` |
| Kenyan | Wanjiru Kenyatta | `wanjirukenyatta` | `wanjiru.kenyatta` |
| Kenyan | Otieno Ochieng | `otienoochieng` | `otieno.ochieng` |
| Kenyan | Omondi Njoroge | `omondinjoroge` | `omondi.njoroge` |
| Ethiopian | Abebe Bikila | `abebebikila` | `abebe.bikila` |
| Ethiopian | Selamawit Bekele | `selamawitbekele` | `selamawit.bekele` |
| Ethiopian | Hiwot Mengistu | `hiwotmengistu` | `hiwot.mengistu` |
| South African | Thabo Mokoena | `thabomokoena` | `thabo.mokoena` |
| South African | Lerato Ndlovu | `leratondlovu` | `lerato.ndlovu` |
| South African | Thandiwe Botha | `thandiwebotha` | `thandiwe.botha` |
| Amharic script | አበበ ቢቂላ | `abababiqila` | `ababa.biqila` |

</details>

<details>
<summary><b>South Asia</b> (22 names)</summary>

| Culture | Name | `generate()` | `->separator('.')` |
|---|---|---|---|
| Hindi | राहुल शर्मा | `rahulsharma` | `rahul.sharma` |
| Hindi | सुनीता कुमार | `sunitakumar` | `sunita.kumar` |
| Hindi | नेहा वर्मा | `nehaverma` | `neha.verma` |
| Indian (Latin letters) | Aarav Sharma | `aaravsharma` | `aarav.sharma` |
| Indian (Latin letters) | Ananya Reddy | `ananyareddy` | `ananya.reddy` |
| Indian (Latin letters) | Diya Mehta | `diyamehta` | `diya.mehta` |
| Tamil (Latin letters) | Murugan Subramaniam | `murugansubramaniam` | `murugan.subramaniam` |
| Tamil (Latin letters) | Divya Ramasamy | `divyaramasamy` | `divya.ramasamy` |
| Tamil (Latin letters) | Arun Annamalai | `arunannamalai` | `arun.annamalai` |
| Pakistani | Muhammad Khan | `muhammadkhan` | `muhammad.khan` |
| Pakistani | Sana Butt | `sanabutt` | `sana.butt` |
| Pakistani | Mahnoor Abbasi | `mahnoorabbasi` | `mahnoor.abbasi` |
| Bangladeshi | Rahim Rahman | `rahimrahman` | `rahim.rahman` |
| Bangladeshi | Nasrin Chowdhury | `nasrinchowdhury` | `nasrin.chowdhury` |
| Bangladeshi | Farzana Talukder | `farzanatalukder` | `farzana.talukder` |
| Sri Lankan | Nuwan Perera | `nuwanperera` | `nuwan.perera` |
| Sri Lankan | Chamari Wickramasinghe | `cwickramasinghe` | `c.wickramasinghe` |
| Sri Lankan | Sanduni Rajapaksa | `sandunirajapaksa` | `sanduni.rajapaksa` |
| Tamil script | முருகன் சுப்பிரமணியம் | `msuppiramaniyam` | `m.suppiramaniyam` |
| Bengali script | অমিত রায় | `amitray` | `amit.ray` |
| Telugu script | వెంకట రెడ్డి | `venkatareddi` | `venkata.reddi` |
| Punjabi (Gurmukhi) script | ਹਰਪ੍ਰੀਤ ਸਿੰਘ | `harapritsingh` | `haraprit.singh` |

</details>

<details>
<summary><b>East Asia</b> (35 names)</summary>

| Culture | Name | `generate()` | `->separator('.')` |
|---|---|---|---|
| Chinese | 王伟 | `weiwang` | `wei.wang` |
| Chinese | 陈敏 | `minchen` | `min.chen` |
| Chinese | 吴建华 | `jianhuawu` | `jianhua.wu` |
| Chinese compound surnames | 欧阳伟 | `weiouyang` | `wei.ouyang` |
| Chinese compound surnames | 东方敏 | `mindongfang` | `min.dongfang` |
| Chinese compound surnames | 令狐建华 | `jianhualinghu` | `jianhua.linghu` |
| Taiwanese (traditional characters) | 陳志明 | `zhimingchen` | `zhiming.chen` |
| Taiwanese (traditional characters) | 李美玲 | `meilingli` | `meiling.li` |
| Taiwanese (traditional characters) | 蔡雅婷 | `yatingcai` | `yating.cai` |
| Malaysian and Singaporean Chinese | Tan Wei Ming | `weimingtan` | `weiming.tan` |
| Malaysian and Singaporean Chinese | Ng Siew Mei | `siewmeing` | `siewmei.ng` |
| Malaysian and Singaporean Chinese | Goh Li Ying | `liyinggoh` | `liying.goh` |
| English name with Chinese name | Jason Tan Mei Ling | `jasontan` | `jason.tan` |
| English name with Chinese name | Jasmine Ng Mei Ling | `jasmineng` | `jasmine.ng` |
| English name with Chinese name | Rachel Goh Mei Ling | `rachelgoh` | `rachel.goh` |
| Hong Kong Cantonese | Chan Ka Ming | `kamingchan` | `kaming.chan` |
| Hong Kong Cantonese | Leung Siu Fung | `siufungleung` | `siufung.leung` |
| Hong Kong Cantonese | Tsang Pui Shan | `puishantsang` | `puishan.tsang` |
| Korean | 김서준 | `seojunkim` | `seojun.kim` |
| Korean | 정하은 | `haeunjung` | `haeun.jung` |
| Korean | 장예준 | `yejunjang` | `yejun.jang` |
| Korean (Latin letters) | Kim Min-jun | `minjunkim` | `minjun.kim` |
| Korean (Latin letters) | Jung Ha-eun | `haeunjung` | `haeun.jung` |
| Korean (Latin letters) | Jang Soo-ah | `sooahjang` | `sooah.jang` |
| Japanese (kana) | さとう たろう | `tarosato` | `taro.sato` |
| Japanese (kana) | わたなべ さくら | `sakurawatanabe` | `sakura.watanabe` |
| Japanese (kana) | こばやし あおい | `aoikobayashi` | `aoi.kobayashi` |
| Japanese (kanji) | 佐藤 花子 | `hanakosato` | `hanako.sato` |
| Japanese (kanji) | 長谷川一郎 | `ichirohasegawa` | `ichiro.hasegawa` |
| Japanese (katakana) | サトウ タロウ | `tarosato` | `taro.sato` |
| Japanese (katakana) | ワタナベ サクラ | `sakurawatanabe` | `sakura.watanabe` |
| Japanese (katakana) | コバヤシ アオイ | `aoikobayashi` | `aoi.kobayashi` |
| Japanese (Latin letters, Western order) | Hiroshi Tanaka | `hiroshitanaka` | `hiroshi.tanaka` |
| Japanese (Latin letters, Western order) | Sakura Ito | `sakuraito` | `sakura.ito` |
| Japanese (Latin letters, Western order) | Aoi Kato | `aoikato` | `aoi.kato` |

</details>

<details>
<summary><b>Southeast Asia and Malaysia</b> (44 names)</summary>

| Culture | Name | `generate()` | `->separator('.')` |
|---|---|---|---|
| Vietnamese (male) | Nguyễn Văn An | `annguyen` | `an.nguyen` |
| Vietnamese (male) | Hoàng Văn Dũng | `dunghoang` | `dung.hoang` |
| Vietnamese (male) | Võ Văn Phúc | `phucvo` | `phuc.vo` |
| Vietnamese (female) | Đỗ Thị Lan | `lando` | `lan.do` |
| Vietnamese (female) | Lý Thị Linh | `linhly` | `linh.ly` |
| Vietnamese (female) | Mai Thị Hà | `hamai` | `ha.mai` |
| Vietnamese (no accents) | Nguyen Van An | `annguyen` | `an.nguyen` |
| Vietnamese (no accents) | Hoang Van Dung | `dunghoang` | `dung.hoang` |
| Vietnamese (no accents) | Vo Van Phuc | `phucvo` | `phuc.vo` |
| Thai | สมชาย ใจดี | `somchaichaidi` | `somchai.chaidi` |
| Thai | ยิ่งลักษณ์ ชินวัตร | `yinglakchinwat` | `yinglak.chinwat` |
| Thai (Latin letters) | Somchai Jaidee | `somchaijaidee` | `somchai.jaidee` |
| Thai (Latin letters) | Siriporn Chaiyaporn | `siripornchaiyaporn` | `siriporn.chaiyaporn` |
| Thai (Latin letters) | Nattaya Sukhum | `nattayasukhum` | `nattaya.sukhum` |
| Indonesian | Budi Santoso | `budisantoso` | `budi.santoso` |
| Indonesian | Dewi Kusuma | `dewikusuma` | `dewi.kusuma` |
| Indonesian | Ayu Lestari | `ayulestari` | `ayu.lestari` |
| Filipino | Jericho Reyes | `jerichoreyes` | `jericho.reyes` |
| Filipino | Maricel Garcia | `maricelgarcia` | `maricel.garcia` |
| Filipino | Liza Villanueva | `lizavillanueva` | `liza.villanueva` |
| Malay (bin) | Ahmad bin Ismail | `ahmadismail` | `ahmad.ismail` |
| Malay (bin) | Azman bin Ibrahim | `azmanibrahim` | `azman.ibrahim` |
| Malay (bin) | Amir bin Hamid | `amirhamid` | `amir.hamid` |
| Malay (two given names, binti) | Nur Aisyah binti Ahmad | `nuraisyah` | `nur.aisyah` |
| Malay (two given names, binti) | Farah Nadia binti Mahmud | `farahnadia` | `farah.nadia` |
| Malay (two given names, binti) | Intan Syafiqah binti Abu Bakar | `intansyafiqah` | `intan.syafiqah` |
| Malay (with titles) | Dato' Sri Haji Ahmad bin Haji Ismail | `ahmadismail` | `ahmad.ismail` |
| Malay (with titles) | Dato' Sri Haji Azman bin Haji Ibrahim | `azmanibrahim` | `azman.ibrahim` |
| Malay (with titles) | Dato' Sri Haji Amir bin Haji Hamid | `amirhamid` | `amir.hamid` |
| Malay (prefixes skipped), with `skipNamePrefixes()` | Mohd Ahmad bin Wan Ismail | `ahmadismail` | `ahmad.ismail` |
| Malay (prefixes skipped), with `skipNamePrefixes()` | Mohd Azman bin Wan Ibrahim | `azmanibrahim` | `azman.ibrahim` |
| Malay (prefixes skipped), with `skipNamePrefixes()` | Mohd Amir bin Wan Hamid | `amirhamid` | `amir.hamid` |
| Malaysian Indian | Ravi a/l Muthu | `ravimuthu` | `ravi.muthu` |
| Malaysian Indian | Kumar a/l Arumugam | `kumararumugam` | `kumar.arumugam` |
| Malaysian Indian | Mohan a/l Gopal | `mohangopal` | `mohan.gopal` |
| Malaysian Indian (a/p) | Kavitha a/p Muthu | `kavithamuthu` | `kavitha.muthu` |
| Malaysian Indian (a/p) | Lakshmi a/p Arumugam | `lakshmiarumugam` | `lakshmi.arumugam` |
| Malaysian Indian (a/p) | Revathi a/p Gopal | `revathigopal` | `revathi.gopal` |
| Iban and Bidayuh (Sarawak) | Christopher anak Jimbun | `christopherjimbun` | `christopher.jimbun` |
| Iban and Bidayuh (Sarawak) | Melissa anak Unggang | `melissaunggang` | `melissa.unggang` |
| Iban and Bidayuh (Sarawak) | Agnes anak Mering | `agnesmering` | `agnes.mering` |
| Kadazan-Dusun (Sabah) | Joanna Kitingan | `joannakitingan` | `joanna.kitingan` |
| Kadazan-Dusun (Sabah) | Bernard Dompok | `bernarddompok` | `bernard.dompok` |
| Kadazan-Dusun (Sabah) | Ewon Kiandee | `ewonkiandee` | `ewon.kiandee` |

</details>

When every pattern is longer than 20 characters, a shorter pattern is used (`Chamari Wickramasinghe` → `cwickramasinghe`). Raise the limit with `length()`.

## Malaysian names

Names with `bin`, `binti`, `bte`, `a/l`, `a/p`, `s/o`, `d/o` or `anak` are *patronymic*: what follows is the father's name, not a family name. For these, the person's own given names come first:

| Input | `->separator('.')` | `->separator('.')->skipNamePrefixes()` |
|---|---|---|
| `Ahmad Hakim bin Ismail` | `ahmad.hakim` | `ahmad.hakim` |
| `Mohd Faizal bin Ahmad` | `mohd.faizal` | `faizal.ahmad` |
| `Muhammad Amirul Hakim bin Zulkifli` | `muhammad.zulkifli` | `amirul.hakim` |
| `Wan Ahmad Faris bin Wan Ismail` | `wan.ahmad.faris` | `ahmad.faris` |
| `Syed Muhammad Danial bin Syed Abdullah` | `syed.muhammad.danial` | `danial.abdullah` |
| `Siti Nurhaliza binti Tarudin` | `siti.nurhaliza` | `siti.nurhaliza` |
| `Kavitha a/p Subramaniam` | `kavitha.subramaniam` | `kavitha.subramaniam` |
| `Tan Wei Ming` | `weiming.tan` | `weiming.tan` |

`skipNamePrefixes()` leaves out Mohd, Muhammad (and spellings), Md, Wan, Nik, Syed, Sharifah, Tengku, Tunku, Raja, Megat, Puteri, Che, Abang, Awang, Dayang, Awangku, Pengiran and Tuan, as long as another name follows (see `UsernameGenerator::NAME_PREFIXES`). Nur, Nurul and Siti are kept: they are part of the name.

Change the order for patronymic names with `patronymicPatterns([...])`. `patterns([...])` sets both lists.

## Handling collisions

When a username is already used, the generator moves on to the next candidate. Tell it which usernames exist with a callback.

### Check one at a time

```php
$generator = UsernameGenerator::make()
    ->separator('.')
    ->taken(fn (string $username) => User::where('username', $username)->exists());

$generator->generate('Ahmad Hakim bin Ismail');
```

With `ahmad.hakim`, `ahmad.ismail` and `a.hakim` already taken, the candidates are tried in this order, and the first free one is returned:

```
hakim.ahmad, ahmad.h, hakim, ahmad, ahmad.i, ahi,          ← other patterns
ahmad.hakim1, ahmad.hakim2, … ahmad.hakim9,                 ← the best pattern with 1–9
ahmad.hakim + 2 random digits, then 3, then 4…              ← random numbers
```

### Check in batches

`takenIn` receives up to 10 candidates and returns the ones already used: one database query instead of ten.

```php
$generator = UsernameGenerator::make()->takenIn(
    fn (array $candidates) => User::whereIn('username', $candidates)->pluck('username')
);
```

### Go straight to numbers

To get `ahmad.hakim1` instead of `hakim.ahmad`, give a single pattern. Call `patterns()` first: it also replaces the list for bin/binti names.

```php
UsernameGenerator::make()
    ->separator('.')
    ->patterns(['{first}{sep}{last}'])              // all other names
    ->patronymicPatterns(['{first}{sep}{middle}'])  // names with bin, binti, a/l, a/p…
    ->taken(fn ($u) => User::where('username', $u)->exists())
    ->generate('Ahmad Hakim bin Ismail');           // ahmad.hakim1, or ahmad.hakim2 if that's taken too
```

### Let the user choose

`suggest()` returns several free usernames, for example to show as choices on a sign-up form:

```php
$generator->suggest('Ahmad Hakim bin Ismail', 5);
// ['hakim.ahmad', 'ahmad.h', 'hakim', 'ahmad', 'ahmad.i'] when the three above are taken
```

### When nothing is free

After `maxAttempts` candidates (default 100) it throws `Exceptions\UsernameUnavailableException`:

```php
use Afiqiqmal\UsernameGenerator\Exceptions\UsernameUnavailableException;

try {
    $username = $generator->maxAttempts(200)->generate($name);
} catch (UsernameUnavailableException $e) {
    // ask the user to choose a username
}
```

### Two sign-ups at the same moment

Checking and saving are separate steps, so two people signing up at once can be given the same username. Put a unique index on the column, and generate again if saving fails. Laravel's `retry()` runs the whole closure again, so each attempt checks for a fresh free username:

```php
// migration
$table->string('username')->unique();

// sign-up
$user = retry(3, fn () => User::create([
    ...$data,
    'username' => $generator->generate($data['name']),
]));
```

## Many names at once

For an import, `generateMany()` gives every name its own username, different from the others in the batch and from those taken. Keys are kept:

```php
$usernames = $generator->separator('.')
    ->takenIn(fn (array $candidates) => User::whereIn('username', $candidates)->pluck('username')->all())
    ->generateMany($rows->pluck('name', 'id'));
// [17 => 'ahmad.hakim', 18 => 'a.hakim', 19 => 'siti.aminah', …]
```

Usernames given earlier in the batch are known without asking the database again, so save the rows after the whole batch is generated.

## Separate name fields

When your form asks for the given name and the family name separately, pass both. Which part is the family name is then not guessed:

```php
$generator->generate(['given' => 'Ahmad Hakim', 'family' => 'Ismail']);       // ahmadismail
$generator->generate(['given' => 'Ahmad Hakim', 'family' => 'bin Ismail']);   // ahmadhakim
$generator->generate(['given' => 'Wei Ming', 'family' => 'Tan']);             // weimingtan
$generator->generate(['given' => 'László', 'family' => 'Nagy']);              // laszlonagy
$generator->generate(['given' => 'Lee', 'family' => 'Kim']);                  // leekim
$generator->generate(['given' => 'Dr. John', 'family' => 'Smith, PhD']);      // johnsmith

$generator->generate([
    'given' => $request->input('first_name'),
    'family' => $request->input('last_name'),  // may be empty or null
]);
```

`suggest()` and `parse()` take the same array. Titles and degrees are still removed, a family name starting with `bin`, `binti` or `a/l` is a father's name, and a Chinese, Korean, Japanese or Vietnamese given name keeps all its syllables. Any other key than `given` and `family` throws an `InvalidArgumentException`.

## Checking a username someone typed

When people may choose their own username, `check()` applies the same rules as generated ones and suggests free ones when theirs can't be used:

```php
$check = $generator->separator('.')->check($request->input('username'), $request->input('name'));

$check->username;     // 'ahmad.hakim': trimmed and lowercase, as it would be saved
$check->available;    // false
$check->problems;     // ['"ahmad.hakim" is already taken.']
$check->suggestions;  // ['ahmad.hakim1', 'ahmad.hakim2', 'ahmad.hakim3', 'ahmad.hakim4', 'ahmad.hakim5']
```

| Typed | Problem |
|---|---|
| `ahmad hakim` | Use only letters a-z, digits, ".", "_" and "-"; remove spaces. |
| `ab` | Use at least 3 characters; this has 2. |
| `ahmad.hakim.the.great.one` | Use at most 20 characters; this has 25. |
| `.ahmad..` | Start and end with a letter or digit. Don't put ".", "_" or "-" next to each other. |
| `admin` | "admin" is reserved. |

Every problem is listed, so a form can show them all at once. Suggestions start with the typed username cleaned up (`ahmad hakim` → `ahmadhakim`) and with numbers added, then come from the name when you pass one. The length, reserved words and `taken` callbacks are the generator's. Letters, digits, `.`, `_` and `-` are allowed whatever the separator.

## Email addresses

```php
$generator->separator('.')->email('Ahmad Hakim bin Ismail', 'example.com');  // ahmad.hakim@example.com
$generator->separator('.')->suggestEmails('Tan Wei Ming', 'example.com', 3);
// ['weiming.tan@example.com', 'w.tan@example.com', 'weiming.t@example.com']
```

The `taken` and `takenIn` callbacks receive whole addresses, so they can query the email column directly:

```php
$generator->takenIn(fn (array $addresses) => User::whereIn('email', $addresses)->pluck('email')->all())
    ->email($name, 'example.com');
```

## Display names and initials

The name a person goes by, for a profile or a greeting, and initials for an avatar:

| Name | `displayName()` | `initials()` |
|---|---|---|
| Muhammad Amirul Hakim bin Zulkifli | Amirul Hakim | AH |
| DR. JOHN QUINCY SMITH | John Smith | JS |
| ludwig van beethoven | Ludwig van Beethoven | LV |
| Tan Wei Ming | Tan Wei Ming | TW |
| 山田 太郎 | 山田太郎 | YT |
| 김민준 | 김민준 | KM |
| Иванов Иван Иванович | Иван Иванов | II |

Titles, middle names, the father's name and prefixes such as Muhammad and Mohd are left out (a name that is only a prefix and one more word, like Muhammad Ali, is kept whole). The name stays in its own script, family name first where it is written that way. Words in all capitals or all lowercase are capitalized; mixed case such as `McDonald` is kept. `initials($name, 3)` gives up to three letters (`JQS`).

## From an email address

```php
UsernameGenerator::nameFromEmail('ahmad_hakim92+news@example.com'); // 'Ahmad Hakim'

$generator->generate(UsernameGenerator::nameFromEmail($email));
```

## Options

Every option returns a new generator; the original is unchanged.

```php
UsernameGenerator::make()
    ->separator('.')                 // '', '.', '_' or '-' (default '')
    ->length(3, 20)                  // shortest and longest username (default 3 and 20)
    ->minLength(3)                   // or one at a time
    ->maxLength(20)
    ->maxAttempts(100)               // default 100
    ->reserved(['admin', 'root'])    // replaces the default reserved list
    ->fallback('member')             // base when nothing usable is left of the name (default 'user')
    ->skipNamePrefixes()             // leave out Mohd, Muhammad, Wan, Syed… (default off)
    ->order(NameOrder::FamilyFirst)  // Auto (default), GivenFirst or FamilyFirst
    ->chineseDialect(ChineseDialect::Hokkien)  // Mandarin (default), Hokkien or Cantonese
    ->blockedWords(['badword'])      // replaces the default offensive-word list; [] turns it off
    ->patterns(['{first}{sep}{last}', '{f}{sep}{last}'])
    ->patronymicPatterns(['{first}{sep}{middle}', '{first}{sep}{last}']);
```

### Length

Candidates longer than the maximum are skipped rather than cut, so a long name falls through to a shorter pattern (`Muhammad Amirul Hakim bin Zulkifli` gives `muhammad.zulkifli`, not `muhammad.amirul.hak`). Only when every pattern is too long is the best one cut to the maximum. Names shorter than the minimum get digits added until they reach it (`Li Na` with `length(8, 20)` gives `nali` plus four digits).

### Patterns

| Placeholder | `John Quincy Smith` |
|---|---|
| `{first}` | `john` |
| `{last}` | `smith` |
| `{middle}` | `quincy` (all middle names, joined by the separator) |
| `{f}` `{m}` `{l}` | `j` `q` `s` |
| `{initials}` | `jqs` |
| `{sep}` | the configured separator |

A pattern is skipped when a placeholder it uses is empty (for example `{last}` for a mononym like `Björk`). The default patterns are in `UsernameGenerator::DEFAULT_PATTERNS`.

### Name order

`NameOrder::Auto` treats these as family name first:

- Chinese, Japanese and Korean script.
- Vietnamese, recognised by its letters (`Nguyễn`) or a Vietnamese surname followed by syllables (`Nguyen Van An`).
- Chinese and Korean in Latin letters: a known surname followed only by single syllables (`Tan Wei Ming`, `Lee Kuan Yew`, `Kim Min-jun`, `Wong Kar-Wai`). `Lee Smith` and `Kim Kardashian` stay given name first, because Smith and Kardashian aren't syllables.

Everything else is given name first. Hungarian `Nagy János` can't be told apart from a Western name: pass `NameOrder::FamilyFirst` when you know, or [the parts separately](#separate-name-fields).

### Chinese surnames in Hokkien or Cantonese

Malaysian and Singaporean Chinese usually spell their surname the Hokkien or Cantonese way, not in Mandarin pinyin. Names in Chinese characters can follow that:

| Name | Mandarin (default) | `ChineseDialect::Hokkien` | `ChineseDialect::Cantonese` |
|---|---|---|---|
| 陈小明 | `xiaomingchen` | `xiaomingtan` | `xiaomingchan` |
| 林志玲 | `zhilinglin` | `zhilinglim` | `zhilinglam` |
| 黄伟 | `weihuang` | `weing` | `weiwong` |
| 張學友 | `xueyouzhang` | `xueyouteo` | `xueyoucheong` |

About 80 common surnames are covered, in simplified and traditional characters. The given name stays in pinyin, and names already written in Latin letters (`Tan Wei Ming`) are not changed. Families differ, so when people type their name in Latin letters too, that spelling is the one to use.

### Offensive words

Usernames that start or end with an offensive word, in English, Malay, Indonesian, Hokkien, Cantonese or Tamil, are skipped. Each part between separators and digits is checked, and the letters together (`a.nal`):

- `Ana Lopez` gives `alopez`, not `analopez`; with a dot, `ana.lopez` is fine.
- Words inside a name are not touched: `susan.allen`, `katarzyna.zielinski`.
- Words in the person's own name are allowed: `Dick Smith` keeps `dicksmith`.

`check()` reports them too (`Choose a username without offensive words.`), reading digits as letters (`sh1t`). A list can't catch every spelling (`xfuckx` gets through), so keep a way for users to report a username. `DEFAULT_BLOCKED_WORDS` has the list; `blockedWords()` replaces it.

### Parsing only

```php
$name = UsernameGenerator::make()->parse('Muhammad Ali bin Abu Bakar');

$name->given;       // 'Muhammad'
$name->middle;      // ['Ali']
$name->family;      // 'Abu Bakar'
$name->patronymic;  // true
```

## Limitations

- **Japanese kanji**: about 200 common surnames and 180 given names have their Japanese reading (`山田太郎` → `taroyamada`). Other kanji are read with Chinese pronunciations (`西園寺` → `xiyuansi`), and a given name is read as Japanese only after one of those surnames. Kana are always correct.
- **Arabic, Urdu and Hebrew** are written without most vowels. About 150 common names are spelt properly; others come out as consonants (`mhmd`-style).
- **Thai** follows the official RTGS spelling (`ใจดี` → `chaidi`), which can differ from the spelling a family uses in English (`Jaidee`). Thai doesn't write every vowel, so they are inferred; a few names come out differently from a dictionary (`ธนพล` → `thonphon`, not `thanaphon`).
- **Tamil, Telugu, Gujarati, Malayalam, Amharic and Burmese** follow ICU's letter-by-letter transliteration, which can differ from the spelling people use in English. The usernames are always valid, just not always the familiar spelling.
- **Khmer, Lao, Sinhala, Tibetan, Javanese, Cherokee, Inuktitut, Yi and Tifinagh** can't be transliterated by ICU, so the fallback (`user1`, `user2`…) is used. Ask for an email address or a name in Latin letters instead.
- **Ukrainian** is recognised by the letters і, ї, є and ґ. A word without them (`Дмитро`) is romanized as Russian (`dmitro`, not `dmytro`).
- **Mongolian** follows Russian spelling for shared letters (`Энхжаргал` → `enkhzhargal`, not `enkhjargal`).
- **Spanish double surnames** (`García Márquez`) can't be told apart from a middle name plus surname: the last word is used as the family name. Pass [the parts separately](#separate-name-fields) to keep both.

## Similar packages

[taylornetwork/laravel-username-generator](https://github.com/taylornetwork/laravel-username-generator) and [luilliarcec/laravel-username-generator](https://github.com/luilliarcec/laravel-username-generator) are Laravel-specific and strip accents from Latin names. This package has no framework dependency, and handles name order, patronymics, titles and non-Latin scripts.

## Testing

The tests check 6,910 names from 68 cultures exactly (every given name combined with every family name, at least 100 per culture, in `tests/Fixtures/world-names.php`), and 1,100 more in 11 other scripts for valid output (`tests/Fixtures/other-scripts.php`).

```bash
composer test
```

## License

MIT. See [LICENSE](LICENSE).
