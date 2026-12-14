# Changelog

[English](CHANGELOG.md) | Français

## Non publié

- Documenter que Ghostscript 10.06.0 et les versions suivantes n’exposent plus de filtre PostScript `JPXDecode` ni `JBIG2Decode` : l’amont a retiré leur interface PostScript sans le mentionner dans ses notes de version. L’adaptateur natif signale déjà l’absence du filtre avant de lire l’image ; la sélection automatique décode donc toute image JPEG 2000 et JBIG2 avec le moteur PHP facultatif ; les fixtures de qualification donnent des plans identiques avec l’un ou l’autre moteur. Sans `pdftoolkit/pdf-codecs`, ces images lèvent `CodecUnavailable` avec sa commande d’installation. Le JPEG passe toujours par Ghostscript. Le code et les limites de la bibliothèque sont inchangés.
- Faire suivre aux tests natifs et à l’oracle des codecs d’image les filtres qu’expose le Ghostscript installé, énumérés indépendamment du contrôle de l’adaptateur. `--require-native` accepte désormais l’ensemble exact des filtres d’image natifs exigés : un contrôle sur Ghostscript 10.06.0 qualifie ainsi le repli PHP de chaque profil JPEG 2000 et JBIG2, tandis que l’option seule exige toujours les trois filtres.
- Exécuter aussi les contrôles de qualité sur Ubuntu 26.04 avec PHP 8.5 et son Ghostscript 10.06.0. Ce job n’exige que le décodage JPEG natif et vérifie le repli PHP de chaque profil JPEG 2000 et JBIG2, tandis que les jobs Ubuntu 24.04 exigent toujours les trois filtres natifs.

## 0.8.2 - 2026-12-12

- Accepter, lors de l’inspection d’une image pour le moteur natif, les segments JPEG Adobe APP14 qui portent des octets d’application après leurs douze octets définis. Ces images, écrites par des éditeurs d’images pour les fichiers progressifs, étaient rejetées comme malformées dès que Ghostscript était disponible, sans repli PHP. La transformation reste lue à sa position définie ; un segment trop court pour la contenir reste malformé.
- Exiger `pdftoolkit/pdf-codecs:^0.1.2` pour les contrôles de développement, afin que le moteur PHP optionnel accepte les mêmes segments. Ajouter le fichier encodé indépendamment aux comparaisons réelles Pillow/libjpeg et Poppler des deux moteurs, qui vérifient désormais aussi le moteur ayant décodé chaque fichier. Les API publiques et les limites sont inchangées.
- Mettre à jour la dépendance de développement verrouillée `symfony/filesystem` vers 7.4.26 pour corriger [GHSA-6prc-h956-hxjq](https://github.com/symfony/symfony/security/advisories/GHSA-6prc-h956-hxjq). Seul l’outil de formatage la requiert ; le code de production n’est pas concerné.
- Épingler le flux de qualité sur l’image Ubuntu 24.04 qualifiée. Ghostscript 10.06.0, installé par les images plus récentes, n’expose plus les filtres PostScript `JPXDecode` et `JBIG2Decode` qu’exigent les contrôles natifs. La sélection et les limites de la bibliothèque sont inchangées.

## 0.8.1 — 2026-11-02

- Utiliser le nom Composer canonique `pdftoolkit/pdf:^0.12.2` et les dépendances stables migrées. Conserver les namespaces PHP, API et comportements existants.
- Documenter la migration des exigences applicatives en français et en anglais ; conserver les anciennes versions et leurs preuves.
- Adapter le chemin du générateur de validation hybride au nouveau répertoire Composer, sans modifier les fixtures.

## 0.8.0 - 2026-11-02

- Ajouter un modèle d’inspection source immuable et borné, indépendant de la dérivation HTML : balises originales, propriétés typées, identités pages/objets, espaces de noms, correspondances de rôles et métadonnées des fichiers associés.
- Préserver chaînes d’octets, précision entière et chaînes physiques de références ; exposer références manquantes, cycles, branches malformées et résultats partiels explicites. Ne décoder ni contenu de page, ni image, ni pièce jointe et ne consulter aucun fichier externe.
- Publier un contrat JSON schemaVersion 1 documenté, les guides FR/EN et la validation indépendante pypdf/qpdf avec les non-régressions PHP 8.3, 8.4 et 8.5.

## 0.7.0 - 2026-10-28

- Ajouter le décodage d’images natif prioritaire avec processus Ghostscript bornés et repli PHP optionnel `pdftoolkit/pdf-codecs`. Conserver les erreurs de données invalides et de ressources ; une capacité absente indique la commande Composer sans rien installer.
- Exposer `ReadDocument::imageData()` avec plans exacts, précision, signe, origines d’échantillonnage, alternatives ICC/couleur et associations alpha. Garder `streamData()` sans perte, avec erreur explicite lorsqu’une représentation plate n’existe pas. Résoudre les données globales JBIG2 filtrées/chiffrées avec les mêmes budgets et gardes de cycles du document.
- Interdire les codecs d’image pendant la lecture des références croisées, flux d’objets et historiques physiques. Vérifier le profil natif avant exécution et choisir PHP pour les géométries/métadonnées plus riches ou les mécanismes natifs incorrects.
- Implémenter le CCITT borné 1D/mixte/2D, les extensions non compressées T.4/T.6, la récupération de lignes explicitement autorisée et la délimitation exacte des préfixes pour les images inline. Conserver les octets source et les limites cumulées configurables.
- Ajouter les données de flux externes fournies explicitement avec F/FFilter/FDecodeParms ; ne consulter implicitement ni chemin ni URL. Corriger les paramètres Crypt Identity et les limites des révisions physiques.
- Ajouter l’import atomique de graphes par document avec identités/cycles conservés, politique explicite de flux encodés/décodés et gestion des métadonnées XML. Refuser les structures actives de sécurité/signature source ; les choix de permission/version restent à l’application.
- Exiger le core stable `^0.11 || ^0.12` pour les contrats d’import natif. Conserver les versions indépendantes, les guides bilingues et les preuves de validation PDF/codecs reproductibles.

## 0.6.1 - 2026-10-28

- Accepte le core stable `^0.12` aux côtés de `^0.9`, `^0.10` et `^0.11`, sans modifier les API ni les limites de ressources du Reader.
- Conserve les dépendances stables verrouillées et vérifie séparément la compatibilité avec le candidat core 0.12 sur PHP 8.3, 8.4 et 8.5.
- Cette version de maintenance prend en charge le graphe de dépendances de développement du core avant la version fonctionnelle indépendante Reader 0.7.

## 0.6.0 - 2026-10-15

- Ajouter une `StructuralPolicy::Pdf20` explicite pour les identifiants canoniques EC3, les références de toutes les entrées ObjStm, les valeurs communes récursivement directes des flux xref et leurs associations interdites ; conserver la compatibilité historique par défaut. Corriger la tokenisation générale des accolades et vérifier les deux politiques sur toutes les sources indépendantes d’historique physique.
- Exposer des historiques physiques immuables bornés avec frontières xref/EOF vérifiées, préfixes exacts, graphes bruts effectifs, identités et étendues sources, y compris les objets placés après un flux xref principal.
- Préserver la provenance des Contents de signature après authentification séparée ; l’inspection brute ne confère ni autorité de signature, ni confiance, ni droit de modification. Distinguer les historiques chronologiques des organisations xref linéarisées et documenter ces limites.
- Partager les budgets cumulés entre toutes les vues et copies de préfixes. Refuser chevauchements/objets cachés, références futures, footers falsifiés et syntaxe non attribuée.
- Ajouter des historiques table/stream/hybrides indépendants, de vraies signatures CMS et des sources AES-256 : 12 sources, 30 préfixes contrôlés par qpdf et 14 vérifications mathématiques par version PHP. Conserver les validations précédentes et les guides complets FR/EN.

## 0.5.2 - 2026-10-15

- Corriger les permissions effectives s3 : les bits source réservés 9–12 ne peuvent pas accorder de droits granulaires ultérieurs. Traduire les quatre droits R2 dans le masque commun document/destinataire en conservant le mot CMS original et le sous-filtre explicite.
- Ajouter 33 cas natifs de permissions et dix sources s3 chiffrées par CMS indépendant ; conserver les validations d’authentification, MAC, alias et budgets existantes.
- Accepter le core stable `^0.11` sans changer la dépendance publiée de validation core `0.9.0` ni les exigences PHP.

## 0.5.1 - 2026-10-15

- Accepter le core stable `^0.10` en conservant les séries précédemment prises en charge.
- Conserver le verrou de validation du core publié `0.9.0`, ainsi que toutes les versions et références des dépendances ; actualiser son empreinte avec Composer.
- Vérifier le module inchangé avec le candidat core 0.10 sous PHP 8.3, 8.4 et 8.5, avec une copie de validation isolée hors des manifestes de production.
- Conserver l’API publique, les limites et les exigences PHP ; actualiser la compatibilité documentée en français et en anglais.

## 0.5.0 - 2026-10-15

- Ajouter l’authentification Adobe.PubSec explicite par certificat (s3/s4 RC4 ;
  s5 RC4, AESV2, AESV3 et AESV4), clés par filtre, EFOpen différé, budgets
  cumulatifs destinataires/credentials et PDF MAC source via DefaultCryptFilter.
- Retourner le contrat commun DocumentPermissions depuis ReadDocument::permissions().
  Standard conserve ReadPermissions ; les certificats exposent des faits immuables
  distincts et le subfilter, sans revendiquer un accès propriétaire par mot de passe.
- Ajouter des sources indépendantes produites par pyHanko, contrôles CMS/clé/chiffrement
  et tests adverses d’accès, ordre, intégrité et budgets ; maintenir les guides bilingues.

## 0.4.1 - 2026-10-15

- Conserver les identités terminales du dictionnaire de chiffrement et des
  métadonnées du catalogue dans les chaînes physiques bornées. Les entrées O/U
  relues restent intactes ; seul le véritable flux du catalogue est implicitement
  clair sous EncryptMetadata=false. Root utilise le résolveur authentifié.
- Refuser cycles et mauvaises générations sans étendre l’exemption aux flux de
  page, d’objet ou de mauvais type. La vérification MAC précède toujours le catalogue.
- Garder tous les contrôles indépendants et ajouter quatre cas d’alias chiffrés
  via parseur strict/authentification pyHanko inchangés et cryptography ; documenter
  les limites des API de haut niveau qpdf/pypdf/pyHanko dans les deux langues.

## 0.4.0 - 2026-10-15

- Exiger le core stable 0.9 et suivre les chaînes physiques de références sous
  limites : null terminal, génération indisponible, cycles et profondeur.
  Les entrées MAC null optionnelles sont absentes ; les vraies valeurs gardent
  les contraintes de présence directe de TS 32004.

- Vérifier nativement les MAC PDF source ISO/TS 32004 avant l’interprétation
  du contenu chiffré : Standalone, AttachedToSig et horodatages documentaires,
  Standard R5–R7, provenance exacte des jetons et couverture de tout le fichier courant.
- Ajouter une politique d’intégrité obligatoire explicite, les bornes CMS et
  de bourrage de signature, les vérifications cryptographiques du core et le
  refus des MAC malformés, absents, supprimés ou périmés. Aucune confiance PKI
  ni opération réseau n’est impliquée.
- Vérifier 15 PDF positifs indépendants et 14 adverses avec pyHanko,
  cryptography, pypdf et qpdf, ainsi que les régressions natives de falsification
  et de budgets. Documenter construction, politique applicative et limites des
  oracles dans les deux langues.

## 0.3.2 - 2026-10-15

- Accepter le core stable `^0.9` en conservant les séries précédemment prises en charge.
- Conserver le verrou de validation du core publié `0.7.1` ainsi que toutes les versions et références des dépendances ; actualiser son empreinte avec Composer.
- Vérifier le module inchangé avec les véritables classes du candidat core 0.9 sur PHP 8.3, 8.4 et 8.5, par un bootstrap de validation explicite hors des manifestes de production.
- Conserver API publique, limites d’analyse et exigences PHP ; actualiser l’installation en français et en anglais.

## 0.3.1 - 2026-10-15

- Lier `EncryptMetadata=false` à l'identité réelle du Metadata du catalogue. Les
  métadonnées de page et d'autres objets suivent leur crypt filter ; un filtre
  Identity explicite conserve les octets destinés aux codecs restants.
- Résoudre les Type de flux indirects avant de choisir EFF plutôt que StmF, dont
  les pièces jointes chiffrées et catalogues dans des flux d'objets.
- Respecter la clé V4 fixe de 128 bits de la table 20 sans Length global ; ignorer
  une entrée CF nommée Identity avant d'interpréter la valeur fournie.
- Ajouter sept cas indépendants qpdf/cryptography et des régressions natives ;
  documenter clauses sources et limites des oracles en anglais/français. Préserver
  credentials explicites, budgets partagés, ciphertext et dépendances stables.

## 0.3.0 - 2026-10-15

- Lire les références hybrides avec priorité du flux auxiliaire, y compris les documents linéarisés, et plafonds cumulés.
- Décoder LZW EarlyChange 0/1 et les prédicteurs TIFF/PNG sur 1/2/4/8/16 bits.
- Ajouter l’authentification Standard explicite R2–R7, les crypt filters nommés, les exceptions métadonnées/signatures et les permissions authentifiées. Conserver le ciphertext original séparément des octets prêts au décodage.
- Vérifier 26 cas de filtres, six PDF hybrides et 24 fichiers chiffrés indépendamment ; conserver les limites explicites PDF MAC source, clé publique et codecs image.
- Requérir le core stable ^0.7.1 ou ^0.8 ; PHP 8.3–8.5. Mettre à jour les deux langues.

## 0.2.3 - 2026-10-15

- Résoudre la valeur effective `/Encrypt` du trailer avec le résolveur borné du document avant de lever `EncryptedPdfException`. Les valeurs null directes, indirectes et les références indisponibles suivent la sémantique PDF de null et ne déclenchent pas l'authentification ; les valeurs mal formées autres que des dictionnaires restent des erreurs d'analyse.
- Accepter les noms `/Version` indirects du catalogue et les valeurs null sans modifier le header original du fichier. Les versions non prises en charge et les valeurs de mauvais type restent explicitement refusées.
- Vérifier les valeurs optionnelles avec des références croisées traditionnelles et en flux indépendantes, des déclarations PDF 1.7/2.0 et des fixtures de catalogue ; préciser la frontière d'authentification dans les deux guides de sécurité.

## 0.2.2 - 2026-10-15

- Exposer un trailer chiffré vérifié via `EncryptedPdfException`, tout en conservant la compatibilité des gestionnaires `UnsupportedPdfFeature`. L'application peut déclencher l'authentification par type d'exception plutôt que par recherche dans le diagnostic.
- Vérifier cette exception sur des entrées PDF 1.7 et PDF 2.0 et documenter la frontière d'authentification en français et en anglais.

## 0.2.1 - 2026-10-14

- Supprimer une ancienne phrase de refus de PDF 2.0 des deux README et aligner l’alias de développement sur la branche 0.2.

## 0.2.0 — 2026-10-14

### Syntaxe PDF 2.0

- Accepte les headers PDF 2.0 et la version `/Version /2.0` du catalogue avec les lecteurs bornés existants de syntaxe, de références croisées et de flux d’objets.
- Conserve le refus explicite des entrées chiffrées, filtres non pris en charge et versions futures inconnues ; l’extraction sémantique reste dans les modules optionnels.
- Vérifie trois fixtures originales et indépendantes pypdf/qpdf, dont les flux d’objets PDF 2.0 et chaînes avec BOM UTF-8.
- Met à jour les documentations anglaises et françaises du périmètre, de l’architecture et de la sécurité.

## 0.1.9 — 2026-10-14

### Documentation

- Relie les README anglais et français au téléchargement stable de la norme PDF 1.7 sur le site documentaire, indépendamment de son emplacement dans le dépôt du core.
- Conserve l’API du lecteur, son comportement, les contraintes de dépendances et leurs versions verrouillées.

## 0.1.8 — 2026-10-14

### Compatibilité et périmètre

- Accepte le core stable `roukmoute/pdf:^0.2 || ^0.3 || ^0.4 || ^0.5 || ^0.6 || ^0.7`.
- Verrouille les vérifications de publication sur le core publié `0.6.2`, avec des dépendances de production stables et les mêmes versions d’outils de développement.
- Conserve l’API du lecteur, les limites cumulatives et la couverture des entrées PDF 1.0 à 1.7. Les fonctionnalités du writer 0.7 n’ajoutent ni analyse PDF 2.0, ni déchiffrement, ni import.
- Exige PHP 8.3 ou supérieur ; la CI valide PHP 8.3, 8.4 et 8.5 ainsi que les oracles PDF indépendants.

## 0.1.7 — 2026-10-14

### Compatibilité

- Accepte le core stable `roukmoute/pdf:^0.2 || ^0.3 || ^0.4 || ^0.5 || ^0.6`.
- Verrouille les validations de publication sur le core publié `0.5.5`, sans modifier les versions ou commits des outils de développement.
- Vérifie le module inchangé avec le candidat du core 0.6 sous PHP 8.3, 8.4 et 8.5.
- Conserve l’API du lecteur, ses limites et sa couverture des entrées PDF 1.0 à 1.7 ; la lecture de PDF 2.0 n’est pas ajoutée.

## 0.1.6 — 2026-10-14

### Documentation bilingue

- Utilise l'anglais par défaut pour le README, les guides et l'historique complet.
- Ajoute leurs versions françaises intégrales avec liens de langue réciproques et entrées documentaires françaises.
- Traduit les commentaires pédagogiques des exemples en conservant les tokens exécutés et données de sortie.
- Verrouille les validations sur le core publié 0.5.4 sans changer les autres versions ou commits de dépendances.
- Conserve les identifiants d'API, fixtures originales et comportement du runtime.
## 0.1.5 — 2026-10-14

### Installation et publication

- Publie le package sur Packagist et simplifie son installation en une commande
  `composer require` dans un projet consommateur.
- Utilise les dépôts Composer par défaut et relie les métadonnées du package à
  sa documentation sur `https://pdftoolkit.github.io/fr/`.
- Verrouille les vérifications sur le core stable `roukmoute/pdf:0.5.3`, sans
  modifier les versions des outils de développement.
- Vérifie l'indexation des versions publiées et leur installation sans dépôts
  VCS ou locaux. Conserve l'API PHP, les mécanismes et les limites existants.

## 0.1.4 — 2026-10-14

### Documentation

- Relie la documentation commune à `https://pdftoolkit.github.io/fr/` et ajoute
  l'entrée stable du lecteur à `/modules/reader/`.
- Confie les guides communs et la publication du site à
  `PDFToolkit/pdftoolkit.github.io`, avec des sources de modules épinglées sur
  leurs versions publiées et leurs commits exacts.
- Corrige la compatibilité décrite dans le README pour refléter la contrainte
  existante `roukmoute/pdf:^0.2 || ^0.3 || ^0.4 || ^0.5`.
- Conserve l'API, les mécanismes de lecture, les dépendances et leurs versions
  verrouillées ; cette version modifie uniquement la documentation.

## 0.1.3 — 2026-10-13

### Compatibilité

- Accepte le core stable `roukmoute/pdf:^0.2 || ^0.3 || ^0.4 || ^0.5`.
- Verrouille les vérifications sur le core publié `0.4.0`, sous PHP 8.3, 8.4 et 8.5.
- Conserve l'API et les limites du lecteur ; aucun mécanisme de lecture supplémentaire
  n'est ajouté par ce correctif de compatibilité.

## 0.1.2 — 2026-10-13

### Compatibilité

- Accepte le core stable `roukmoute/pdf:^0.2 || ^0.3 || ^0.4`.
- Conserve l'API du module et sa frontière de traitement des données externes.
- Vérifie le core stable 0.3.0 et les nouveaux objets du core 0.4 en développement,
  sous PHP 8.3, 8.4 et 8.5.

## 0.1.1 — 2026-10-13

### Compatibilité

- Accepte le core `roukmoute/pdf:^0.2 || ^0.3`, pour permettre l'installation
  avec les nouveaux objets PDF de la série 0.3 sans modifier l'API du module.
- Revalide les tests et les PDF indépendants avec le core stable `0.2.1`.
  Aucun mécanisme de lecture ou de conversion n'est ajouté par ce correctif.

## 0.1.0 — 2026-10-13

Première implémentation du lecteur de PDF externes, sous `PDF\Reading`, dans
le paquet `pdftoolkit/pdf-reader`. Le lecteur dépend du modèle partagé
`roukmoute/pdf:^0.2` ; aucune dépendance inverse n'est ajoutée au modèle.

### Ajouts

- Lecture structurelle de PDF 1.0 à 1.7 avec réutilisation des primitives objet.
- Parseur de syntaxe borné, objets indirects et streams à longueur directe ou indirecte.
- Tables xref traditionnelles, révisions `/Prev`, entrées libres et générations.
- Flux xref et objets comprimés `/ObjStm`, avec résolution explicite et caches documentaires.
- Parcours borné des arbres de pages, avec vérification des comptes, parents et identités.
- Objets immuables de pages lues et attributs effectifs : ressources, MediaBox, CropBox et rotation.
- Lecture ordonnée des flux de contenu d'une page, sans concaténation ni décodage implicites.
- Décodage Flate, ASCIIHex, ASCII85 et RunLength ; prédicteurs TIFF et PNG à composants de 8 bits.
- Limites configurables, budgets cumulatifs et diagnostics de structure ou de fonctionnalité non prise en charge.
- Cinq fixtures originales générées avec pypdf et qpdf, indépendamment du writer PHP.
- Deux fixtures indépendantes d'héritage de pages, en xref traditionnel et avec objets comprimés.
- Vérifications sur PHP 8.3, 8.4 et 8.5 ; documentation des composants et frontières de sécurité.

Les références hybrides, le chiffrement, PDF 2.0, l'import vers le writer,
la réécriture, l'extraction de texte et le rendu ne sont pas encore implémentés.
