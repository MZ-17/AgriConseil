"""MCD Merise V3 (Graphviz). Usage : python3 mcd.py  → ../png et ../svg"""
import subprocess, os
H=os.path.dirname(os.path.abspath(__file__))
E={
 "ZONE_AGROECOLOGIQUE":("id_zone",["code","nom_fr","nom_en"]),
 "REGION":("id_region",["code","nom"]),
 "DEPARTEMENT":("id_departement",["nom"]),
 "ARRONDISSEMENT":("id_arrondissement",["code","nom","latitude","longitude"]),
 "VILLAGE":("id_village",["nom","latitude","longitude"]),
 "UTILISATEUR":("id_utilisateur",["uuid","nom","prenom","telephone","email","mot_de_passe","role","langue","actif"]),
 "APPAREIL":("id_appareil",["uuid","nom","plateforme","fcm_token","derniere_synchro","revoque_at"]),
 "ORGANISATION":("id_organisation",["nom","type","telephone"]),
 "PRODUCTEUR":("id_producteur",["uuid","code_producteur","nom","prenom","sexe","annee_naissance","telephone","langue","point_repere","latitude","longitude","photo","consentement_at","sms_actif","statut","version"]),
 "AFFECTATION":("id_affectation",["date_debut","date_fin","motif"]),
 "PIECE_PRODUCTEUR":("id_piece",["type","fichier"]),
 "PARCELLE":("id_parcelle",["uuid","nom","polygone_geojson","nb_sommets","superficie_ha","superficie_mobile_ha","precision_m","mode_releve","releve_le","version"]),
 "CULTURE":("id_culture",["code","nom_fr","nom_en","type","rendement_ref_t_ha"]),
 "CAMPAGNE_AGRICOLE":("id_campagne",["libelle","annee","saison","date_debut","date_fin"]),
 "CULTURE_PARCELLE":("id_culture_parcelle",["superficie_cultivee_ha","date_semis","variete","rendement_observe","statut"]),
 "CALENDRIER_CULTURAL":("id_calendrier",["type_activite","titre_fr","titre_en","conseil_fr","conseil_en","sms_fr","sms_en","jours_apres_semis","mois_debut","duree_jours"]),
 "MODELE_SMS":("id_modele",["code","type","contenu_fr","contenu_en","actif"]),
 "CAMPAGNE_SMS":("id_campagne_sms",["type","origine","titre","message_fr","message_en","criteres","statut","planifiee_pour","nb_destinataires","cout_estime"]),
 "SMS_LOG":("id_sms",["telephone","contenu","nb_segments","statut","fournisseur_message_id","tentatives","envoye_at","delivre_at"]),
 "MALADIE":("id_maladie",["nom_fr","nom_en","type","symptomes","traitement"]),
 "SIGNALEMENT_MALADIE":("id_signalement",["uuid","code_suivi","description","latitude","longitude","statut","escalade_at"]),
 "PHOTO":("id_photo",["fichier"]),
 "DIAGNOSTIC":("id_diagnostic",["gravite","autre_maladie","recommandation","diagnostique_at"]),
 "INTRANT":("id_intrant",["code","nom_fr","nom_en","type","unite","prix_unitaire","prix_subventionne","plafond_par_ha"]),
 "DISTRIBUTION":("id_distribution",["uuid","numero","montant_total","quote_part","statut","remise_at","version"]),
 "PAIEMENT":("id_paiement",["mode","agregateur","telephone_payeur","montant","reference_interne","reference_agregateur","numero_recu","statut","confirme_at"]),
 "OPERATION_SYNC":("id_operation",["uuid_operation","entite","uuid_entite","action","payload","statut","code_erreur","recu_at"]),
 "JOURNAL_ACTIVITE":("id_journal",["action","sujet","details","ip","latitude","longitude","date"]),
}
def ent(name,ref=False):
    idf,attrs=E[name]
    if ref:
        rows=f'<TR><TD BGCOLOR="#ECEFF1"><B>{name}</B></TD></TR><TR><TD ALIGN="LEFT"><U>{idf}</U></TD></TR>'
        return f' {name} [label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="4" COLOR="#90A4AE">{rows}</TABLE>>, shape=plain];\n'
    a='<BR ALIGN="LEFT"/>'.join(attrs)+'<BR ALIGN="LEFT"/>'
    rows=f'<TR><TD BGCOLOR="#C8E6C9"><B>{name}</B></TD></TR><TR><TD ALIGN="LEFT"><U>{idf}</U><BR ALIGN="LEFT"/>{a}</TD></TR>'
    return f' {name} [label=<<TABLE BORDER="1" CELLBORDER="0" CELLSPACING="0" CELLPADDING="4" COLOR="#2E7D32">{rows}</TABLE>>, shape=plain];\n'
n=[0]
def assoc(nom,links,attrs=()):
    n[0]+=1; i=f"A{n[0]}"
    lab=nom if not attrs else nom+"\\n"+"\\n".join(attrs)
    s=f' {i} [shape=ellipse, style=filled, fillcolor="#FFF8E1", color="#F9A825", label="{lab}", fontsize=11];\n'
    for k,(e,c) in enumerate(links):
        if k==0: s+=f' {e} -> {i} [taillabel="{c}", labeldistance=1.8, labelangle=30, fontsize=10, fontcolor="#B71C1C"];\n'
        else: s+=f' {i} -> {e} [headlabel="{c}", labeldistance=1.8, labelangle=-30, fontsize=10, fontcolor="#B71C1C"];\n'
    return s
def render(name,ents,refs,body):
    src='digraph G {\n graph [rankdir=TB, fontname="DejaVu Sans", nodesep=0.35, ranksep=0.55, pad=0.3, splines=true];\n node [fontname="DejaVu Sans", fontsize=11];\n edge [fontname="DejaVu Sans", color="#455A64", arrowhead=none];\n'
    for e in ents: src+=ent(e)
    for e in refs: src+=ent(e,True)
    src+=body+"}\n"
    open(os.path.join(H,name+".dot"),"w").write(src)
    for fmt in ("png","svg"):
        subprocess.run(["dot",f"-T{fmt}"]+(["-Gdpi=150"] if fmt=="png" else [])+[os.path.join(H,name+".dot"),"-o",os.path.join(H,f"../{fmt}/{name}.{fmt}")],check=True)

b=""
b+=assoc("COMPRENDRE",[("REGION","1,n"),("DEPARTEMENT","1,1")])
b+=assoc("DIVISER",[("DEPARTEMENT","1,n"),("ARRONDISSEMENT","1,1")])
b+=assoc("SITUER",[("ARRONDISSEMENT","1,n"),("VILLAGE","1,1")])
b+=assoc("RATTACHER",[("ZONE_AGROECOLOGIQUE","1,n"),("ARRONDISSEMENT","1,1")])
b+=assoc("RATTACHER_COMPTE",[("ARRONDISSEMENT","0,n"),("UTILISATEUR","0,1")])
b+=assoc("CREER_COMPTE",[("UTILISATEUR","0,n"),("UTILISATEUR","0,1")])
b+=assoc("COUVRIR",[("UTILISATEUR","0,n"),("VILLAGE","0,n")])
b+=assoc("POSSEDER",[("UTILISATEUR","0,n"),("APPAREIL","1,1")])
b+=assoc("SIEGER",[("VILLAGE","0,n"),("ORGANISATION","1,1")])
b+=assoc("HABITER",[("VILLAGE","0,n"),("PRODUCTEUR","1,1")])
b+=assoc("SUIVRE",[("UTILISATEUR","0,n"),("PRODUCTEUR","0,1")])
b+=assoc("CONCERNER",[("PRODUCTEUR","1,n"),("AFFECTATION","1,1")])
b+=assoc("ASSIGNER",[("UTILISATEUR","0,n"),("AFFECTATION","1,1")])
b+=assoc("ADHERER",[("ORGANISATION","0,n"),("PRODUCTEUR","0,1")])
b+=assoc("DISPOSER_COMPTE",[("UTILISATEUR","0,1"),("PRODUCTEUR","0,1")])
b+=assoc("JOINDRE",[("PRODUCTEUR","0,n"),("PIECE_PRODUCTEUR","1,1")])
b+=assoc("EXPLOITER",[("PRODUCTEUR","0,n"),("PARCELLE","1,1")])
b+=assoc("RELEVER",[("UTILISATEUR","0,n"),("PARCELLE","0,1")])
b+=assoc("PORTER",[("PARCELLE","0,n"),("CULTURE_PARCELLE","1,1")])
b+=assoc("PRATIQUER",[("CULTURE","0,n"),("CULTURE_PARCELLE","1,1")])
b+=assoc("DATER",[("CAMPAGNE_AGRICOLE","0,n"),("CULTURE_PARCELLE","1,1")])
render("MCD1_territoire_producteurs",["REGION","DEPARTEMENT","ARRONDISSEMENT","VILLAGE","ZONE_AGROECOLOGIQUE","UTILISATEUR","APPAREIL","ORGANISATION","PRODUCTEUR","AFFECTATION","PIECE_PRODUCTEUR","PARCELLE","CULTURE","CAMPAGNE_AGRICOLE","CULTURE_PARCELLE"],[],b)

n[0]=100; b=""
b+=assoc("PLANIFIER_POUR",[("CULTURE","0,n"),("CALENDRIER_CULTURAL","1,1")])
b+=assoc("PLANIFIER_DANS",[("ZONE_AGROECOLOGIQUE","0,n"),("CALENDRIER_CULTURAL","1,1")])
b+=assoc("UTILISER",[("MODELE_SMS","0,n"),("CAMPAGNE_SMS","0,1")])
b+=assoc("CREER",[("UTILISATEUR","0,n"),("CAMPAGNE_SMS","0,1")])
b+=assoc("VALIDER",[("UTILISATEUR","0,n"),("CAMPAGNE_SMS","0,1")])
b+=assoc("CIBLER",[("ARRONDISSEMENT","0,n"),("CAMPAGNE_SMS","0,1")])
b+=assoc("COMPOSER",[("CAMPAGNE_SMS","0,n"),("SMS_LOG","0,1")])
b+=assoc("RECEVOIR",[("PRODUCTEUR","0,n"),("SMS_LOG","0,1")])
b+=assoc("DECLENCHER",[("CALENDRIER_CULTURAL","0,n"),("SMS_LOG","0,1")])
b+=assoc("VISER",[("CULTURE_PARCELLE","0,n"),("SMS_LOG","0,1")])
b+=assoc("AFFECTER_CULTURE",[("CULTURE","0,n"),("MALADIE","1,1")])
b+=assoc("SIGNALER",[("PRODUCTEUR","0,n"),("SIGNALEMENT_MALADIE","1,1")])
b+=assoc("LOCALISER",[("PARCELLE","0,n"),("SIGNALEMENT_MALADIE","0,1")])
b+=assoc("PORTER_SUR",[("CULTURE","0,n"),("SIGNALEMENT_MALADIE","1,1")])
b+=assoc("SAISIR",[("UTILISATEUR","0,n"),("SIGNALEMENT_MALADIE","1,1")])
b+=assoc("ILLUSTRER",[("SIGNALEMENT_MALADIE","1,n"),("PHOTO","1,1")])
b+=assoc("DIAGNOSTIQUER",[("SIGNALEMENT_MALADIE","0,1"),("DIAGNOSTIC","1,1")])
b+=assoc("POSER",[("UTILISATEUR","0,n"),("DIAGNOSTIC","1,1")])
b+=assoc("IDENTIFIER",[("MALADIE","0,n"),("DIAGNOSTIC","0,1")])
render("MCD2_conseil_sms_signalements",["CALENDRIER_CULTURAL","MODELE_SMS","CAMPAGNE_SMS","SMS_LOG","MALADIE","SIGNALEMENT_MALADIE","PHOTO","DIAGNOSTIC"],["CULTURE","ZONE_AGROECOLOGIQUE","UTILISATEUR","ARRONDISSEMENT","PRODUCTEUR","CULTURE_PARCELLE","PARCELLE"],b)

n[0]=200; b=""
b+=assoc("DOTER",[("ARRONDISSEMENT","0,n"),("CAMPAGNE_AGRICOLE","0,n"),("INTRANT","0,n")],["quantite_allouee"])
b+=assoc("BENEFICIER",[("PRODUCTEUR","0,n"),("DISTRIBUTION","1,1")])
b+=assoc("ENREGISTRER",[("UTILISATEUR","0,n"),("DISTRIBUTION","1,1")])
b+=assoc("RELEVER_DE",[("CAMPAGNE_AGRICOLE","0,n"),("DISTRIBUTION","1,1")])
b+=assoc("CONTENIR\\n(DISTRIBUTION_INTRANT)",[("DISTRIBUTION","1,n"),("INTRANT","0,n")],["quantite","prix_unitaire","prix_subventionne"])
b+=assoc("REGLER",[("DISTRIBUTION","0,n"),("PAIEMENT","1,1")])
b+=assoc("ENCAISSER",[("UTILISATEUR","0,n"),("PAIEMENT","0,1")])
b+=assoc("ENVOYER",[("APPAREIL","0,n"),("OPERATION_SYNC","1,1")])
b+=assoc("TRACER",[("UTILISATEUR","0,n"),("JOURNAL_ACTIVITE","0,1")])
render("MCD3_intrants_paiements_sync",["INTRANT","DISTRIBUTION","PAIEMENT","OPERATION_SYNC","JOURNAL_ACTIVITE"],["ARRONDISSEMENT","CAMPAGNE_AGRICOLE","PRODUCTEUR","UTILISATEUR","APPAREIL"],b)
print("MCD ok")
