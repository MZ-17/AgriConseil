# -*- coding: utf-8 -*-
"""Génère docs/08-api/openapi.yaml — contrat d'API AgriConseil (tâche 8).
Source de vérité des noms : database/agriconseil_schema.sql et annexe « Référentiel commun »."""
import copy, yaml, sys

S = "#/components/schemas/"
def ref(n): return {"$ref": S + n}
def rresp(n): return {"$ref": "#/components/responses/" + n}
def rpar(n): return {"$ref": "#/components/parameters/" + n}

# ---------------------------------------------------------------- helpers types
def s(t="string", **kw): d = {"type": t}; d.update(kw); return d
def nul(d): d = dict(d); d["nullable"] = True; return d
def en(vals, **kw): return s("string", enum=vals, **kw)
def arr(items, **kw): d = {"type": "array", "items": items}; d.update(kw); return d
def obj(props, req=None, **kw):
    d = {"type": "object", "properties": props}
    if req: d["required"] = req
    d.update(kw); return d
UUID = s(format="uuid", example="5b0e7c1a-3f2d-4c8e-9a61-2d7f0b9c4e11")
DT = s(format="date-time", example="2027-03-14T09:30:00Z")
DATE = s(format="date", example="2027-03-15")
TEL = s(pattern=r"^\+2376[0-9]{8}$", example="+237690123456", description="Mobile camerounais au format international")
FCFA = s("integer", minimum=0, example=8000, description="Montant entier en FCFA")
HA = s("number", format="double", example=1.2534, description="Hectares, 4 décimales")
LAT = s("number", format="double", minimum=-90, maximum=90, example=4.1634)
LNG = s("number", format="double", minimum=-180, maximum=180, example=11.5340)
VERSION = s("integer", minimum=1, example=3, description="Version lue par le client ; si elle a changé côté serveur → 409 VERSION_CONFLIT")

# ---------------------------------------------------------------- énumérations (annexe 12.2)
ENUMS = {
    "Role": ["admin", "delegue", "agent", "producteur"],
    "Langue": ["fr", "en"],
    "StatutFiche": ["brouillon", "valide"],
    "StatutSignalement": ["nouveau", "en_cours", "diagnostique", "clos"],
    "Gravite": ["faible", "moyenne", "forte"],
    "StatutCampagneSms": ["brouillon", "en_attente_validation", "planifiee", "en_cours", "terminee", "rejetee", "annulee"],
    "TypeSms": ["conseil", "meteo", "phytosanitaire", "diagnostic", "systeme"],
    "StatutSms": ["en_attente", "envoye", "delivre", "echec"],
    "StatutDistribution": ["en_attente_paiement", "payee", "remise", "annulee"],
    "ModePaiement": ["orange_money", "especes"],
    "StatutPaiement": ["initie", "en_attente", "reussi", "echoue", "expire"],
    "StatutSync": ["appliquee", "conflit", "refusee"],
    "CodeErreur": ["VERSION_CONFLIT", "PRODUCTEUR_REAFFECTE", "SESSION_REVOQUEE"],
    "TypeAction": ["creation", "modification", "masquage", "restauration", "reaffectation", "connexion",
                   "deconnexion", "export", "envoi_sms", "paiement", "revocation"],
    "Agregateur": ["notchpay", "cinetpay"],
    "Plateforme": ["android", "ios", "web"],
}

schemas = {k: en(v, description=f"Énumération {k} (référentiel commun)") for k, v in ENUMS.items()}

# ---------------------------------------------------------------- enveloppes et erreurs (annexe 12.3)
schemas["Meta"] = obj({"current_page": s("integer", example=1), "per_page": s("integer", example=20),
                       "total": s("integer", example=134), "last_page": s("integer", example=7)})
schemas["Links"] = obj({"next": nul(s(example="/api/v1/producteurs?page=2")), "prev": nul(s(example=None))})
schemas["Message"] = obj({"message": s(example="Opération effectuée")}, ["message"])
schemas["ErreurValidation"] = obj({
    "message": s(example="Les données sont invalides."),
    "errors": s("object", additionalProperties=arr(s()),
                example={"telephone": ["Le numéro doit commencer par +2376."]})}, ["message", "errors"])
schemas["Erreur"] = obj({"message": s(example="Action non autorisée."),
                         "code": nul(ref("CodeErreur"))}, ["message"])
schemas["ErreurConflit"] = obj({
    "message": s(example="Cette fiche a été modifiée entre-temps."),
    "code": ref("CodeErreur"),
    "data": obj({"version_serveur": s("integer", example=4),
                 "fiche_serveur": s("object", description="La donnée telle qu'elle est sur le serveur")})},
    ["message", "code"])

# ---------------------------------------------------------------- objets « mini » réutilisés
schemas["UserMini"] = obj({"uuid": UUID, "nom": s(example="Ateba"), "prenom": nul(s(example="Paul")),
                           "role": ref("Role"), "telephone": TEL})
schemas["VillageMini"] = obj({"id": s("integer", example=12), "nom": s(example="Nkol-Nguet"),
                              "arrondissement_id": s("integer", example=3)})
schemas["ProducteurMini"] = obj({"uuid": UUID, "code_producteur": nul(s(example="AGC-OBA-2027-00042")),
                                 "nom": s(example="Mbarga"), "prenom": nul(s(example="Jeanne")), "telephone": TEL})

# ---------------------------------------------------------------- territoire et référentiels
schemas["ZoneAgroecologique"] = obj({"id": s("integer", example=5), "code": s(example="ZAE5"),
    "nom_fr": s(example="Forêt humide à pluviométrie bimodale"), "nom_en": s(example="Humid forest, bimodal rainfall"),
    "description": nul(s())}, ["id", "code", "nom_fr", "nom_en"])
schemas["ZoneSaisie"] = obj({"code": s(maxLength=10), "nom_fr": s(maxLength=120), "nom_en": s(maxLength=120),
                             "description": nul(s())}, ["code", "nom_fr", "nom_en"])
schemas["Village"] = obj({"id": s("integer", example=12), "nom": s(example="Nkol-Nguet"),
                          "latitude": nul(LAT), "longitude": nul(LNG)})
schemas["Arrondissement"] = obj({"id": s("integer", example=3), "code": s(example="OBA"), "nom": s(example="Obala"),
    "zone_agroecologique_id": s("integer", example=5), "latitude": nul(LAT), "longitude": nul(LNG),
    "villages": arr(ref("Village"))})
schemas["Departement"] = obj({"id": s("integer", example=2), "nom": s(example="Lekié"),
                              "arrondissements": arr(ref("Arrondissement"))})
schemas["Region"] = obj({"id": s("integer", example=1), "code": s(example="CE"), "nom": s(example="Centre"),
                         "departements": arr(ref("Departement"))})
schemas["Organisation"] = obj({"id": s("integer", example=7), "nom": s(example="GIC Espoir de Nkol-Nguet"),
    "type": en(["gic", "cooperative", "association"]), "telephone": nul(TEL), "village": ref("VillageMini")})
schemas["OrganisationSaisie"] = obj({"village_id": s("integer"), "nom": s(maxLength=150),
    "type": en(["gic", "cooperative", "association"]), "telephone": nul(TEL)}, ["village_id", "nom", "type"])
schemas["Culture"] = obj({"id": s("integer", example=1), "code": s(example="CACAO"), "nom_fr": s(example="Cacao"),
    "nom_en": s(example="Cocoa"), "type": en(["vivriere", "rente", "maraichere"]),
    "rendement_reference_t_ha": s("number", example=0.45), "cycle_jours": nul(s("integer")),
    "couleur_carte": s(pattern="^#[0-9A-Fa-f]{6}$", example="#6D4C41")})
schemas["CultureSaisie"] = obj({k: v for k, v in schemas["Culture"]["properties"].items() if k != "id"},
                               ["code", "nom_fr", "nom_en", "type", "rendement_reference_t_ha"])
schemas["CampagneAgricole"] = obj({"id": s("integer", example=4), "libelle": s(example="2027-A"),
    "annee": s("integer", example=2027), "saison": en(["A", "B", "unique"]), "date_debut": DATE,
    "date_fin": DATE, "active": s("boolean", example=True)})
schemas["CampagneAgricoleSaisie"] = obj({k: v for k, v in schemas["CampagneAgricole"]["properties"].items() if k != "id"},
                                        ["libelle", "annee", "saison", "date_debut", "date_fin"])
schemas["CalendrierCultural"] = obj({"id": s("integer", example=21), "culture_id": s("integer", example=2),
    "zone_agroecologique_id": s("integer", example=5),
    "type_activite": en(["preparation_sol", "semis", "fertilisation", "traitement", "sarclage", "recolte", "autre"]),
    "titre_fr": s(example="Premier apport d'engrais"), "titre_en": s(example="First fertilizer application"),
    "conseil_fr": s(), "conseil_en": s(),
    "sms_fr": s(maxLength=160, example="AgriConseil: Mais semé il y a 21 j. Apportez 1 sac NPK 20-10-10 par quart d'ha."),
    "sms_en": s(maxLength=160), "mode_planification": en(["apres_semis", "calendaire"]),
    "jours_apres_semis": nul(s("integer", example=21)), "mois_debut": nul(s("integer", minimum=1, maximum=12)),
    "jour_debut": nul(s("integer", minimum=1, maximum=31)), "duree_jours": s("integer", example=7)})
schemas["CalendrierCulturalSaisie"] = obj({k: v for k, v in schemas["CalendrierCultural"]["properties"].items() if k != "id"},
    ["culture_id", "zone_agroecologique_id", "type_activite", "titre_fr", "titre_en", "conseil_fr", "conseil_en",
     "sms_fr", "sms_en", "mode_planification"])
schemas["Intrant"] = obj({"id": s("integer", example=3), "code": s(example="NPK-20-10-10"),
    "nom_fr": s(example="Engrais NPK 20-10-10"), "nom_en": s(example="NPK 20-10-10 fertilizer"),
    "type": en(["engrais", "semence", "phytosanitaire"]), "unite": en(["sac_50kg", "kg", "litre", "plant", "sachet"]),
    "prix_unitaire_fcfa": dict(FCFA, example=22000), "prix_subventionne_fcfa": dict(FCFA, example=11000),
    "plafond_par_ha": s("number", example=4), "actif": s("boolean", example=True)})
schemas["IntrantSaisie"] = obj({k: v for k, v in schemas["Intrant"]["properties"].items() if k != "id"},
    ["code", "nom_fr", "nom_en", "type", "unite", "prix_unitaire_fcfa", "prix_subventionne_fcfa", "plafond_par_ha"])
schemas["Maladie"] = obj({"id": s("integer", example=9), "culture_id": s("integer", example=1),
    "nom_fr": s(example="Pourriture brune des cabosses"), "nom_en": s(example="Black pod disease"),
    "type": en(["maladie", "ravageur", "carence"]), "symptomes_fr": s(), "symptomes_en": s(),
    "traitement_fr": s(), "traitement_en": s(), "photo_reference_url": nul(s(format="uri"))})
schemas["MaladieSaisie"] = obj({k: v for k, v in schemas["Maladie"]["properties"].items() if k not in ("id", "photo_reference_url")},
    ["culture_id", "nom_fr", "nom_en", "type", "symptomes_fr", "symptomes_en", "traitement_fr", "traitement_en"])
schemas["Dotation"] = obj({"id": s("integer"), "arrondissement_id": s("integer"), "campagne_agricole_id": s("integer"),
    "intrant": ref("Intrant"), "quantite_allouee": s("number", example=800),
    "quantite_distribuee": s("number", example=312.5, description="Calculée"),
    "quantite_restante": s("number", example=487.5, description="Calculée")})
schemas["DotationSaisie"] = obj({"arrondissement_id": s("integer"), "campagne_agricole_id": s("integer"),
    "intrant_id": s("integer"), "quantite_allouee": s("number", minimum=0)},
    ["arrondissement_id", "campagne_agricole_id", "intrant_id", "quantite_allouee"])
schemas["Parametre"] = obj({"cle": s(example="escalade.delai_heures"), "valeur": s(example="48"),
                            "description": nul(s(example="Délai avant escalade d'un signalement non pris en charge"))})

# ---------------------------------------------------------------- utilisateurs, auth, appareils
schemas["User"] = obj({"uuid": UUID, "nom": s(example="Ateba"), "prenom": nul(s(example="Paul")), "telephone": TEL,
    "email": nul(s(format="email", example="p.ateba@agriconseil.cm")), "role": ref("Role"), "langue": ref("Langue"),
    "actif": s("boolean", example=True), "arrondissement": nul(obj({"id": s("integer"), "nom": s(example="Obala")})),
    "derniere_connexion_at": nul(DT), "created_at": DT})
schemas["UserSaisie"] = obj({"nom": s(maxLength=80), "prenom": nul(s(maxLength=80)), "telephone": TEL,
    "email": nul(s(format="email")), "role": ref("Role"), "langue": ref("Langue"),
    "arrondissement_id": nul(s("integer", description="Obligatoire pour délégué et agent")),
    "password": nul(s(format="password", minLength=8, description="Interdit pour un producteur (connexion par code SMS)")),
    "actif": s("boolean", description="false = désactivé ; pour un agent, ses producteurs deviennent « non assignés »")},
    ["nom", "telephone", "role"])
schemas["Agent"] = copy.deepcopy(schemas["User"])
schemas["Agent"]["properties"].update({"villages": arr(ref("VillageMini")),
                                       "nb_producteurs": s("integer", example=58)})
schemas["AgentSaisie"] = obj({"nom": s(maxLength=80), "prenom": nul(s(maxLength=80)), "telephone": TEL,
    "email": nul(s(format="email")), "langue": ref("Langue"), "password": s(format="password", minLength=8),
    "arrondissement_id": s("integer", description="Imposé à l'arrondissement du délégué connecté"),
    "village_ids": arr(s("integer"), description="Secteur couvert"), "actif": s("boolean")},
    ["nom", "telephone", "password", "village_ids"])
schemas["Perimetre"] = obj({
    "arrondissement": nul(obj({"id": s("integer"), "code": s(example="OBA"), "nom": s(example="Obala"),
                               "zone_agroecologique_id": s("integer")})),
    "village_ids": arr(s("integer"), description="Agent : villages de son secteur"),
    "producteur_uuid": nul(s(format="uuid", description="Producteur : sa propre fiche")),
    "permissions": arr(s(), example=["producteurs.creer", "distributions.encaisser", "sms.conseil"])})
schemas["Moi"] = copy.deepcopy(schemas["User"])
schemas["Moi"]["properties"]["perimetre"] = ref("Perimetre")
schemas["AppareilSaisie"] = obj({"uuid": UUID, "nom": s(maxLength=100, example="Tecno Spark 10"),
    "plateforme": ref("Plateforme"), "version_app": nul(s(example="1.0.0"))}, ["uuid", "nom", "plateforme"])
schemas["Appareil"] = obj({"uuid": UUID, "nom": s(example="Tecno Spark 10"), "plateforme": ref("Plateforme"),
    "version_app": nul(s()), "user": ref("UserMini"), "derniere_synchro_at": nul(DT), "revoque_at": nul(DT),
    "created_at": DT})
schemas["ConnexionReponse"] = obj({"data": obj({
    "user": ref("Moi"),
    "token": nul(s(example="12|q8W3kR...", description="Mobile uniquement (jeton Sanctum par appareil). Le web reçoit un cookie de session.")),
    "appareil": nul(ref("Appareil"))})})

# ---------------------------------------------------------------- producteurs
GEOPOINT = {"latitude": nul(LAT), "longitude": nul(LNG)}
PROD_FIELDS = {
    "village_id": s("integer", example=12), "organisation_id": nul(s("integer", example=7)),
    "nom": s(maxLength=80, example="Mbarga"), "prenom": nul(s(maxLength=80, example="Jeanne")), "sexe": en(["M", "F"]),
    "date_naissance": nul(DATE), "annee_naissance": nul(s("integer", minimum=1920, maximum=2015, example=1978)),
    "telephone": dict(TEL, description="Non unique : un téléphone peut être partagé"), "langue": ref("Langue"),
    "point_repere": nul(s(maxLength=255, example="Après l'école publique, 2e piste à gauche")),
    **GEOPOINT, "sms_actif": s("boolean", example=True)}
schemas["Producteur"] = obj({"uuid": UUID, "code_producteur": nul(s(example="AGC-OBA-2027-00042",
        description="Attribué par le serveur à la première synchronisation")),
    **PROD_FIELDS, "village": ref("VillageMini"), "organisation": nul(ref("Organisation")),
    "agent": nul(dict(ref("UserMini"), description="null = producteur non assigné")),
    "statut": ref("StatutFiche"), "motif_rejet": nul(s()), "photo_url": nul(s(format="uri")),
    "consentement_at": DT, "nb_parcelles": s("integer", example=2), "superficie_totale_ha": HA,
    "version": s("integer", example=3), "created_at": DT, "updated_at": DT, "deleted_at": nul(DT)})
schemas["ProducteurCreation"] = obj({"uuid": dict(UUID, description="Généré par le client (hors ligne)"),
    **PROD_FIELDS, "consentement": s("boolean", enum=[True], description="Doit valoir true ; le serveur enregistre consentement_at")},
    ["uuid", "village_id", "nom", "sexe", "telephone", "consentement"])
schemas["ProducteurModification"] = obj({**PROD_FIELDS, "version": VERSION}, ["version"])
schemas["Affectation"] = obj({"id": s("integer"), "agent": ref("UserMini"),
    "affecte_par": nul(dict(ref("UserMini"), description="null = l'agent a créé la fiche")),
    "date_debut": DT, "date_fin": nul(dict(DT, description="null = affectation en cours")),
    "motif": nul(s(example="Départ de l'agent Ndzana"))})
schemas["Reaffectation"] = obj({"agent_uuid": UUID, "motif": s(maxLength=255, example="Redécoupage des secteurs"),
                                "version": VERSION}, ["agent_uuid", "motif"])
schemas["PieceProducteur"] = obj({"uuid": UUID,
    "type": en(["cni_recto", "cni_verso", "carte_membre", "attestation", "autre"]),
    "url": s(format="uri", description="URL signée, valable 10 minutes (disque privé)"), "created_at": DT})

# ---------------------------------------------------------------- parcelles
POLY = obj({"type": en(["Polygon"]), "coordinates": arr(arr(arr(s("number"), minItems=2, maxItems=2)))},
           ["type", "coordinates"], description="GeoJSON Polygon, coordonnées [longitude, latitude], anneau fermé",
           example={"type": "Polygon", "coordinates": [[[11.5331, 4.1629], [11.5352, 4.1631], [11.5349, 4.1644],
                                                       [11.5330, 4.1641], [11.5331, 4.1629]]]})
schemas["Polygone"] = POLY
schemas["Parcelle"] = obj({"uuid": UUID, "producteur": ref("ProducteurMini"), "nom": s(example="Champ derrière la case"),
    "polygone": ref("Polygone"), "nb_sommets": s("integer", example=4),
    "superficie_ha": dict(HA, description="Calcul serveur, fait foi"),
    "superficie_mobile_ha": nul(dict(HA, description="Calcul du téléphone, pour le contrôle d'écart")),
    "perimetre_m": nul(s("number", example=468.2)), "precision_moyenne_m": nul(s("number", example=4.5)),
    "mode_releve": en(["marche", "sommets"]), "centroide_lat": nul(LAT), "centroide_lng": nul(LNG),
    "releve_par": nul(ref("UserMini")), "releve_le": nul(DT),
    "cultures": arr(ref("CultureParcelle")), "version": s("integer", example=1),
    "created_at": DT, "updated_at": DT})
schemas["ParcelleCreation"] = obj({"uuid": UUID, "producteur_uuid": UUID, "nom": s(maxLength=100),
    "polygone": ref("Polygone"), "superficie_mobile_ha": nul(HA), "precision_moyenne_m": nul(s("number")),
    "mode_releve": en(["marche", "sommets"]), "releve_le": DT},
    ["uuid", "producteur_uuid", "nom", "polygone", "mode_releve", "releve_le"])
schemas["ParcelleModification"] = obj({"nom": s(maxLength=100),
    "polygone": dict(ref("Polygone"), description="Mobile uniquement (nouveau relevé GPS)"),
    "superficie_mobile_ha": nul(HA), "version": VERSION}, ["version"])
schemas["GeoJsonParcelles"] = obj({"type": en(["FeatureCollection"]), "features": arr(obj({
    "type": en(["Feature"]), "geometry": ref("Polygone"),
    "properties": obj({"uuid": UUID, "nom": s(), "superficie_ha": HA, "producteur_uuid": UUID,
                       "producteur_nom": s(example="Mbarga Jeanne"), "culture_principale": nul(s(example="CACAO")),
                       "couleur": s(example="#6D4C41")})}))})
schemas["CultureParcelle"] = obj({"uuid": UUID, "parcelle_uuid": UUID, "culture": ref("Culture"),
    "campagne_agricole_id": s("integer", example=4), "superficie_cultivee_ha": HA, "date_semis": nul(DATE),
    "variete": nul(s(example="CMS 8704")), "rendement_observe_t_ha": nul(s("number")),
    "production_estimee_t": s("number", example=2.1, description="superficie × rendement (observé sinon référence)"),
    "statut": en(["en_cours", "recoltee", "abandonnee"]), "version": s("integer")})
schemas["CultureParcelleSaisie"] = obj({"uuid": UUID, "parcelle_uuid": UUID, "culture_id": s("integer"),
    "campagne_agricole_id": s("integer"), "superficie_cultivee_ha": HA, "date_semis": nul(DATE),
    "variete": nul(s(maxLength=80)), "rendement_observe_t_ha": nul(s("number")),
    "statut": en(["en_cours", "recoltee", "abandonnee"]), "version": dict(VERSION, description="Obligatoire en modification")},
    ["culture_id", "campagne_agricole_id", "superficie_cultivee_ha"])

# ---------------------------------------------------------------- distributions et paiements
schemas["LigneDistribution"] = obj({"intrant": ref("Intrant"), "quantite": s("number", example=2),
    "prix_unitaire_fcfa": FCFA, "prix_subventionne_fcfa": FCFA,
    "montant_fcfa": dict(FCFA, example=44000), "quote_part_fcfa": dict(FCFA, example=22000)})
schemas["Paiement"] = obj({"uuid": UUID, "distribution_uuid": UUID, "mode": ref("ModePaiement"),
    "agregateur": nul(ref("Agregateur")), "telephone_payeur": nul(TEL), "montant_fcfa": FCFA,
    "reference_interne": s(example="PAY-20271015-8F3K2"), "reference_agregateur": nul(s(example="trx.a1b2c3d4")),
    "numero_recu": nul(s(example="REC-OBA-000187")), "statut": ref("StatutPaiement"),
    "encaisse_par": nul(ref("UserMini")), "confirme_at": nul(DT), "created_at": DT,
    "instructions": nul(s(example="Validez le paiement sur votre téléphone : composez #150*50# puis votre code secret.",
                          description="Renvoyé seulement à l'initiation d'un paiement Orange Money"))})
schemas["Distribution"] = obj({"uuid": UUID, "numero": nul(s(example="DIS-OBA-2027-00012")),
    "producteur": ref("ProducteurMini"), "agent": ref("UserMini"), "campagne_agricole_id": s("integer"),
    "lignes": arr(ref("LigneDistribution")), "montant_total_fcfa": dict(FCFA, example=44000),
    "quote_part_fcfa": dict(FCFA, example=22000), "statut": ref("StatutDistribution"),
    "photo_bon_url": nul(s(format="uri")), "remise_at": nul(DT), "paiements": arr(ref("Paiement")),
    "version": s("integer"), "created_at": DT, "updated_at": DT})
schemas["DistributionSaisie"] = obj({"uuid": dict(UUID, description="Création uniquement"),
    "producteur_uuid": UUID, "campagne_agricole_id": s("integer"),
    "lignes": arr(obj({"intrant_id": s("integer"), "quantite": s("number", minimum=0.01)}, ["intrant_id", "quantite"]),
                  minItems=1),
    "version": dict(VERSION, description="Obligatoire en modification")},
    ["producteur_uuid", "campagne_agricole_id", "lignes"])
schemas["PaiementOrangeMoney"] = obj({"uuid": dict(UUID, description="Généré par le client : un double clic ne crée pas deux paiements"),
    "telephone_payeur": dict(TEL, description="Numéro Orange Money (655-659, 69x)")}, ["uuid", "telephone_payeur"])
schemas["PaiementEspeces"] = obj({"uuid": UUID, "montant_fcfa": FCFA, "numero_recu": s(maxLength=30)},
                                 ["uuid", "montant_fcfa", "numero_recu"])

# ---------------------------------------------------------------- signalements
schemas["PhotoSignalement"] = obj({"uuid": UUID, "url": s(format="uri")})
schemas["Diagnostic"] = obj({"uuid": UUID, "agent": ref("UserMini"), "maladie": nul(ref("Maladie")),
    "autre_maladie": nul(s()), "gravite": ref("Gravite"),
    "recommandation": s(maxLength=480, example="Récoltez et enterrez les cabosses atteintes, traitez au fongicide cuivrique."),
    "diagnostique_at": DT})
schemas["DiagnosticSaisie"] = obj({"uuid": UUID, "maladie_id": nul(s("integer")), "autre_maladie": nul(s(maxLength=150)),
    "gravite": ref("Gravite"), "recommandation": s(maxLength=480),
    "envoyer_sms": s("boolean", default=True, description="Envoie la recommandation au producteur par SMS")},
    ["uuid", "gravite", "recommandation"])
schemas["Signalement"] = obj({"uuid": UUID, "code_suivi": nul(s(example="SIG-2027-000123")),
    "producteur": ref("ProducteurMini"), "parcelle_uuid": nul(s(format="uuid")), "culture": ref("Culture"),
    "saisi_par": ref("UserMini"), "description": nul(s(maxLength=500)), **GEOPOINT,
    "statut": ref("StatutSignalement"), "escalade_at": nul(dict(DT, description="Rempli après 48 h sans prise en charge")),
    "photos": arr(ref("PhotoSignalement")), "diagnostic": nul(ref("Diagnostic")), "version": s("integer"),
    "created_at": DT})

# ---------------------------------------------------------------- SMS
CRITERES = obj({"arrondissement_ids": arr(s("integer")), "village_ids": arr(s("integer")),
                "culture_ids": arr(s("integer")), "producteur_uuids": arr(s(format="uuid")),
                "langue": nul(ref("Langue"))}, description="Filtres cumulés (ET). Restreints au périmètre de l'auteur.")
schemas["CriteresCiblage"] = CRITERES
schemas["ModeleSms"] = obj({"id": s("integer"), "code": s(example="ALERTE_PLUIE"), "type": ref("TypeSms"),
    "contenu_fr": s(maxLength=480, example="AgriConseil: Fortes pluies attendues à {village} demain. Reportez le traitement."),
    "contenu_en": s(maxLength=480), "actif": s("boolean")})
schemas["ModeleSmsSaisie"] = obj({k: v for k, v in schemas["ModeleSms"]["properties"].items() if k != "id"},
                                 ["code", "type", "contenu_fr", "contenu_en"])
schemas["CampagneSmsSaisie"] = obj({"uuid": UUID, "type": ref("TypeSms"), "titre": s(maxLength=120),
    "modele_sms_id": nul(s("integer")), "message_fr": s(maxLength=480), "message_en": s(maxLength=480),
    "criteres": ref("CriteresCiblage"), "planifiee_pour": nul(dict(DT, description="null = envoi immédiat"))},
    ["uuid", "type", "titre", "message_fr", "message_en", "criteres"])
schemas["ApercuCampagne"] = obj({"nb_destinataires": s("integer", example=412), "nb_segments": s("integer", example=1),
    "cout_estime_fcfa": dict(FCFA, example=10300), "necessite_validation": s("boolean", example=False,
        description="true au-delà du seuil sms.seuil_validation (1 000 destinataires)"),
    "exclus_stop": s("integer", example=6, description="Producteurs ayant répondu STOP (sms_actif = false)"),
    "exemple_fr": s(), "exemple_en": s()})
schemas["CampagneSms"] = obj({"uuid": UUID, "type": ref("TypeSms"),
    "origine": en(["delegue", "admin", "agent", "calendrier", "meteo"]), "titre": s(), "message_fr": s(),
    "message_en": s(), "criteres": ref("CriteresCiblage"), "statut": ref("StatutCampagneSms"),
    "planifiee_pour": nul(DT), "nb_destinataires": s("integer"), "nb_segments": s("integer"),
    "cout_estime_fcfa": FCFA, "cree_par": nul(ref("UserMini")), "valide_par": nul(ref("UserMini")),
    "valide_at": nul(DT), "motif_rejet": nul(s()),
    "statistiques": obj({"en_attente": s("integer"), "envoye": s("integer"), "delivre": s("integer"), "echec": s("integer")}),
    "created_at": DT})
schemas["SmsLog"] = obj({"id": s("integer"), "producteur": nul(ref("ProducteurMini")), "telephone": TEL,
    "langue": ref("Langue"), "contenu": s(), "nb_segments": s("integer"), "statut": ref("StatutSms"),
    "tentatives": s("integer"), "erreur": nul(s()), "envoye_at": nul(DT), "delivre_at": nul(DT)})
schemas["ConseilAgent"] = obj({"producteur_uuids": arr(s(format="uuid"), minItems=1,
        description="Uniquement des producteurs affectés à l'agent"),
    "message_fr": s(maxLength=320), "message_en": s(maxLength=320)}, ["producteur_uuids", "message_fr", "message_en"])

# ---------------------------------------------------------------- synchronisation
schemas["OperationSync"] = obj({"uuid_operation": dict(UUID, description="Une opération reçue deux fois n'est appliquée qu'une fois"),
    "entite": en(["producteur", "parcelle", "culture_parcelle", "distribution", "signalement", "diagnostic"]),
    "uuid_entite": UUID, "action": en(["create", "update", "delete"]),
    "version_client": nul(dict(VERSION, description="Obligatoire pour update et delete")),
    "payload": s("object", description="Même contenu que le corps de la route en ligne correspondante"),
    "cree_le": dict(DT, description="Heure de la saisie sur le téléphone")},
    ["uuid_operation", "entite", "uuid_entite", "action", "payload", "cree_le"])
schemas["SyncPush"] = obj({"appareil_uuid": UUID, "operations": arr(ref("OperationSync"), minItems=1, maxItems=100)},
                          ["appareil_uuid", "operations"])
schemas["ResultatOperation"] = obj({"uuid_operation": UUID, "statut": ref("StatutSync"),
    "code_erreur": nul(ref("CodeErreur")), "message": nul(s(example="Ce producteur a été réaffecté à un autre agent.")),
    "version_serveur": nul(s("integer")), "donnee_serveur": nul(s("object", description="Fiche serveur en cas de conflit")),
    "erreurs": nul(s("object", description="Erreurs de validation (statut refusee)"))})
schemas["SyncPushReponse"] = obj({"data": obj({"resultats": arr(ref("ResultatOperation")),
                                               "curseur": s(example="2027-03-14T09:30:00Z#18342")})})
schemas["SyncPullReponse"] = obj({"data": obj({
    "changements": obj({"producteurs": arr(ref("Producteur")), "parcelles": arr(ref("Parcelle")),
                        "cultures_parcelles": arr(ref("CultureParcelle")), "distributions": arr(ref("Distribution")),
                        "signalements": arr(ref("Signalement"))}),
    "supprimes": s("object", additionalProperties=arr(s(format="uuid")),
                   description="uuid masqués depuis le curseur, par entité", example={"parcelles": []}),
    "retires": s("object", additionalProperties=arr(s(format="uuid")),
                 description="uuid qui ne sont plus dans le périmètre (réaffectation) : à retirer du téléphone",
                 example={"producteurs": ["5b0e7c1a-3f2d-4c8e-9a61-2d7f0b9c4e11"]}),
    "curseur": s(), "a_suivre": s("boolean", description="true : rappeler pull avec le nouveau curseur")})})
schemas["SyncReference"] = obj({"data": obj({"version_reference": s(example="2027-03-01T00:00:00Z"),
    "cultures": arr(ref("Culture")), "campagnes_agricoles": arr(ref("CampagneAgricole")),
    "calendrier_cultural": arr(ref("CalendrierCultural")), "intrants": arr(ref("Intrant")),
    "maladies": arr(ref("Maladie")), "modeles_sms": arr(ref("ModeleSms")), "villages": arr(ref("Village")),
    "organisations": arr(ref("Organisation")),
    "parametres": s("object", additionalProperties=s(), example={"parcelle.ecart_superficie_max_pct": "10"})})})

# ---------------------------------------------------------------- divers
schemas["Notification"] = obj({"id": UUID, "type": s(example="signalement.escalade"), "titre": s(), "corps": s(),
    "donnees": s("object", example={"signalement_uuid": "5b0e7c1a-3f2d-4c8e-9a61-2d7f0b9c4e11"}),
    "lu_at": nul(DT), "created_at": DT})
schemas["JournalActivite"] = obj({"id": s("integer"), "user": nul(ref("UserMini")), "action": ref("TypeAction"),
    "sujet_type": nul(s(example="producteur")), "sujet_uuid": nul(s(format="uuid")),
    "details": nul(s("object", example={"avant": {"agent": "Ndzana"}, "apres": {"agent": "Ateba"}})),
    "ip": nul(s(example="41.202.219.10")), **GEOPOINT, "created_at": DT})
schemas["Statistiques"] = obj({"data": obj({
    "perimetre": s(example="Arrondissement d'Obala"),
    "producteurs": obj({"total": s("integer", example=1340), "valides": s("integer"), "brouillons": s("integer"),
                        "femmes_pct": s("number", example=41.5), "non_assignes": s("integer")}),
    "parcelles": obj({"total": s("integer"), "superficie_totale_ha": HA}),
    "production_estimee": arr(obj({"culture": s(example="CACAO"), "superficie_ha": HA, "production_t": s("number")})),
    "distributions": obj({"nombre": s("integer"), "montant_total_fcfa": FCFA, "quote_part_encaissee_fcfa": FCFA,
                          "orange_money_pct": s("number", example=63.2)}),
    "signalements": obj({"nouveaux": s("integer"), "en_cours": s("integer"), "escalades": s("integer"),
                         "delai_moyen_diagnostic_h": s("number", example=19.4)}),
    "sms": obj({"envoyes_30j": s("integer"), "taux_livraison_pct": s("number", example=94.1)}),
    "evolution": arr(obj({"mois": s(example="2027-03"), "producteurs": s("integer"), "distributions": s("integer")}))})})

for k in list(schemas):  # sanity
    pass

# ---------------------------------------------------------------- composants communs
parameters = {
    "AcceptLanguage": {"name": "Accept-Language", "in": "header", "required": False,
                       "description": "Langue des messages renvoyés", "schema": ref("Langue")},
    "Page": {"name": "page", "in": "query", "schema": s("integer", minimum=1, default=1)},
    "ParPage": {"name": "per_page", "in": "query", "schema": s("integer", minimum=1, maximum=100, default=20)},
    "Recherche": {"name": "q", "in": "query", "description": "Recherche texte (nom, prénom, téléphone, code)",
                  "schema": s()},
    "Uuid": {"name": "uuid", "in": "path", "required": True, "schema": s(format="uuid")},
    "Id": {"name": "id", "in": "path", "required": True, "schema": s("integer")},
    "CampagneId": {"name": "campagne_agricole_id", "in": "query", "schema": s("integer"),
                   "description": "Par défaut : campagne active"},
    "ArrondissementId": {"name": "arrondissement_id", "in": "query", "schema": s("integer"),
                         "description": "Admin uniquement (le délégué et l'agent sont limités à leur périmètre)"},
    "VillageId": {"name": "village_id", "in": "query", "schema": s("integer")},
    "AvecMasques": {"name": "avec_masques", "in": "query", "schema": s("boolean", default=False),
                    "description": "Inclut les fiches masquées (admin, délégué)"},
}
def jresp(desc, schema, example=None):
    m = {"schema": schema}
    if example is not None: m["example"] = example
    return {"description": desc, "content": {"application/json": m}}
responses = {
    "NonAuthentifie": jresp("Jeton absent, expiré ou révoqué (code SESSION_REVOQUEE si l'appareil a été révoqué)",
                            ref("Erreur"), {"message": "Session révoquée.", "code": "SESSION_REVOQUEE"}),
    "Interdit": jresp("Rôle ou périmètre non autorisé (Policy)", ref("Erreur")),
    "Introuvable": jresp("Ressource introuvable ou hors périmètre", ref("Erreur"), {"message": "Ressource introuvable."}),
    "Invalide": jresp("Données invalides (Form Request)", ref("ErreurValidation")),
    "Conflit": jresp("Conflit : VERSION_CONFLIT ou PRODUCTEUR_REAFFECTE", ref("ErreurConflit")),
    "TropDeRequetes": {"description": "Trop de tentatives ou plafond atteint",
                       "headers": {"Retry-After": {"schema": s("integer"), "description": "Secondes avant nouvel essai"}},
                       "content": {"application/json": {"schema": ref("Erreur")}}},
    "SansContenu": {"description": "Succès sans contenu (suppression, masquage, déconnexion)"},
}

# ---------------------------------------------------------------- construction des opérations
paths = {}
ROLE_FR = {"admin": "administrateur", "delegue": "délégué", "agent": "agent", "producteur": "producteur", "public": "public"}

def env_one(schema, msg=False):
    p = {"data": schema}
    if msg: p["message"] = s(example="Enregistré")
    return obj(p, ["data"])
def env_list(schema):
    return obj({"data": arr(schema), "meta": ref("Meta"), "links": ref("Links")}, ["data", "meta", "links"])

def op(method, path, tag, summary, roles, desc="", params=None, body=None, ok=None, code=200, errs=None,
       opid=None, multipart=False, public=False, ok_desc=None, extra_resp=None, ok_content=None):
    errs = errs if errs is not None else []
    o = {"tags": [tag], "summary": summary, "operationId": opid}
    rl = ", ".join(ROLE_FR.get(r.split(" ")[0], r) + (r[len(r.split(" ")[0]):] if " " in r else "") for r in roles)
    o["description"] = (f"**Rôles :** {rl}\n\n" + desc).strip()
    o["x-roles"] = [r.split(" ")[0] for r in roles]
    ps = [rpar("AcceptLanguage")] + (params or [])
    o["parameters"] = ps
    if body is not None:
        ct = "multipart/form-data" if multipart else "application/json"
        o["requestBody"] = {"required": True, "content": {ct: {"schema": body}}}
    r = {}
    if ok_content is not None:
        r[str(code)] = {"description": ok_desc or "Succès", "content": ok_content}
    elif ok is None:
        r[str(code)] = rresp("SansContenu") if code == 204 else {"description": ok_desc or "Succès"}
    else:
        r[str(code)] = jresp(ok_desc or "Succès", ok)
    if not public:
        r["401"] = rresp("NonAuthentifie")
        r["403"] = rresp("Interdit")
    for e in errs:
        r[{"404": "404", "409": "409", "422": "422", "429": "429"}[e]] = rresp(
            {"404": "Introuvable", "409": "Conflit", "422": "Invalide", "429": "TropDeRequetes"}[e])
    if extra_resp: r.update(extra_resp)
    o["responses"] = r
    if public: o["security"] = []
    paths.setdefault(path, {})[method] = o

UP, ID = rpar("Uuid"), rpar("Id")
PAGE = [rpar("Page"), rpar("ParPage")]
def q(name, schema, desc=None, required=False):
    d = {"name": name, "in": "query", "schema": schema, "required": required}
    if desc: d["description"] = desc
    return d

# ===== Système
op("get", "/ping", "Système", "Route de test (web et mobile)", ["public"], public=True, opid="ping",
   desc="Vérifie que l'API répond. Appelée au démarrage du web et du mobile (tâche 9).",
   ok=obj({"data": obj({"statut": s(example="ok"), "application": s(example="AgriConseil API"),
                        "version": s(example="1.0.0"), "heure_serveur": DT})}))

# ===== Authentification
op("post", "/auth/login", "Authentification", "Connexion par mot de passe", ["public"], public=True, opid="login",
   desc="Administrateur, délégué et agent.\n\n- **Web** : appeler d'abord `GET /sanctum/csrf-cookie`, puis cette route avec "
        "`X-XSRF-TOKEN` ; la session est un cookie (pas de `token` dans la réponse).\n"
        "- **Mobile** : envoyer `appareil` ; la réponse contient un jeton Sanctum propre à cet appareil.\n\n"
        "5 essais par minute et par téléphone, puis 429. Compte désactivé : 403.",
   body=obj({"identifiant": s(description="Téléphone (+2376…) ou e-mail", example="+237690123456"),
             "password": s(format="password", example="MotDePasse#2027"), "appareil": nul(ref("AppareilSaisie"))},
            ["identifiant", "password"]),
   ok=ref("ConnexionReponse"), errs=["422", "429"],
   extra_resp={"403": jresp("Compte désactivé", ref("Erreur"))})
op("post", "/auth/logout", "Authentification", "Déconnexion", ["admin", "delegue", "agent", "producteur"],
   opid="logout", code=204, desc="Supprime le jeton de l'appareil (mobile) ou la session (web).")
op("post", "/auth/code", "Authentification", "Demander un code SMS (producteur)", ["public"], public=True, opid="demanderCode",
   desc="Envoie un code à 6 chiffres valable 10 minutes. La réponse est la même que le numéro existe ou non. "
        "3 demandes par heure et par numéro.",
   body=obj({"telephone": TEL}, ["telephone"]), code=202, ok=ref("Message"), errs=["422", "429"])
op("post", "/auth/code/verifier", "Authentification", "Vérifier le code SMS et se connecter (producteur)", ["public"],
   public=True, opid="verifierCode", desc="5 essais par code ; au-delà, le code est annulé.",
   body=obj({"telephone": TEL, "code": s(pattern="^[0-9]{6}$", example="482913"), "appareil": ref("AppareilSaisie")},
            ["telephone", "code", "appareil"]),
   ok=ref("ConnexionReponse"), errs=["422", "429"])
op("get", "/auth/me", "Authentification", "Personne connectée, rôle et périmètre",
   ["admin", "delegue", "agent", "producteur"], opid="moi", ok=env_one(ref("Moi")))
op("patch", "/auth/me", "Authentification", "Modifier son profil (langue, e-mail)",
   ["admin", "delegue", "agent", "producteur"], opid="modifierMoi",
   body=obj({"langue": ref("Langue"), "email": nul(s(format="email")), "prenom": nul(s())}),
   ok=env_one(ref("Moi"), True), errs=["422"])
op("put", "/auth/me/mot-de-passe", "Authentification", "Changer son mot de passe", ["admin", "delegue", "agent"],
   opid="changerMotDePasse", body=obj({"mot_de_passe_actuel": s(format="password"),
                                       "password": s(format="password", minLength=8),
                                       "password_confirmation": s(format="password")},
                                      ["mot_de_passe_actuel", "password", "password_confirmation"]),
   code=204, errs=["422"])
op("post", "/auth/mot-de-passe-oublie", "Authentification", "Demander un code de réinitialisation", ["public"],
   public=True, opid="motDePasseOublie", desc="Code envoyé par SMS (ou par e-mail si l'identifiant est un e-mail).",
   body=obj({"identifiant": s(example="+237690123456")}, ["identifiant"]), code=202, ok=ref("Message"), errs=["422", "429"])
op("post", "/auth/mot-de-passe/reinitialiser", "Authentification", "Réinitialiser le mot de passe avec le code",
   ["public"], public=True, opid="reinitialiserMotDePasse",
   body=obj({"identifiant": s(), "code": s(pattern="^[0-9]{6}$"), "password": s(format="password", minLength=8),
             "password_confirmation": s(format="password")}, ["identifiant", "code", "password", "password_confirmation"]),
   ok=ref("Message"), errs=["422", "429"])

# ===== Utilisateurs (admin)
op("get", "/users", "Utilisateurs", "Lister les comptes", ["admin"], opid="listerUsers",
   params=PAGE + [rpar("Recherche"), q("role", ref("Role")), q("actif", s("boolean")), rpar("ArrondissementId")],
   ok=env_list(ref("User")))
op("post", "/users", "Utilisateurs", "Créer un compte", ["admin"], opid="creerUser", body=ref("UserSaisie"),
   code=201, ok=env_one(ref("User"), True), errs=["422"])
op("get", "/users/{uuid}", "Utilisateurs", "Détail d'un compte", ["admin"], params=[UP], opid="voirUser",
   ok=env_one(ref("User")), errs=["404"])
op("put", "/users/{uuid}", "Utilisateurs", "Modifier, activer ou désactiver un compte", ["admin"], params=[UP],
   opid="modifierUser", desc="Désactiver un agent rend ses producteurs « non assignés » et révoque ses appareils.",
   body=ref("UserSaisie"), ok=env_one(ref("User"), True), errs=["404", "422"])
op("delete", "/users/{uuid}", "Utilisateurs", "Masquer un compte", ["admin"], params=[UP], opid="masquerUser",
   code=204, errs=["404"])

# ===== Agents
op("get", "/agents", "Agents", "Lister les agents", ["admin", "delegue (son arrondissement)"], opid="listerAgents",
   params=PAGE + [rpar("Recherche"), q("actif", s("boolean")), rpar("ArrondissementId"), rpar("VillageId")],
   ok=env_list(ref("Agent")))
op("post", "/agents", "Agents", "Créer un agent", ["admin", "delegue (son arrondissement)"], opid="creerAgent",
   body=ref("AgentSaisie"), code=201, ok=env_one(ref("Agent"), True), errs=["422"])
op("get", "/agents/{uuid}", "Agents", "Détail d'un agent", ["admin", "delegue (son arrondissement)"], params=[UP],
   opid="voirAgent", ok=env_one(ref("Agent")), errs=["404"])
op("put", "/agents/{uuid}", "Agents", "Modifier, activer ou désactiver un agent", ["admin", "delegue (son arrondissement)"],
   params=[UP], opid="modifierAgent", body=ref("AgentSaisie"), ok=env_one(ref("Agent"), True), errs=["404", "422"])
op("delete", "/agents/{uuid}", "Agents", "Masquer un agent", ["admin", "delegue (son arrondissement)"], params=[UP],
   opid="masquerAgent", desc="Ses producteurs deviennent « non assignés » (affectation clôturée).", code=204, errs=["404"])
op("put", "/agents/{uuid}/villages", "Agents", "Définir le secteur (villages) d'un agent",
   ["admin", "delegue (son arrondissement)"], params=[UP], opid="secteurAgent",
   body=obj({"village_ids": arr(s("integer"), minItems=1)}, ["village_ids"]), ok=env_one(ref("Agent"), True),
   errs=["404", "422"])

# ===== Territoire
ALL = ["admin", "delegue", "agent", "producteur"]
op("get", "/zones", "Territoire", "Zones agroécologiques", ALL, opid="listerZones", ok=obj({"data": arr(ref("ZoneAgroecologique"))}))
op("post", "/zones", "Territoire", "Créer une zone", ["admin"], opid="creerZone", body=ref("ZoneSaisie"), code=201,
   ok=env_one(ref("ZoneAgroecologique"), True), errs=["422"])
op("put", "/zones/{id}", "Territoire", "Modifier une zone", ["admin"], params=[ID], opid="modifierZone",
   body=ref("ZoneSaisie"), ok=env_one(ref("ZoneAgroecologique"), True), errs=["404", "422"])
op("get", "/territoire", "Territoire", "Arbre régions → départements → arrondissements → villages", ALL,
   opid="territoire", desc="Limité au périmètre : le délégué et l'agent ne reçoivent que leur arrondissement.",
   params=[rpar("ArrondissementId")], ok=obj({"data": arr(ref("Region"))}))
op("get", "/organisations", "Territoire", "GIC et coopératives", ["admin", "delegue", "agent"], opid="listerOrganisations",
   params=PAGE + [rpar("VillageId"), rpar("Recherche")], ok=env_list(ref("Organisation")))
op("post", "/organisations", "Territoire", "Créer une organisation", ["admin", "delegue", "agent"],
   opid="creerOrganisation", body=ref("OrganisationSaisie"), code=201, ok=env_one(ref("Organisation"), True), errs=["422"])

# ===== Producteurs
PROD_ROLES = ["admin", "delegue (son arrondissement)", "agent (ses producteurs)"]
op("get", "/producteurs", "Producteurs", "Lister les producteurs", PROD_ROLES, opid="listerProducteurs",
   params=PAGE + [rpar("Recherche"), rpar("VillageId"), q("statut", ref("StatutFiche")),
                  q("agent_uuid", s(format="uuid")), rpar("ArrondissementId"), q("culture_id", s("integer")),
                  q("sexe", en(["M", "F"])), rpar("AvecMasques"),
                  q("tri", en(["nom", "-created_at", "village"]), "Tri ; « - » = décroissant")],
   ok=env_list(ref("Producteur")))
op("post", "/producteurs", "Producteurs", "Créer un producteur", ["agent", "delegue", "admin"], opid="creerProducteur",
   desc="L'`uuid` est généré par le client. Le producteur est affecté à l'agent qui le crée (ligne dans `affectations`). "
        "Le serveur attribue `code_producteur`. Si un doublon probable existe (même nom, prénom, année, village), "
        "la réponse 422 contient `errors.doublon` avec l'uuid trouvé.",
   body=ref("ProducteurCreation"), code=201, ok=env_one(ref("Producteur"), True), errs=["422"])
op("get", "/producteurs/non-assignes", "Producteurs", "Producteurs sans agent", ["admin", "delegue (son arrondissement)"],
   opid="producteursNonAssignes", params=PAGE + [rpar("VillageId")], ok=env_list(ref("Producteur")))
op("get", "/producteurs/doublons", "Producteurs", "Chercher un doublon avant création", ["admin", "delegue", "agent"],
   opid="doublonsProducteur", params=[q("nom", s(), required=True), q("prenom", s()), q("annee_naissance", s("integer")),
                                      q("village_id", s("integer"), required=True), q("telephone", TEL)],
   ok=obj({"data": arr(ref("ProducteurMini"))}))
op("get", "/producteurs/{uuid}", "Producteurs", "Détail d'un producteur", PROD_ROLES + ["producteur (sa fiche)"],
   params=[UP], opid="voirProducteur", ok=env_one(ref("Producteur")), errs=["404"])
op("put", "/producteurs/{uuid}", "Producteurs", "Modifier un producteur", PROD_ROLES, params=[UP], opid="modifierProducteur",
   desc="`version` obligatoire. Version différente → **409 VERSION_CONFLIT** avec la fiche serveur. "
        "Ancien agent après réaffectation → **409 PRODUCTEUR_REAFFECTE**.",
   body=ref("ProducteurModification"), ok=env_one(ref("Producteur"), True), errs=["404", "409", "422"])
op("delete", "/producteurs/{uuid}", "Producteurs", "Masquer un producteur", PROD_ROLES, params=[UP],
   opid="masquerProducteur", desc="Suppression douce (`deleted_at`) et ligne de journal.", code=204, errs=["404"])
op("post", "/producteurs/{uuid}/restaurer", "Producteurs", "Restaurer un producteur masqué", ["admin", "delegue (son arrondissement)"],
   params=[UP], opid="restaurerProducteur", ok=env_one(ref("Producteur"), True), errs=["404"])
op("post", "/producteurs/{uuid}/valider", "Producteurs", "Valider ou renvoyer une fiche", ["admin", "delegue (son arrondissement)"],
   params=[UP], opid="validerProducteur",
   desc="`valide: true` → statut `valide`. `valide: false` → reste `brouillon` avec `motif_rejet` (notification à l'agent).",
   body=obj({"valide": s("boolean"), "motif_rejet": nul(s(maxLength=255)), "version": VERSION}, ["valide", "version"]),
   ok=env_one(ref("Producteur"), True), errs=["404", "409", "422"])
op("post", "/producteurs/{uuid}/reaffecter", "Producteurs", "Réaffecter à un autre agent", ["admin", "delegue (son arrondissement)"],
   params=[UP], opid="reaffecterProducteur",
   desc="Clôt l'affectation en cours (`date_fin`), en ouvre une nouvelle, notifie les deux agents. "
        "Fonctionne aussi pour un producteur non assigné. L'agent cible doit couvrir le village du producteur (sinon 422).",
   body=ref("Reaffectation"), ok=env_one(ref("Producteur"), True), errs=["404", "409", "422"])
op("get", "/producteurs/{uuid}/affectations", "Producteurs", "Historique des affectations", PROD_ROLES, params=[UP],
   opid="historiqueAffectations", ok=obj({"data": arr(ref("Affectation"))}), errs=["404"])
op("post", "/producteurs/{uuid}/pieces", "Producteurs", "Envoyer une pièce (CNI, carte de membre…)",
   ["agent (ses producteurs)"], params=[UP], opid="envoyerPiece", multipart=True,
   desc="JPEG ou PNG, 5 Mo maximum, stocké sur le disque privé.",
   body=obj({"uuid": UUID, "type": en(["cni_recto", "cni_verso", "carte_membre", "attestation", "autre"]),
             "fichier": s(format="binary")}, ["uuid", "type", "fichier"]),
   code=201, ok=env_one(ref("PieceProducteur"), True), errs=["404", "422"])
op("get", "/producteurs/{uuid}/pieces", "Producteurs", "Pièces d'un producteur", PROD_ROLES, params=[UP],
   opid="listerPieces", ok=obj({"data": arr(ref("PieceProducteur"))}), errs=["404"])
op("get", "/producteurs/{uuid}/fiche-pdf", "Producteurs", "Fiche d'exploitation en PDF", PROD_ROLES + ["producteur (sa fiche)"],
   params=[UP], opid="fichePdf", ok_content={"application/pdf": {"schema": s(format="binary")}},
   ok_desc="Fichier PDF (en-tête AgriConseil, parcelles, cultures, distributions)", errs=["404"])

# ===== Parcelles
op("get", "/parcelles", "Parcelles", "Lister les parcelles", PROD_ROLES + ["producteur (les siennes)"], opid="listerParcelles",
   params=PAGE + [q("producteur_uuid", s(format="uuid")), rpar("VillageId"), q("culture_id", s("integer")), rpar("CampagneId")],
   ok=env_list(ref("Parcelle")))
op("post", "/parcelles", "Parcelles", "Créer une parcelle (relevé GPS)", ["agent (ses producteurs)"], opid="creerParcelle",
   desc="Créée depuis le **mobile** uniquement. Le serveur recalcule la superficie (projection UTM 32N) ; "
        "si l'écart avec `superficie_mobile_ha` dépasse `parcelle.ecart_superficie_max_pct` (10 %), le message le signale. "
        "Règles 422 : au moins 3 sommets distincts, polygone fermé et non croisé, superficie entre 0,01 et 500 ha.",
   body=ref("ParcelleCreation"), code=201, ok=env_one(ref("Parcelle"), True), errs=["422"])
op("get", "/parcelles/carte", "Parcelles", "GeoJSON des parcelles dans la zone affichée", PROD_ROLES, opid="carteParcelles",
   desc="Réponse en **GeoJSON brut** (pas d'enveloppe `data`), directement lisible par Leaflet et flutter_map. "
        "Au plus 2 000 polygones ; au-delà, zoomer.",
   params=[q("bbox", s(pattern=r"^-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?$", example="11.50,4.14,11.57,4.19"),
             "minLng,minLat,maxLng,maxLat", required=True), q("culture_id", s("integer")), rpar("CampagneId")],
   ok_content={"application/geo+json": {"schema": ref("GeoJsonParcelles")}}, errs=["422"])
op("get", "/parcelles/{uuid}", "Parcelles", "Détail d'une parcelle", PROD_ROLES + ["producteur (les siennes)"], params=[UP],
   opid="voirParcelle", ok=env_one(ref("Parcelle")), errs=["404"])
op("put", "/parcelles/{uuid}", "Parcelles", "Modifier une parcelle", PROD_ROLES, params=[UP], opid="modifierParcelle",
   desc="Le web modifie le nom ; seul le mobile envoie un nouveau `polygone`. `version` obligatoire (409 sinon).",
   body=ref("ParcelleModification"), ok=env_one(ref("Parcelle"), True), errs=["404", "409", "422"])
op("delete", "/parcelles/{uuid}", "Parcelles", "Masquer une parcelle", PROD_ROLES, params=[UP], opid="masquerParcelle",
   code=204, errs=["404"])

# ===== Cultures des parcelles
op("get", "/cultures-parcelles", "Parcelles", "Cultures pratiquées", PROD_ROLES + ["producteur (les siennes)"],
   opid="listerCulturesParcelles", params=PAGE + [q("parcelle_uuid", s(format="uuid")), rpar("CampagneId")],
   ok=env_list(ref("CultureParcelle")))
op("post", "/cultures-parcelles", "Parcelles", "Ajouter une culture sur une parcelle", ["agent (ses producteurs)"],
   opid="creerCultureParcelle", desc="422 si la somme des superficies cultivées dépasse la superficie de la parcelle.",
   body=ref("CultureParcelleSaisie"), code=201, ok=env_one(ref("CultureParcelle"), True), errs=["422"])
op("put", "/cultures-parcelles/{uuid}", "Parcelles", "Modifier une culture pratiquée", ["agent (ses producteurs)"],
   params=[UP], opid="modifierCultureParcelle", body=ref("CultureParcelleSaisie"),
   ok=env_one(ref("CultureParcelle"), True), errs=["404", "409", "422"])
op("delete", "/cultures-parcelles/{uuid}", "Parcelles", "Retirer une culture pratiquée", ["agent (ses producteurs)"],
   params=[UP], opid="masquerCultureParcelle", code=204, errs=["404"])

# ===== Référentiels (CRUD admin, lecture tous)
def referentiel(path, tag, schema, saisie, label, plural, filtres=None, delete=True, opbase=None):
    op("get", path, tag, f"Lister les {plural}", ALL, opid=f"lister{opbase}s", params=filtres or [],
       ok=obj({"data": arr(ref(schema))}))
    op("post", path, tag, f"Créer {label}", ["admin"], opid=f"creer{opbase}", body=ref(saisie), code=201,
       ok=env_one(ref(schema), True), errs=["422"])
    op("put", path + "/{id}", tag, f"Modifier {label}", ["admin"], params=[ID], opid=f"modifier{opbase}",
       body=ref(saisie), ok=env_one(ref(schema), True), errs=["404", "422"])
    if delete:
        op("delete", path + "/{id}", tag, f"Supprimer {label}", ["admin"], params=[ID], opid=f"supprimer{opbase}",
           desc="Refusé (422) si l'élément est déjà utilisé ; le désactiver à la place.", code=204, errs=["404", "422"])
referentiel("/cultures", "Référentiels", "Culture", "CultureSaisie", "une culture", "cultures", opbase="Culture")
referentiel("/campagnes-agricoles", "Référentiels", "CampagneAgricole", "CampagneAgricoleSaisie", "une campagne agricole",
            "campagnes agricoles", delete=False, opbase="CampagneAgricole")
referentiel("/calendrier-cultural", "Référentiels", "CalendrierCultural", "CalendrierCulturalSaisie", "une activité du calendrier",
            "activités du calendrier cultural", filtres=[q("culture_id", s("integer")), q("zone_agroecologique_id", s("integer"))],
            opbase="ActiviteCalendrier")
referentiel("/intrants", "Référentiels", "Intrant", "IntrantSaisie", "un intrant", "intrants",
            filtres=[q("type", en(["engrais", "semence", "phytosanitaire"])), q("actif", s("boolean"))], opbase="Intrant")
referentiel("/maladies", "Référentiels", "Maladie", "MaladieSaisie", "une maladie", "maladies et ravageurs",
            filtres=[q("culture_id", s("integer"))], opbase="Maladie")
op("get", "/dotations", "Référentiels", "Dotations d'intrants par arrondissement", ["admin", "delegue (son arrondissement)", "agent"],
   opid="listerDotations", params=[rpar("ArrondissementId"), rpar("CampagneId")], ok=obj({"data": arr(ref("Dotation"))}))
op("post", "/dotations", "Référentiels", "Allouer une dotation", ["admin"], opid="creerDotation", body=ref("DotationSaisie"),
   code=201, ok=env_one(ref("Dotation"), True), errs=["422"])
op("put", "/dotations/{id}", "Référentiels", "Modifier une dotation", ["admin"], params=[ID], opid="modifierDotation",
   body=ref("DotationSaisie"), ok=env_one(ref("Dotation"), True), errs=["404", "422"])

# ===== Distributions et paiements
op("get", "/distributions", "Distributions et paiements", "Lister les bons d'intrants",
   PROD_ROLES + ["producteur (les siens)"], opid="listerDistributions",
   params=PAGE + [q("statut", ref("StatutDistribution")), q("producteur_uuid", s(format="uuid")), rpar("CampagneId"),
                  q("du", s(format="date")), q("au", s(format="date"))],
   ok=env_list(ref("Distribution")))
op("post", "/distributions", "Distributions et paiements", "Créer un bon d'intrants", ["agent (ses producteurs)"],
   opid="creerDistribution",
   desc="Le serveur fige les prix, calcule `montant_total_fcfa` et `quote_part_fcfa`. Règles 422 : producteur `valide`, "
        "quantité ≤ plafond par hectare × superficie cultivée, dotation restante de l'arrondissement suffisante.",
   body=ref("DistributionSaisie"), code=201, ok=env_one(ref("Distribution"), True), errs=["422"])
op("get", "/distributions/{uuid}", "Distributions et paiements", "Détail d'un bon", PROD_ROLES + ["producteur (les siens)"],
   params=[UP], opid="voirDistribution", ok=env_one(ref("Distribution")), errs=["404"])
op("put", "/distributions/{uuid}", "Distributions et paiements", "Modifier un bon non payé", ["agent (ses producteurs)"],
   params=[UP], opid="modifierDistribution", desc="Seulement au statut `en_attente_paiement`. `version` obligatoire.",
   body=ref("DistributionSaisie"), ok=env_one(ref("Distribution"), True), errs=["404", "409", "422"])
op("delete", "/distributions/{uuid}", "Distributions et paiements", "Annuler un bon non payé",
   ["agent (ses producteurs)", "delegue (son arrondissement)"], params=[UP], opid="annulerDistribution",
   desc="Passe le bon au statut `annulee` (il reste visible). Refusé (422) si un paiement a réussi.", code=204, errs=["404", "422"])
op("post", "/distributions/{uuid}/especes", "Distributions et paiements", "Encaisser la quote-part en espèces",
   ["agent (ses producteurs)"], params=[UP], opid="encaisserEspeces",
   desc="Crée un paiement `especes` au statut `reussi` ; le bon passe à `payee`. Le montant doit égaler `quote_part_fcfa`.",
   body=ref("PaiementEspeces"), code=201, ok=env_one(ref("Paiement"), True), errs=["404", "409", "422"])
op("post", "/distributions/{uuid}/paiements", "Distributions et paiements", "Payer la quote-part par Orange Money",
   ["producteur (ses bons)", "agent (pour le producteur, depuis son téléphone)"], params=[UP], opid="payerOrangeMoney",
   desc="1. L'API crée le paiement chez l'agrégateur (NotchPay, canal `cm.orange`) et renvoie **202** avec le statut `en_attente`.\n"
        "2. Le producteur valide sur son téléphone (#150*50# puis code secret).\n"
        "3. L'agrégateur appelle `POST /webhooks/paiements/notchpay` ; le bon passe à `payee` et un SMS de reçu est envoyé.\n"
        "4. Le client interroge `GET /paiements/{uuid}` toutes les 5 s pendant 2 minutes au plus.\n\n"
        "Un paiement déjà `en_attente` pour ce bon renvoie le même paiement (pas de doublon).",
   body=ref("PaiementOrangeMoney"), code=202, ok=env_one(ref("Paiement"), True), errs=["404", "422", "429"])
op("post", "/distributions/{uuid}/remettre", "Distributions et paiements", "Confirmer la remise des intrants",
   ["agent (ses producteurs)"], params=[UP], opid="remettreDistribution", multipart=True,
   desc="Bon au statut `payee` obligatoire. Photo du bon signé facultative.",
   body=obj({"photo_bon": s(format="binary"), "version": VERSION}, ["version"]),
   ok=env_one(ref("Distribution"), True), errs=["404", "409", "422"])
op("get", "/paiements", "Distributions et paiements", "Lister les paiements", ["admin", "delegue (son arrondissement)", "agent (ses producteurs)"],
   opid="listerPaiements", params=PAGE + [q("statut", ref("StatutPaiement")), q("mode", ref("ModePaiement")),
                                         q("du", s(format="date")), q("au", s(format="date"))],
   ok=env_list(ref("Paiement")))
op("get", "/paiements/{uuid}", "Distributions et paiements", "Statut d'un paiement",
   ["producteur (les siens)", "agent", "delegue", "admin"], params=[UP], opid="voirPaiement",
   desc="Si le paiement est `en_attente` depuis plus de 30 s, l'API interroge l'agrégateur avant de répondre "
        "(rattrapage d'un webhook perdu).", ok=env_one(ref("Paiement")), errs=["404"])

# ===== Signalements
SIG_ROLES = ["admin", "delegue (son arrondissement)", "agent (ses producteurs)", "producteur (les siens)"]
op("get", "/signalements", "Signalements", "Lister les signalements", SIG_ROLES, opid="listerSignalements",
   params=PAGE + [q("statut", ref("StatutSignalement")), q("escalade", s("boolean")), q("culture_id", s("integer")),
                  q("producteur_uuid", s(format="uuid")), rpar("VillageId")],
   ok=env_list(ref("Signalement")))
op("post", "/signalements", "Signalements", "Signaler une maladie (avec photos)", ["producteur", "agent (ses producteurs)"],
   opid="creerSignalement", multipart=True,
   desc="1 à 3 photos JPEG (compressées par le mobile, 2 Mo max chacune). Hors ligne : les données passent par "
        "`/sync/push`, puis les photos par `/sync/fichiers`. Notifie l'agent du producteur.",
   body=obj({"uuid": UUID, "producteur_uuid": dict(UUID, description="Ignoré pour un producteur (sa fiche)"),
             "culture_id": s("integer"), "parcelle_uuid": nul(s(format="uuid")), "description": nul(s(maxLength=500)),
             "latitude": nul(LAT), "longitude": nul(LNG),
             "photos[]": arr(s(format="binary"), minItems=1, maxItems=3)},
            ["uuid", "culture_id", "photos[]"]),
   code=201, ok=env_one(ref("Signalement"), True), errs=["422"])
op("get", "/signalements/{uuid}", "Signalements", "Détail d'un signalement", SIG_ROLES, params=[UP], opid="voirSignalement",
   ok=env_one(ref("Signalement")), errs=["404"])
op("post", "/signalements/{uuid}/prise-en-charge", "Signalements", "Prendre en charge", ["agent (ses producteurs)", "delegue (escaladés)"],
   params=[UP], opid="priseEnChargeSignalement", desc="Statut `nouveau` → `en_cours`.",
   body=obj({"version": VERSION}, ["version"]), ok=env_one(ref("Signalement"), True), errs=["404", "409"])
op("post", "/signalements/{uuid}/diagnostic", "Signalements", "Poser le diagnostic", ["agent (ses producteurs)", "delegue (escaladés)"],
   params=[UP], opid="diagnostiquerSignalement",
   desc="Un seul diagnostic par signalement (422 sinon). Statut → `diagnostique`. SMS au producteur si `envoyer_sms`.",
   body=ref("DiagnosticSaisie"), code=201, ok=env_one(ref("Signalement"), True), errs=["404", "422"])
op("post", "/signalements/{uuid}/clore", "Signalements", "Clore un signalement", ["agent (ses producteurs)", "delegue (son arrondissement)"],
   params=[UP], opid="cloreSignalement", body=obj({"version": VERSION}, ["version"]),
   ok=env_one(ref("Signalement"), True), errs=["404", "409", "422"])

# ===== SMS
op("get", "/campagnes-sms", "SMS", "Lister les campagnes SMS", ["admin", "delegue (son arrondissement)"], opid="listerCampagnesSms",
   params=PAGE + [q("statut", ref("StatutCampagneSms")), q("type", ref("TypeSms"))], ok=env_list(ref("CampagneSms")))
op("post", "/campagnes-sms/apercu", "SMS", "Aperçu : destinataires, segments, coût", ["admin", "delegue (son arrondissement)"],
   opid="apercuCampagneSms", desc="N'enregistre rien.",
   body=obj({"message_fr": s(maxLength=480), "message_en": s(maxLength=480), "criteres": ref("CriteresCiblage")},
            ["message_fr", "message_en", "criteres"]),
   ok=env_one(ref("ApercuCampagne")), errs=["422"])
op("post", "/campagnes-sms", "SMS", "Créer et lancer une campagne", ["admin", "delegue (son arrondissement)"],
   opid="creerCampagneSms",
   desc="**202** : l'envoi se fait en file d'attente (lots de 100). Au-delà de 1 000 destinataires, la campagne d'un délégué "
        "passe à `en_attente_validation`. Un même numéro ne reçoit qu'un SMS par campagne ; les producteurs STOP sont exclus.",
   body=ref("CampagneSmsSaisie"), code=202, ok=env_one(ref("CampagneSms"), True), errs=["422", "429"])
op("get", "/campagnes-sms/{uuid}", "SMS", "Détail et statistiques d'une campagne", ["admin", "delegue (son arrondissement)"],
   params=[UP], opid="voirCampagneSms", ok=env_one(ref("CampagneSms")), errs=["404"])
op("get", "/campagnes-sms/{uuid}/sms", "SMS", "SMS envoyés d'une campagne", ["admin", "delegue (son arrondissement)"],
   params=[UP] + PAGE + [q("statut", ref("StatutSms"))], opid="smsCampagne", ok=env_list(ref("SmsLog")), errs=["404"])
op("post", "/campagnes-sms/{uuid}/valider", "SMS", "Valider ou rejeter une grosse campagne", ["admin"], params=[UP],
   opid="validerCampagneSms", body=obj({"decision": en(["approuver", "rejeter"]), "motif_rejet": nul(s(maxLength=255))}, ["decision"]),
   ok=env_one(ref("CampagneSms"), True), errs=["404", "422"])
op("post", "/campagnes-sms/{uuid}/annuler", "SMS", "Annuler une campagne non terminée", ["admin", "delegue (les siennes)"],
   params=[UP], opid="annulerCampagneSms", ok=env_one(ref("CampagneSms"), True), errs=["404", "422"])
op("post", "/sms/conseil", "SMS", "Envoyer un conseil à ses producteurs", ["agent"], opid="conseilAgent",
   desc="Crée une campagne d'origine `agent`. Plafond `sms.plafond_agent_jour` destinataires par jour → **429** au-delà.",
   body=ref("ConseilAgent"), code=202, ok=env_one(ref("CampagneSms"), True), errs=["422", "429"])
op("get", "/modeles-sms", "SMS", "Modèles de SMS", ["admin", "delegue", "agent"], opid="listerModelesSms",
   params=[q("type", ref("TypeSms")), q("actif", s("boolean"))], ok=obj({"data": arr(ref("ModeleSms"))}))
op("post", "/modeles-sms", "SMS", "Créer un modèle", ["admin"], opid="creerModeleSms", body=ref("ModeleSmsSaisie"),
   code=201, ok=env_one(ref("ModeleSms"), True), errs=["422"])
op("put", "/modeles-sms/{id}", "SMS", "Modifier un modèle", ["admin"], params=[ID], opid="modifierModeleSms",
   body=ref("ModeleSmsSaisie"), ok=env_one(ref("ModeleSms"), True), errs=["404", "422"])
op("delete", "/modeles-sms/{id}", "SMS", "Supprimer un modèle", ["admin"], params=[ID], opid="supprimerModeleSms",
   code=204, errs=["404"])

# ===== Synchronisation
op("post", "/sync/push", "Synchronisation", "Envoyer les modifications faites hors ligne", ["agent", "producteur"],
   opid="syncPush",
   desc="Lots de 100 opérations au plus, dans l'ordre de saisie. Toujours **200** : chaque opération a son propre résultat.\n\n"
        "- `appliquee` : enregistrée (ou déjà reçue : idempotence par `uuid_operation`).\n"
        "- `conflit` + `VERSION_CONFLIT` : la fiche a changé sur le serveur ; `donnee_serveur` permet à l'agent de choisir.\n"
        "- `refusee` + `PRODUCTEUR_REAFFECTE` : le producteur n'est plus à cet agent ; retirer la donnée du téléphone.\n"
        "- `refusee` sans code : erreurs de validation dans `erreurs`.",
   body=ref("SyncPush"), ok=ref("SyncPushReponse"), errs=["422"])
op("post", "/sync/fichiers", "Synchronisation", "Envoyer un fichier après les données", ["agent", "producteur"],
   opid="syncFichiers", multipart=True, desc="Appelée après `/sync/push`, un fichier par appel. Idempotente par `uuid`.",
   body=obj({"entite": en(["photo_signalement", "piece_producteur", "photo_producteur", "photo_bon"]),
             "uuid": dict(UUID, description="uuid du fichier"), "uuid_parent": dict(UUID, description="Signalement, producteur ou distribution"),
             "type_piece": nul(en(["cni_recto", "cni_verso", "carte_membre", "attestation", "autre"])),
             "fichier": s(format="binary")}, ["entite", "uuid", "uuid_parent", "fichier"]),
   code=201, ok=ref("Message"), errs=["404", "422"])
op("get", "/sync/pull", "Synchronisation", "Récupérer les changements depuis le curseur", ["agent", "producteur"],
   opid="syncPull", desc="Sans `since` : chargement initial du périmètre. Paquets de 500 objets ; rappeler tant que `a_suivre` vaut true.",
   params=[q("since", s(example="2027-03-14T09:30:00Z#18342"), "Curseur reçu au dernier pull ou push"),
           q("appareil_uuid", s(format="uuid"), required=True)],
   ok=ref("SyncPullReponse"), errs=["422"])
op("get", "/sync/reference", "Synchronisation", "Données de référence pour le hors ligne", ["agent", "producteur"],
   opid="syncReference", desc="Renvoie 304 si `If-None-Match` correspond à l'ETag courant.",
   params=[{"name": "If-None-Match", "in": "header", "schema": s()}],
   ok=ref("SyncReference"), extra_resp={"304": {"description": "Pas de changement"}})

# ===== Webhooks
op("post", "/webhooks/paiements/{agregateur}", "Webhooks", "Confirmation de paiement (agrégateur)", ["public"], public=True,
   opid="webhookPaiement",
   desc="Hors authentification Sanctum, protégée par signature.\n\n"
        "- **NotchPay** : en-tête `X-Notch-Signature` = HMAC-SHA256 (hex) du corps brut avec la clé de hachage du webhook "
        "(`hsk_test_…` en sandbox). Événements utilisés : `payment.complete`, `payment.failed`, `payment.canceled`, `payment.expired`.\n"
        "- **CinetPay** (solution de repli) : en-tête `x-token` HMAC.\n\n"
        "Traitement idempotent (identifiant d'événement mémorisé). L'API revérifie le statut auprès de l'agrégateur avant de valider "
        "le bon. Répond 200 rapidement ; signature invalide → 401.",
   params=[{"name": "agregateur", "in": "path", "required": True, "schema": ref("Agregateur")},
           {"name": "X-Notch-Signature", "in": "header", "schema": s()}],
   body=obj({"id": s(example="evt_123456789"), "type": s(example="payment.complete"),
             "data": obj({"reference": s(example="trx.a1b2c3d4"), "trxref": s(example="PAY-20271015-8F3K2"),
                          "amount": s("integer", example=22000), "currency": s(example="XAF"), "status": s(example="complete")})}),
   ok=ref("Message"), extra_resp={"401": jresp("Signature invalide", ref("Erreur"))})
op("post", "/webhooks/sms", "Webhooks", "Accusé de réception d'un SMS (fournisseur)", ["public"], public=True, opid="webhookSms",
   desc="Met à jour `sms_logs.statut` (`delivre` ou `echec`) à partir de `fournisseur_message_id`. "
        "Twilio envoie un formulaire (`MessageSid`, `MessageStatus`) signé par `X-Twilio-Signature`.",
   body=obj({"MessageSid": s(example="SM2c7f0b1e"), "MessageStatus": en(["queued", "sent", "delivered", "undelivered", "failed"]),
             "ErrorCode": nul(s())}),
   ok=ref("Message"), extra_resp={"401": jresp("Signature invalide", ref("Erreur"))})
paths["/webhooks/sms"]["post"]["requestBody"]["content"] = {
    "application/x-www-form-urlencoded": paths["/webhooks/sms"]["post"]["requestBody"]["content"]["application/json"]}

# ===== Tableau de bord, journal, appareils, notifications, paramètres
op("get", "/dashboard/stats", "Tableau de bord", "Statistiques du périmètre", ["admin", "delegue (son arrondissement)", "agent (ses producteurs)"],
   opid="statistiques", params=[rpar("CampagneId"), rpar("ArrondissementId"), q("du", s(format="date")), q("au", s(format="date"))],
   ok=ref("Statistiques"))
op("get", "/dashboard/export", "Tableau de bord", "Export Excel", ["admin", "delegue (son arrondissement)", "agent (ses producteurs)"],
   opid="exportExcel", desc="Écrit une ligne `export` dans le journal.",
   params=[q("type", en(["producteurs", "parcelles", "distributions", "paiements", "signalements"]), required=True),
           rpar("CampagneId"), rpar("ArrondissementId")],
   ok_content={"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet": {"schema": s(format="binary")}},
   ok_desc="Fichier .xlsx", errs=["422"])
op("get", "/journal", "Administration", "Journal d'activité", ["admin"], opid="journal",
   params=PAGE + [q("user_uuid", s(format="uuid")), q("action", ref("TypeAction")), q("sujet_type", s()),
                  q("du", s(format="date")), q("au", s(format="date"))],
   ok=env_list(ref("JournalActivite")))
op("get", "/appareils", "Administration", "Appareils et sessions", ["admin", "delegue (ses agents)"], opid="listerAppareils",
   params=PAGE + [q("user_uuid", s(format="uuid")), q("revoques", s("boolean", default=False))], ok=env_list(ref("Appareil")))
op("delete", "/appareils/{uuid}", "Administration", "Révoquer un appareil (téléphone perdu)", ["admin", "delegue (ses agents)"],
   params=[UP], opid="revoquerAppareil",
   desc="Supprime le jeton Sanctum. L'appareil reçoit ensuite 401 `SESSION_REVOQUEE` et doit effacer sa base locale.",
   code=204, errs=["404"])
op("post", "/appareils/fcm-token", "Administration", "Enregistrer le jeton de notification push", ALL, opid="fcmToken",
   body=obj({"appareil_uuid": UUID, "fcm_token": s(maxLength=255)}, ["appareil_uuid", "fcm_token"]), code=204, errs=["422"])
op("get", "/notifications", "Notifications", "Mes notifications", ALL, opid="listerNotifications",
   params=PAGE + [q("non_lues", s("boolean"))], ok=env_list(ref("Notification")))
op("post", "/notifications/{uuid}/lu", "Notifications", "Marquer comme lue", ALL, params=[UP], opid="marquerLue",
   code=204, errs=["404"])
op("post", "/notifications/tout-lu", "Notifications", "Tout marquer comme lu", ALL, opid="toutLu", code=204)
op("get", "/parametres", "Administration", "Paramètres système", ["admin"], opid="listerParametres",
   ok=obj({"data": arr(ref("Parametre"))}))
op("put", "/parametres", "Administration", "Modifier des paramètres", ["admin"], opid="modifierParametres",
   body=obj({"valeurs": s("object", additionalProperties=s(),
                          example={"escalade.delai_heures": "48", "sms.plafond_agent_jour": "200", "sms.seuil_validation": "1000"})},
            ["valeurs"]),
   ok=obj({"data": arr(ref("Parametre")), "message": s()}), errs=["422"])

# CSRF Sanctum (hors /api/v1)
paths["/sanctum/csrf-cookie"] = {"get": {
    "tags": ["Authentification"], "summary": "Cookie CSRF (web uniquement, avant /auth/login)", "operationId": "csrfCookie",
    "servers": [{"url": "http://localhost:8081", "description": "Racine Laravel (hors /api/v1)"}],
    "description": "Pose le cookie `XSRF-TOKEN`. Axios le renvoie automatiquement dans `X-XSRF-TOKEN` (`withCredentials: true`).",
    "security": [], "x-roles": ["public"], "responses": {"204": {"description": "Cookie posé"}}}}

# ---------------------------------------------------------------- document
TAGS = [
    ("Système", "Route de test"), ("Authentification", "Connexion par mot de passe ou code SMS, profil"),
    ("Utilisateurs", "Gestion de tous les comptes (administrateur)"), ("Agents", "Agents d'un arrondissement et leur secteur"),
    ("Territoire", "Zones, régions, arrondissements, villages, organisations"),
    ("Producteurs", "Fiches, affectations, pièces, fiche PDF"), ("Parcelles", "Contours GPS, carte, cultures pratiquées"),
    ("Référentiels", "Cultures, campagnes, calendrier cultural, intrants, maladies, dotations"),
    ("Distributions et paiements", "Bons d'intrants, espèces, Orange Money"),
    ("Signalements", "Maladies signalées, diagnostic, escalade 48 h"), ("SMS", "Campagnes, conseils, modèles"),
    ("Synchronisation", "Mode hors ligne du mobile"), ("Webhooks", "Appels entrants signés (agrégateur de paiement, fournisseur SMS)"),
    ("Tableau de bord", "Statistiques et exports"), ("Notifications", "Notifications reçues"),
    ("Administration", "Journal, appareils, paramètres"),
]
doc = {
    "openapi": "3.0.3",
    "info": {
        "title": "AgriConseil API",
        "version": "1.0.0",
        "description": (
            "Contrat d'API entre le backend **Laravel** et les clients **web React** et **mobile Flutter** "
            "(tâche 8 de la phase de démarrage). Toute évolution est d'abord écrite ici, puis codée.\n\n"
            "## Règles communes (référentiel commun)\n"
            "- Préfixe `/api/v1`, JSON en **snake_case**, dates ISO 8601 UTC, montants en entiers FCFA, superficies en hectares (4 décimales), "
            "GeoJSON en `[longitude, latitude]`.\n"
            "- Réponse réussie : `{ data, meta?, links?, message? }` ; listes paginées par 20.\n"
            "- Erreurs au format Laravel : `message` (+ `errors` pour 422, + `code` pour 409 et 401 révoqué).\n"
            "- Langue des messages : en-tête `Accept-Language: fr|en`.\n"
            "- Objets créés hors ligne identifiés par un **uuid** généré par le client ; référentiels par `id`.\n"
            "- Objets modifiables à la fois sur le web et sur le mobile : champ `version`, **409** si la version ne correspond plus.\n\n"
            "## Authentification (Laravel Sanctum)\n"
            "- **Web** : cookie de session SPA (`GET /sanctum/csrf-cookie`, puis `POST /auth/login`).\n"
            "- **Mobile** : jeton Bearer, un par appareil (`Authorization: Bearer <token>`).\n\n"
            "## Rôles\n"
            "Chaque route indique ses rôles (champ `x-roles`). Le périmètre est appliqué par les Policies : le délégué voit son arrondissement, "
            "l'agent ses producteurs affectés, le producteur sa propre fiche. Hors périmètre → 404 (on ne révèle pas l'existence)."),
        "contact": {"name": "Équipe AgriConseil", "url": "https://github.com/Zut17/AgriConseil"},
    },
    "servers": [
        {"url": "http://localhost:8081/api/v1", "description": "Développement (web, émulateur iOS)"},
        {"url": "http://10.0.2.2:8081/api/v1", "description": "Émulateur Android"},
        {"url": "http://{ip}:8000/api/v1", "description": "Téléphone réel sur le même Wi-Fi",
         "variables": {"ip": {"default": "192.168.1.10"}}},
    ],
    "security": [{"jetonMobile": []}, {"cookieWeb": []}],
    "tags": [{"name": n, "description": d} for n, d in TAGS],
    "paths": paths,
    "components": {
        "securitySchemes": {
            "jetonMobile": {"type": "http", "scheme": "bearer", "description": "Jeton Sanctum par appareil (mobile)"},
            "cookieWeb": {"type": "apiKey", "in": "cookie", "name": "agriconseil_session",
                          "description": "Session Sanctum SPA (web) ; requêtes d'écriture avec l'en-tête X-XSRF-TOKEN"},
        },
        "parameters": parameters, "responses": responses, "schemas": schemas,
    },
}

def fix_refs(x):
    """OAS 3.0 : pas de frère à côté de $ref → allOf."""
    if isinstance(x, dict):
        if "$ref" in x and len(x) > 1:
            r = x.pop("$ref"); ex = x.pop("example", None)
            tgt = schemas.get(r.rsplit("/", 1)[-1], {})
            x = {"allOf": [{"$ref": r}], **x}
            if x.get("nullable") and "type" in tgt: x["type"] = tgt["type"]
            if ex is not None: x["x-exemple"] = ex
        return {k: fix_refs(v) for k, v in x.items()}
    if isinstance(x, list): return [fix_refs(v) for v in x]
    return x
doc = fix_refs(doc)

class D(yaml.SafeDumper):
    def ignore_aliases(self, data): return True
def str_presenter(dumper, data):
    if "\n" in data: return dumper.represent_scalar("tag:yaml.org,2002:str", data, style="|")
    return dumper.represent_scalar("tag:yaml.org,2002:str", data)
D.add_representer(str, str_presenter)

out = sys.argv[1] if len(sys.argv) > 1 else "openapi.yaml"
with open(out, "w", encoding="utf-8") as f:
    f.write("# AgriConseil — contrat d'API (tâche 8). Généré par build_openapi.py ; modifier le générateur puis régénérer.\n")
    yaml.dump(doc, f, Dumper=D, allow_unicode=True, sort_keys=False, width=120)
n = sum(len(v) for v in paths.values())
print(f"{out}: {len(paths)} chemins, {n} opérations, {len(schemas)} schémas")
