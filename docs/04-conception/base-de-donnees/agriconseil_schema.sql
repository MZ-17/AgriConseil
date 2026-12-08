-- =====================================================================
-- AgriConseil — Modèle physique de données V3 (MySQL 8, InnoDB, utf8mb4)
-- Aligné sur les documents d'architecture V3 (Laravel, React, Flutter).
-- Base des migrations Laravel. Les tables des paquets (personal_access_tokens,
-- jobs, failed_jobs, notifications, cache, sessions) sont générées par Laravel.
-- Convention : chaque modèle déclare protected $table (Laravel met les noms
-- au pluriel à l'anglaise, ce qui ne marche pas pour des noms français).
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. TERRITOIRE ET RÉFÉRENTIELS
-- ---------------------------------------------------------------------
CREATE TABLE zones_agroecologiques (                          -- ZoneAgroecologique
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(10)  NOT NULL UNIQUE,                 -- ZAE1 … ZAE5
  nom_fr        VARCHAR(120) NOT NULL,
  nom_en        VARCHAR(120) NOT NULL,
  description   TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE regions (                                        -- Region
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(5)   NOT NULL UNIQUE,                 -- CE, LT, OU …
  nom           VARCHAR(80)  NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE departements (                                   -- Departement
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  region_id     BIGINT UNSIGNED NOT NULL,
  nom           VARCHAR(80)  NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_dep_region FOREIGN KEY (region_id) REFERENCES regions(id)
) ENGINE=InnoDB;

CREATE TABLE arrondissements (                                -- Arrondissement
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  departement_id           BIGINT UNSIGNED NOT NULL,
  zone_agroecologique_id   BIGINT UNSIGNED NOT NULL,
  code                     VARCHAR(5)   NOT NULL UNIQUE,      -- OBA (Obala)
  nom                      VARCHAR(80)  NOT NULL,
  latitude                 DECIMAL(10,7) NULL,
  longitude                DECIMAL(10,7) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_arr_dep FOREIGN KEY (departement_id) REFERENCES departements(id),
  CONSTRAINT fk_arr_zae FOREIGN KEY (zone_agroecologique_id) REFERENCES zones_agroecologiques(id)
) ENGINE=InnoDB;

CREATE TABLE villages (                                       -- Village
  id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  arrondissement_id  BIGINT UNSIGNED NOT NULL,
  nom                VARCHAR(100) NOT NULL,
  latitude           DECIMAL(10,7) NULL,
  longitude          DECIMAL(10,7) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_village (arrondissement_id, nom),
  CONSTRAINT fk_vil_arr FOREIGN KEY (arrondissement_id) REFERENCES arrondissements(id)
) ENGINE=InnoDB;

CREATE TABLE cultures (                                       -- Culture
  id                         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                       VARCHAR(20)  NOT NULL UNIQUE,    -- CACAO, MAIS, MANIOC
  nom_fr                     VARCHAR(80)  NOT NULL,
  nom_en                     VARCHAR(80)  NOT NULL,
  type                       ENUM('vivriere','rente','maraichere') NOT NULL,
  rendement_reference_t_ha   DECIMAL(6,2) NOT NULL,
  cycle_jours                SMALLINT UNSIGNED NULL,
  couleur_carte              CHAR(7) NOT NULL DEFAULT '#2E7D32',
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE campagnes_agricoles (                            -- CampagneAgricole
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  libelle      VARCHAR(40) NOT NULL UNIQUE,                   -- 2027-A
  annee        SMALLINT UNSIGNED NOT NULL,
  saison       ENUM('A','B','unique') NOT NULL,
  date_debut   DATE NOT NULL,
  date_fin     DATE NOT NULL,
  active       BOOLEAN NOT NULL DEFAULT FALSE,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE parametres (                                     -- Parametre
  cle          VARCHAR(60) PRIMARY KEY,   -- escalade.delai_heures=48, sms.plafond_agent_jour, sms.seuil_validation=1000 …
  valeur       VARCHAR(255) NOT NULL,
  description  VARCHAR(255) NULL,
  updated_at   TIMESTAMP NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. COMPTES, APPAREILS, JOURNAL
-- ---------------------------------------------------------------------
CREATE TABLE users (                                          -- User
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                  CHAR(36) NOT NULL UNIQUE,
  nom                   VARCHAR(80)  NOT NULL,
  prenom                VARCHAR(80)  NULL,
  telephone             VARCHAR(15)  NOT NULL UNIQUE,         -- +2376XXXXXXXX
  email                 VARCHAR(150) NULL UNIQUE,
  password              VARCHAR(255) NULL,                    -- NULL : producteur (code SMS)
  role                  ENUM('admin','delegue','agent','producteur') NOT NULL,  -- enum App\Enums\Role
  langue                ENUM('fr','en') NOT NULL DEFAULT 'fr',
  actif                 BOOLEAN NOT NULL DEFAULT TRUE,
  arrondissement_id     BIGINT UNSIGNED NULL,                 -- délégué / agent
  cree_par              BIGINT UNSIGNED NULL,                 -- admin (délégué) ou délégué (agent)
  derniere_connexion_at TIMESTAMP NULL,
  remember_token        VARCHAR(100) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  CONSTRAINT fk_user_arr  FOREIGN KEY (arrondissement_id) REFERENCES arrondissements(id),
  CONSTRAINT fk_user_crea FOREIGN KEY (cree_par)          REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE agent_village (                                  -- secteur couvert par un agent (pivot)
  agent_id     BIGINT UNSIGNED NOT NULL,
  village_id   BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (agent_id, village_id),
  CONSTRAINT fk_av_agent   FOREIGN KEY (agent_id)   REFERENCES users(id),
  CONSTRAINT fk_av_village FOREIGN KEY (village_id) REFERENCES villages(id)
) ENGINE=InnoDB;

CREATE TABLE appareils (                                      -- Appareil
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                CHAR(36) NOT NULL UNIQUE,               -- généré par le téléphone
  user_id             BIGINT UNSIGNED NOT NULL,
  token_id            BIGINT UNSIGNED NULL,                   -- personal_access_tokens.id (Sanctum)
  nom                 VARCHAR(100) NOT NULL,                  -- « Tecno Spark 10 »
  plateforme          ENUM('android','ios','web') NOT NULL,
  version_app         VARCHAR(20) NULL,
  fcm_token           VARCHAR(255) NULL,
  curseur_sync        VARCHAR(40) NULL,
  derniere_synchro_at TIMESTAMP NULL,
  revoque_at          TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE codes_verification (                             -- CodeVerification (codes SMS à usage unique)
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  telephone     VARCHAR(15) NOT NULL,
  code_hash     VARCHAR(255) NOT NULL,
  objet         ENUM('connexion','reinitialisation') NOT NULL,
  tentatives    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expire_at     TIMESTAMP NOT NULL,                           -- + 10 min
  utilise_at    TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_cv_tel (telephone)
) ENGINE=InnoDB;

CREATE TABLE journal_activites (                              -- JournalActivite (écrit par JournalObserver)
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       BIGINT UNSIGNED NULL,
  action        ENUM('creation','modification','masquage','restauration','reaffectation','connexion','deconnexion','export','envoi_sms','paiement','revocation') NOT NULL,
  sujet_type    VARCHAR(60) NULL,                             -- App\Models\Producteur …
  sujet_id      BIGINT UNSIGNED NULL,
  details       JSON NULL,                                    -- avant / après
  ip            VARCHAR(45) NULL,
  latitude      DECIMAL(10,7) NULL,
  longitude     DECIMAL(10,7) NULL,
  created_at    TIMESTAMP NULL,
  KEY idx_journal_sujet (sujet_type, sujet_id),
  CONSTRAINT fk_journal_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. PRODUCTEURS, AFFECTATIONS, EXPLOITATIONS
-- ---------------------------------------------------------------------
CREATE TABLE organisations (                                  -- Organisation (GIC, coopérative)
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  village_id   BIGINT UNSIGNED NOT NULL,
  nom          VARCHAR(150) NOT NULL,
  type         ENUM('gic','cooperative','association') NOT NULL,
  telephone    VARCHAR(15) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_org_village FOREIGN KEY (village_id) REFERENCES villages(id)
) ENGINE=InnoDB;

CREATE TABLE producteurs (                                    -- Producteur
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid              CHAR(36) NOT NULL UNIQUE,                 -- identifiant public (URL), généré par le mobile
  code_producteur   VARCHAR(25) NULL UNIQUE,                  -- AGC-OBA-2027-00042 (attribué par le serveur)
  user_id           BIGINT UNSIGNED NULL UNIQUE,              -- compte mobile éventuel
  agent_id          BIGINT UNSIGNED NULL,                     -- NULL = non assigné (agent parti)
  village_id        BIGINT UNSIGNED NOT NULL,
  organisation_id   BIGINT UNSIGNED NULL,
  nom               VARCHAR(80) NOT NULL,
  prenom            VARCHAR(80) NULL,
  sexe              ENUM('M','F') NOT NULL,
  date_naissance    DATE NULL,
  annee_naissance   SMALLINT UNSIGNED NULL,
  telephone         VARCHAR(15) NOT NULL,                     -- non unique (téléphone partagé)
  langue            ENUM('fr','en') NOT NULL DEFAULT 'fr',
  point_repere      VARCHAR(255) NULL,
  latitude          DECIMAL(10,7) NULL,
  longitude         DECIMAL(10,7) NULL,
  photo_path        VARCHAR(255) NULL,
  consentement_at   TIMESTAMP NOT NULL,                       -- obligatoire à la création
  sms_actif         BOOLEAN NOT NULL DEFAULT TRUE,            -- FALSE après STOP
  statut            ENUM('brouillon','valide') NOT NULL DEFAULT 'brouillon',
  motif_rejet       VARCHAR(255) NULL,
  version           INT UNSIGNED NOT NULL DEFAULT 1,          -- contrôle des conflits (409)
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,  -- deleted_at = « masqué »
  KEY idx_prod_doublon (nom, prenom, annee_naissance, village_id),
  KEY idx_prod_tel (telephone),
  CONSTRAINT fk_prod_user  FOREIGN KEY (user_id)         REFERENCES users(id),
  CONSTRAINT fk_prod_agent FOREIGN KEY (agent_id)        REFERENCES users(id),
  CONSTRAINT fk_prod_vil   FOREIGN KEY (village_id)      REFERENCES villages(id),
  CONSTRAINT fk_prod_org   FOREIGN KEY (organisation_id) REFERENCES organisations(id)
) ENGINE=InnoDB;

CREATE TABLE affectations (                                   -- Affectation (historique producteur ↔ agent)
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  producteur_id   BIGINT UNSIGNED NOT NULL,
  agent_id        BIGINT UNSIGNED NOT NULL,
  affecte_par     BIGINT UNSIGNED NULL,                       -- délégué / admin ; NULL = agent créateur
  date_debut      TIMESTAMP NOT NULL,
  date_fin        TIMESTAMP NULL,                             -- NULL = affectation en cours
  motif           VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_aff_en_cours (producteur_id, date_fin),
  CONSTRAINT fk_aff_prod  FOREIGN KEY (producteur_id) REFERENCES producteurs(id),
  CONSTRAINT fk_aff_agent FOREIGN KEY (agent_id)      REFERENCES users(id),
  CONSTRAINT fk_aff_par   FOREIGN KEY (affecte_par)   REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pieces_producteur (                              -- PieceProducteur
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid           CHAR(36) NOT NULL UNIQUE,
  producteur_id  BIGINT UNSIGNED NOT NULL,
  type           ENUM('cni_recto','cni_verso','carte_membre','attestation','autre') NOT NULL,
  fichier_path   VARCHAR(255) NOT NULL,                       -- disque privé
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  CONSTRAINT fk_piece_prod FOREIGN KEY (producteur_id) REFERENCES producteurs(id)
) ENGINE=InnoDB;

CREATE TABLE parcelles (                                      -- Parcelle
  id                    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                  CHAR(36) NOT NULL UNIQUE,
  producteur_id         BIGINT UNSIGNED NOT NULL,
  releve_par            BIGINT UNSIGNED NULL,                 -- agent
  nom                   VARCHAR(100) NOT NULL,
  polygone              JSON NOT NULL,                        -- GeoJSON Polygon [[lng,lat],…]
  nb_sommets            SMALLINT UNSIGNED NOT NULL,
  superficie_ha         DECIMAL(10,4) NOT NULL,               -- calcul serveur (fait foi)
  superficie_mobile_ha  DECIMAL(10,4) NULL,                   -- calcul téléphone (contrôle d'écart)
  perimetre_m           DECIMAL(10,1) NULL,
  precision_moyenne_m   DECIMAL(5,1) NULL,
  mode_releve           ENUM('marche','sommets') NOT NULL,
  centroide_lat         DECIMAL(10,7) NULL,
  centroide_lng         DECIMAL(10,7) NULL,
  releve_le             TIMESTAMP NULL,
  version               INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  KEY idx_parc_centroide (centroide_lat, centroide_lng),      -- filtre ?bbox= de la carte
  CONSTRAINT fk_parc_prod  FOREIGN KEY (producteur_id) REFERENCES producteurs(id),
  CONSTRAINT fk_parc_agent FOREIGN KEY (releve_par)    REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE cultures_parcelles (                             -- CultureParcelle (culture pratiquée sur une parcelle pour une campagne)
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                     CHAR(36) NOT NULL UNIQUE,
  parcelle_id              BIGINT UNSIGNED NOT NULL,
  culture_id               BIGINT UNSIGNED NOT NULL,
  campagne_agricole_id     BIGINT UNSIGNED NOT NULL,
  superficie_cultivee_ha   DECIMAL(10,4) NOT NULL,            -- Σ ≤ superficie de la parcelle
  date_semis               DATE NULL,
  variete                  VARCHAR(80) NULL,
  rendement_observe_t_ha   DECIMAL(6,2) NULL,                 -- remplace la référence s'il est saisi
  statut                   ENUM('en_cours','recoltee','abandonnee') NOT NULL DEFAULT 'en_cours',
  version                  INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  CONSTRAINT fk_cp_parc FOREIGN KEY (parcelle_id)          REFERENCES parcelles(id),
  CONSTRAINT fk_cp_cult FOREIGN KEY (culture_id)           REFERENCES cultures(id),
  CONSTRAINT fk_cp_camp FOREIGN KEY (campagne_agricole_id) REFERENCES campagnes_agricoles(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. CALENDRIER CULTURAL ET SMS
-- ---------------------------------------------------------------------
CREATE TABLE calendriers_culturaux (                          -- CalendrierCultural (une activité par ligne)
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  culture_id               BIGINT UNSIGNED NOT NULL,
  zone_agroecologique_id   BIGINT UNSIGNED NOT NULL,
  type_activite            ENUM('preparation_sol','semis','fertilisation','traitement','sarclage','recolte','autre') NOT NULL,
  titre_fr                 VARCHAR(120) NOT NULL,
  titre_en                 VARCHAR(120) NOT NULL,
  conseil_fr               TEXT NOT NULL,
  conseil_en               TEXT NOT NULL,
  sms_fr                   VARCHAR(160) NOT NULL,
  sms_en                   VARCHAR(160) NOT NULL,
  mode_planification       ENUM('apres_semis','calendaire') NOT NULL,
  jours_apres_semis        SMALLINT NULL,
  mois_debut               TINYINT UNSIGNED NULL,
  jour_debut               TINYINT UNSIGNED NULL,
  duree_jours              SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_cal_cult FOREIGN KEY (culture_id)             REFERENCES cultures(id),
  CONSTRAINT fk_cal_zae  FOREIGN KEY (zone_agroecologique_id) REFERENCES zones_agroecologiques(id)
) ENGINE=InnoDB;

CREATE TABLE modeles_sms (                                    -- ModeleSms (textes types FR/EN)
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(40) NOT NULL UNIQUE,                   -- ALERTE_PLUIE, RECU_PAIEMENT, CODE_CONNEXION …
  type         ENUM('conseil','meteo','phytosanitaire','diagnostic','systeme') NOT NULL,
  contenu_fr   VARCHAR(480) NOT NULL,                         -- variables {nom}, {culture}, {montant}
  contenu_en   VARCHAR(480) NOT NULL,
  actif        BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE campagnes_sms (                                  -- CampagneSms
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                CHAR(36) NOT NULL UNIQUE,
  type                ENUM('conseil','meteo','phytosanitaire','diagnostic','systeme') NOT NULL,
  origine             ENUM('delegue','admin','agent','calendrier','meteo') NOT NULL,
  modele_sms_id       BIGINT UNSIGNED NULL,
  titre               VARCHAR(120) NOT NULL,
  message_fr          VARCHAR(480) NOT NULL,
  message_en          VARCHAR(480) NOT NULL,
  criteres            JSON NULL,                              -- {villages:[…], cultures:[…], producteurs:[…]}
  arrondissement_id   BIGINT UNSIGNED NULL,                   -- NULL = plusieurs / national
  statut              ENUM('brouillon','en_attente_validation','planifiee','en_cours','terminee','rejetee','annulee') NOT NULL DEFAULT 'brouillon',
  planifiee_pour      TIMESTAMP NULL,
  nb_destinataires    INT UNSIGNED NOT NULL DEFAULT 0,
  nb_segments         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  cout_estime_fcfa    INT UNSIGNED NOT NULL DEFAULT 0,
  cree_par            BIGINT UNSIGNED NULL,                   -- NULL = automatique
  valide_par          BIGINT UNSIGNED NULL,
  valide_at           TIMESTAMP NULL,
  motif_rejet         VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_csms_mod  FOREIGN KEY (modele_sms_id)     REFERENCES modeles_sms(id),
  CONSTRAINT fk_csms_arr  FOREIGN KEY (arrondissement_id) REFERENCES arrondissements(id),
  CONSTRAINT fk_csms_crea FOREIGN KEY (cree_par)          REFERENCES users(id),
  CONSTRAINT fk_csms_val  FOREIGN KEY (valide_par)        REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE sms_logs (                                       -- SmsLog (un SMS envoyé à un producteur)
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campagne_sms_id          BIGINT UNSIGNED NULL,
  producteur_id            BIGINT UNSIGNED NULL,              -- NULL = SMS de code de connexion
  calendrier_cultural_id   BIGINT UNSIGNED NULL,              -- conseil automatique
  culture_parcelle_id      BIGINT UNSIGNED NULL,
  telephone                VARCHAR(15) NOT NULL,
  langue                   ENUM('fr','en') NOT NULL,
  contenu                  VARCHAR(480) NOT NULL,             -- texte translittéré GSM-7
  nb_segments              TINYINT UNSIGNED NOT NULL DEFAULT 1,
  statut                   ENUM('en_attente','envoye','delivre','echec') NOT NULL DEFAULT 'en_attente',  -- enum StatutSms
  fournisseur_message_id   VARCHAR(100) NULL,
  tentatives               TINYINT UNSIGNED NOT NULL DEFAULT 0,
  erreur                   VARCHAR(255) NULL,
  envoye_at                TIMESTAMP NULL,
  delivre_at               TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_conseil_unique (calendrier_cultural_id, culture_parcelle_id),   -- jamais 2 fois le même conseil
  UNIQUE KEY uq_campagne_tel (campagne_sms_id, telephone),                      -- 1 SMS par numéro et par campagne
  KEY idx_sms_statut (statut),
  KEY idx_sms_fournisseur (fournisseur_message_id),
  CONSTRAINT fk_sms_camp FOREIGN KEY (campagne_sms_id)        REFERENCES campagnes_sms(id),
  CONSTRAINT fk_sms_prod FOREIGN KEY (producteur_id)          REFERENCES producteurs(id),
  CONSTRAINT fk_sms_cal  FOREIGN KEY (calendrier_cultural_id) REFERENCES calendriers_culturaux(id),
  CONSTRAINT fk_sms_cp   FOREIGN KEY (culture_parcelle_id)    REFERENCES cultures_parcelles(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. SIGNALEMENTS DE MALADIES
-- ---------------------------------------------------------------------
CREATE TABLE maladies (                                       -- Maladie (catalogue)
  id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  culture_id             BIGINT UNSIGNED NOT NULL,
  nom_fr                 VARCHAR(120) NOT NULL,              -- Pourriture brune des cabosses
  nom_en                 VARCHAR(120) NOT NULL,              -- Black pod disease
  type                   ENUM('maladie','ravageur','carence') NOT NULL,
  symptomes_fr           TEXT NOT NULL,
  symptomes_en           TEXT NOT NULL,
  traitement_fr          TEXT NOT NULL,
  traitement_en          TEXT NOT NULL,
  photo_reference_path   VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_mal_cult FOREIGN KEY (culture_id) REFERENCES cultures(id)
) ENGINE=InnoDB;

CREATE TABLE signalements_maladies (                          -- SignalementMaladie
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid            CHAR(36) NOT NULL UNIQUE,
  code_suivi      VARCHAR(20) NULL UNIQUE,                    -- SIG-2027-000123
  producteur_id   BIGINT UNSIGNED NOT NULL,
  parcelle_id     BIGINT UNSIGNED NULL,
  culture_id      BIGINT UNSIGNED NOT NULL,
  saisi_par       BIGINT UNSIGNED NOT NULL,                   -- compte producteur ou agent
  description     VARCHAR(500) NULL,
  latitude        DECIMAL(10,7) NULL,
  longitude       DECIMAL(10,7) NULL,
  statut          ENUM('nouveau','en_cours','diagnostique','clos') NOT NULL DEFAULT 'nouveau',   -- enum StatutSignalement
  escalade_at     TIMESTAMP NULL,                             -- après 48 h sans prise en charge
  version         INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  KEY idx_sig_statut (statut),
  CONSTRAINT fk_sig_prod FOREIGN KEY (producteur_id) REFERENCES producteurs(id),
  CONSTRAINT fk_sig_parc FOREIGN KEY (parcelle_id)   REFERENCES parcelles(id),
  CONSTRAINT fk_sig_cult FOREIGN KEY (culture_id)    REFERENCES cultures(id),
  CONSTRAINT fk_sig_user FOREIGN KEY (saisi_par)     REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE photos_signalement (                             -- PhotoSignalement (1 à 3 par signalement)
  id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                    CHAR(36) NOT NULL UNIQUE,
  signalement_maladie_id  BIGINT UNSIGNED NOT NULL,
  fichier_path            VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_photo_sig FOREIGN KEY (signalement_maladie_id) REFERENCES signalements_maladies(id)
) ENGINE=InnoDB;

CREATE TABLE diagnostics (                                    -- Diagnostic (au plus un par signalement)
  id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                    CHAR(36) NOT NULL UNIQUE,
  signalement_maladie_id  BIGINT UNSIGNED NOT NULL UNIQUE,
  agent_id                BIGINT UNSIGNED NOT NULL,
  maladie_id              BIGINT UNSIGNED NULL,               -- NULL = « autre »
  autre_maladie           VARCHAR(150) NULL,
  gravite                 ENUM('faible','moyenne','forte') NOT NULL,
  recommandation          VARCHAR(480) NOT NULL,
  diagnostique_at         TIMESTAMP NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_diag_sig   FOREIGN KEY (signalement_maladie_id) REFERENCES signalements_maladies(id),
  CONSTRAINT fk_diag_agent FOREIGN KEY (agent_id)               REFERENCES users(id),
  CONSTRAINT fk_diag_mal   FOREIGN KEY (maladie_id)             REFERENCES maladies(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. INTRANTS ET PAIEMENTS (Orange Money)
-- ---------------------------------------------------------------------
CREATE TABLE intrants (                                       -- Intrant (catalogue)
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                     VARCHAR(20) NOT NULL UNIQUE,       -- NPK-20-10-10
  nom_fr                   VARCHAR(120) NOT NULL,
  nom_en                   VARCHAR(120) NOT NULL,
  type                     ENUM('engrais','semence','phytosanitaire') NOT NULL,
  unite                    ENUM('sac_50kg','kg','litre','plant','sachet') NOT NULL,
  prix_unitaire_fcfa       INT UNSIGNED NOT NULL,
  prix_subventionne_fcfa   INT UNSIGNED NOT NULL,             -- part payée par le producteur
  plafond_par_ha           DECIMAL(8,2) NOT NULL,
  actif                    BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE dotations (                                      -- Dotation (quantité allouée à un arrondissement)
  id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  arrondissement_id      BIGINT UNSIGNED NOT NULL,
  campagne_agricole_id   BIGINT UNSIGNED NOT NULL,
  intrant_id             BIGINT UNSIGNED NOT NULL,
  quantite_allouee       DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_dotation (arrondissement_id, campagne_agricole_id, intrant_id),
  CONSTRAINT fk_dot_arr  FOREIGN KEY (arrondissement_id)    REFERENCES arrondissements(id),
  CONSTRAINT fk_dot_camp FOREIGN KEY (campagne_agricole_id) REFERENCES campagnes_agricoles(id),
  CONSTRAINT fk_dot_int  FOREIGN KEY (intrant_id)           REFERENCES intrants(id)
) ENGINE=InnoDB;

CREATE TABLE distributions (                                  -- Distribution (le bon : en-tête)
  id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                   CHAR(36) NOT NULL UNIQUE,
  numero                 VARCHAR(25) NULL UNIQUE,             -- DIS-OBA-2027-00012
  producteur_id          BIGINT UNSIGNED NOT NULL,
  agent_id               BIGINT UNSIGNED NOT NULL,
  campagne_agricole_id   BIGINT UNSIGNED NOT NULL,
  montant_total_fcfa     INT UNSIGNED NOT NULL,               -- Σ quantité × prix unitaire
  quote_part_fcfa        INT UNSIGNED NOT NULL,               -- Σ quantité × prix subventionné
  statut                 ENUM('en_attente_paiement','payee','remise','annulee') NOT NULL DEFAULT 'en_attente_paiement',
  photo_bon_path         VARCHAR(255) NULL,
  remise_at              TIMESTAMP NULL,
  version                INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  CONSTRAINT fk_dis_prod  FOREIGN KEY (producteur_id)        REFERENCES producteurs(id),
  CONSTRAINT fk_dis_agent FOREIGN KEY (agent_id)             REFERENCES users(id),
  CONSTRAINT fk_dis_camp  FOREIGN KEY (campagne_agricole_id) REFERENCES campagnes_agricoles(id)
) ENGINE=InnoDB;

CREATE TABLE distributions_intrants (                         -- DistributionIntrant (une ligne du bon)
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  distribution_id          BIGINT UNSIGNED NOT NULL,
  intrant_id               BIGINT UNSIGNED NOT NULL,
  quantite                 DECIMAL(10,2) NOT NULL,
  prix_unitaire_fcfa       INT UNSIGNED NOT NULL,             -- prix figés au moment de la distribution
  prix_subventionne_fcfa   INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_ligne (distribution_id, intrant_id),
  CONSTRAINT fk_di_dis FOREIGN KEY (distribution_id) REFERENCES distributions(id),
  CONSTRAINT fk_di_int FOREIGN KEY (intrant_id)      REFERENCES intrants(id)
) ENGINE=InnoDB;

CREATE TABLE paiements (                                      -- Paiement
  id                       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid                     CHAR(36) NOT NULL UNIQUE,
  distribution_id          BIGINT UNSIGNED NOT NULL,
  mode                     ENUM('orange_money','especes') NOT NULL,
  agregateur               ENUM('cinetpay','notchpay') NULL, -- choix final en tâche 8
  telephone_payeur         VARCHAR(15) NULL,
  montant_fcfa             INT UNSIGNED NOT NULL,
  reference_interne        VARCHAR(40) NOT NULL UNIQUE,       -- PAY-20271015-8F3K2
  reference_agregateur     VARCHAR(100) NULL,
  numero_recu              VARCHAR(30) NULL,                  -- paiement en espèces
  statut                   ENUM('initie','en_attente','reussi','echoue','expire') NOT NULL DEFAULT 'initie',
  payload_webhook          JSON NULL,
  encaisse_par             BIGINT UNSIGNED NULL,              -- agent (espèces)
  confirme_at              TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_pay_ref_agr (reference_agregateur),
  CONSTRAINT fk_pay_dis   FOREIGN KEY (distribution_id) REFERENCES distributions(id),
  CONSTRAINT fk_pay_agent FOREIGN KEY (encaisse_par)    REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. SYNCHRONISATION
-- ---------------------------------------------------------------------
CREATE TABLE operations_sync (                                -- OperationSync (idempotence + conflits)
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid_operation   CHAR(36) NOT NULL UNIQUE,                  -- une opération reçue deux fois est ignorée
  appareil_id      BIGINT UNSIGNED NOT NULL,
  entite           VARCHAR(40) NOT NULL,                      -- producteur, parcelle, distribution …
  uuid_entite      CHAR(36) NOT NULL,
  action           ENUM('create','update','delete') NOT NULL,
  payload          JSON NOT NULL,
  version_client   INT UNSIGNED NULL,
  statut           ENUM('appliquee','conflit','refusee') NOT NULL,
  code_erreur      VARCHAR(40) NULL,                          -- PRODUCTEUR_REAFFECTE, VERSION_CONFLIT …
  message          VARCHAR(255) NULL,
  resolu_at        TIMESTAMP NULL,
  recu_at          TIMESTAMP NOT NULL,
  KEY idx_sync_entite (entite, uuid_entite),
  CONSTRAINT fk_sync_app FOREIGN KEY (appareil_id) REFERENCES appareils(id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
