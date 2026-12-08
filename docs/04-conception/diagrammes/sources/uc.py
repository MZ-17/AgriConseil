import subprocess, os, textwrap
H=os.path.dirname(os.path.abspath(__file__))
ACT=os.path.join(H,"actor.png")
HEAD='''digraph G {
 graph [rankdir=LR, fontname="DejaVu Sans", fontsize=13, nodesep=0.22, ranksep=%s, pad=0.3, bgcolor=white, newrank=true, splines=%s];
 node  [fontname="DejaVu Sans", fontsize=12];
 edge  [fontname="DejaVu Sans", fontsize=10, color="#455A64", arrowhead=none];
'''
def actor(i,label):
    return f' {i} [shape=none, image="{ACT}", label="{label}", labelloc=b, imagepos=tc, height=1.05, width=2.2, fixedsize=true, fontsize=12];\n'
def uc(i,label):
    return f' {i} [shape=ellipse, style=filled, fillcolor="#EAF5EC", color="#2E7D32", label="{label}", margin="0.12,0.04"];\n'
def ext(i,label):
    return f' {i} [shape=box, style="filled,dashed", fillcolor="#ECEFF1", color="#607D8B", label="«système»\\n{label}"];\n'
def inc(a,b,kind):
    if kind=="extend":
        return f' {b} -> {a} [dir=back, arrowtail=vee, style=dashed, label="«{kind}»", fontcolor="#455A64"];\n'
    return f' {a} -> {b} [style=dashed, arrowhead=vee, label="«{kind}»", fontcolor="#455A64"];\n'
def render(name,body,ranksep="1.1",splines="true"):
    src=HEAD%(ranksep,splines)+body+"}\n"
    open(os.path.join(H,f"{name}.dot"),"w").write(src)
    subprocess.run(["dot","-Tpng","-Gdpi=160",os.path.join(H,f"{name}.dot"),"-o",os.path.join(H,f"../png/{name}.png")],check=True)

# ---------- Global ----------
b=actor("PRO","Producteur")+actor("AGT","Agent de vulgarisation\\n(mobile + web)")+actor("DEL","Délégué\\nd'arrondissement")+actor("ADM","Administrateur")
b+=' subgraph cluster_sys { label="Système AgriConseil"; style=rounded; color="#9E9E9E"; fontsize=14;\n'
ucs=[("UA","S'authentifier"),("U1","F1 Recenser et gérer\\nses producteurs"),("U2","F2 Relever une\\nparcelle au GPS (mobile)"),("U6","F6 Synchroniser\\nles données"),
     ("U7","F7 Distribuer des intrants\\net payer (Orange Money)"),("U5","F5 Signaler / diagnostiquer\\nune maladie"),("U3","F3 Consulter / gérer\\nle calendrier cultural"),
     ("U8","F8 Générer la\\nfiche PDF"),("U4","F4 Envoyer des\\nSMS"),("U9","F9 Consulter la carte\\ndes exploitations"),("U10","F10 Tableau de bord\\net export Excel"),
     ("UR","Gérer les agents et\\nréaffecter les producteurs"),("UG","Gérer comptes, référentiels\\net paramètres")]
for i,l in ucs: b+=uc(i,l)
b+=' }\n'
b+=ext("GW","Fournisseur SMS")+ext("MM","Agrégateur\\n(Orange Money)")
b+=' {rank=min; PRO; AGT;}\n {rank=max; DEL; ADM; GW; MM;}\n'
for a,lst in {"AGT":["UA","U1","U2","U6","U7","U5","U3","U8","U4","U9"],"PRO":["UA","U7","U5","U3"]}.items():
    for u in lst: b+=f' {a} -> {u} [tailport=e, headport=w];\n'
for a,lst in {"DEL":["UA","U1","U5","U3","U8","U4","U9","U10","UR"],"ADM":["UA","U3","U4","U9","U10","UR","UG"]}.items():
    for u in lst: b+=f' {u} -> {a} [tailport=e, headport=w];\n'
b+=' U4 -> GW;\n U7 -> MM;\n'
render("UC0_global",b,ranksep="1.6")

def per_actor(name,act_id,act_label,items,rels,exts=(),ext_links=(),title=""):
    b=actor(act_id,act_label)
    b+=f' subgraph cluster_sys {{ label="{title}"; style=rounded; color="#9E9E9E"; fontsize=14;\n'
    for i,l in items: b+=uc(i,l)
    b+=' }\n'
    for i,l in exts: b+=ext(i,l)
    direct=[i for i,_ in items if not any(r[0]==i and r[2]=="extend" for r in rels) and not any(r[1]==i and r[2]=="include" for r in rels)]
    for i in direct: b+=f' {act_id} -> {i} [tailport=e, headport=w];\n'
    for a,c,k in rels: b+=inc(a,c,k)
    for u,e in ext_links: b+=f' {u} -> {e};\n'
    if exts: b+=' {rank=max; '+"; ".join(i for i,_ in exts)+';}\n'
    render(name,b,ranksep="0.9")

per_actor("UC1_producteur","PRO","Producteur",
 [("a","Se connecter par\\ncode SMS (US-39)"),("b","Recevoir conseils et\\nalertes par SMS (US-14, US-19)"),("c","Se désinscrire\\ndes SMS (US-06)"),
  ("d","Consulter le calendrier\\nde ses cultures (US-13)"),("e","Signaler une maladie\\npar photo (US-21)"),("k","Prendre / joindre\\nune photo"),("f","Suivre son signalement\\net lire le diagnostic"),
  ("g","Consulter ses parcelles\\net intrants reçus"),("h","Payer sa quote-part par\\nOrange Money (US-31)"),("i","Recevoir une\\nnotification push (US-20)")],
 [("e","k","include"),("f","e","extend")],
 exts=[("GW","Fournisseur SMS"),("MM","Agrégateur\\n(Orange Money)"),("FCM","Firebase Cloud\\nMessaging")],
 ext_links=[("b","GW"),("a","GW"),("h","MM"),("i","FCM")],title="AgriConseil — Producteur (SMS + app Flutter)")

per_actor("UC2_agent","AGT","Agent de vulgarisation",
 [("a","Se connecter (US-39)"),("p","Précharger sa zone\\n[mobile] (US-28)"),("r","Recenser un producteur\\n(US-01)"),("dup","Détecter les doublons\\n(US-04)"),("r2","Joindre des pièces\\n(US-02)"),
  ("r3","Rechercher / modifier / masquer\\nses producteurs (US-03)"),("hist","Consulter l'historique\\ndes affectations"),("g","Relever une parcelle\\nau GPS [mobile] (US-07)"),("s","Calculer la superficie\\n(US-08)"),
  ("carte","Voir la carte de\\nses parcelles (US-35)"),("c","Déclarer une culture\\nsur une parcelle"),
  ("di","Enregistrer une distribution\\nd'intrants (US-30)"),("pl","Contrôler le plafond\\n(RG-15)"),("es","Encaisser en espèces et\\nconfirmer la remise (US-32)"),
  ("sig","Saisir un signalement pour\\nun producteur (US-21)"),("dg","Diagnostiquer un\\nsignalement (US-22)"),("sms","Envoyer un conseil SMS\\nà ses producteurs (US-41)"),
  ("pdf","Générer la fiche\\nPDF (US-34)"),("sy","Synchroniser et résoudre\\nles conflits [mobile] (US-26, US-27)")],
 [("r","dup","include"),("r2","r","extend"),("g","s","include"),("di","pl","include")],
 exts=[("GW","Fournisseur SMS")],ext_links=[("sms","GW")],
 title="AgriConseil — Agent (Flutter sur le terrain, web au bureau ; [mobile] = mobile seulement)")

per_actor("UC3_delegue","DEL","Délégué\\nd'arrondissement",
 [("a","Se connecter (US-39)"),("ag","Gérer les agents de son\\narrondissement (US-40)"),("vil","Attribuer les villages\\nd'un agent"),("rev","Révoquer l'appareil\\nd'un agent"),
  ("na","Consulter les producteurs\\nnon assignés (US-05)"),("ra","Réaffecter un producteur\\n(US-05)"),("v","Valider / rejeter une\\nfiche producteur (US-05)"),
  ("cs","Créer une campagne\\nSMS ciblée (US-15)"),("est","Prévisualiser destinataires\\net coût"),("met","Valider une alerte\\nmétéo (US-18)"),
  ("sig","Superviser signalements\\net escalades (US-23)"),("phy","Lancer une campagne\\nphytosanitaire (US-23)"),("dist","Suivre distributions\\net dotations (US-33)"),
  ("map","Consulter la carte\\n(US-35, US-36)"),("tb","Consulter le tableau\\nde bord (US-37)"),("xl","Exporter en Excel\\n(US-38)"),("pdf","Générer une fiche\\nPDF (US-34)")],
 [("cs","est","include"),("phy","sig","extend"),("xl","tb","extend"),("vil","ag","extend"),("rev","ag","extend"),("ra","na","extend")],
 exts=[("GW","Fournisseur SMS")],ext_links=[("cs","GW")],title="AgriConseil — Délégué d'arrondissement (web React)")

per_actor("UC4_admin","ADM","Administrateur",
 [("a","Se connecter (US-39)"),("u","Gérer tous les comptes\\n(délégués, agents) (US-40)"),("rv","Révoquer un appareil"),("ref","Gérer zones, territoire,\\ncultures, campagnes (US-11)"),
  ("cal","Gérer le calendrier\\ncultural (US-12)"),("mod","Gérer les modèles\\nde SMS"),("mal","Gérer le catalogue\\ndes maladies (US-24)"),("int","Gérer intrants, plafonds\\net dotations (US-29)"),
  ("vs","Valider / rejeter une\\ngrosse campagne SMS (US-16)"),("cs","Créer une campagne\\nnationale (US-15)"),("par","Gérer les paramètres\\n(48 h, plafonds SMS)"),
  ("aud","Consulter le journal\\nd'activité (US-40)"),("map","Consulter carte et tableau\\nde bord (US-35, US-37)"),("xl","Exporter en Excel\\n(US-38)")],
 [("rv","u","extend"),("xl","map","extend")],
 exts=[("GW","Fournisseur SMS")],ext_links=[("cs","GW")],title="AgriConseil — Administrateur (web React)")
