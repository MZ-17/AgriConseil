"""Lit ../../base-de-donnees/agriconseil_schema.sql et génère : MLD*.mmd, ../../base-de-donnees/mld_textuel.md, ../../base-de-donnees/agriconseil.dbml"""
import re, os
H=os.path.dirname(os.path.abspath(__file__))
sql=open(os.path.join(H,"../../base-de-donnees/agriconseil_schema.sql")).read()
tables={}; comments={}
for m in re.finditer(r"CREATE TABLE (\w+) \(([^\n]*)\n(.*?)\n\) ENGINE",sql,re.S):
    name,head,body=m.group(1),m.group(2),m.group(3)
    c=re.search(r"--\s*(.*)",head); comments[name]=c.group(1).strip() if c else ""
    cols=[];fks=[];pk=set();uq=set();uqk=[]
    for line in body.split("\n"):
        raw=line.strip()
        note=re.search(r"--\s*(.*)$",raw); note=note.group(1).strip() if note else ""
        l=re.sub(r"--.*","",raw).strip().rstrip(",")
        if not l: continue
        if l.startswith("CONSTRAINT"):
            f=re.search(r"FOREIGN KEY \((\w+)\)\s+REFERENCES\s+(\w+)",l); fks.append((f.group(1),f.group(2))); continue
        if l.startswith("PRIMARY KEY"):
            pk|=set(x.strip() for x in re.search(r"\((.*)\)",l).group(1).split(",")); continue
        if l.startswith("UNIQUE KEY"):
            uqk.append([x.strip() for x in re.search(r"\((.*)\)",l).group(1).split(",")]); continue
        if l.startswith("KEY"): continue
        for part in l.split(", "):
            mm=re.match(r"(\w+)\s+([A-Z]+(?:\([^)]*\))?)",part.strip())
            if not mm: continue
            c,t=mm.group(1),mm.group(2)
            if c in("created_at","updated_at","remember_token"): continue
            null="NOT NULL" not in part and "PRIMARY KEY" not in part
            if "PRIMARY KEY" in part: pk.add(c)
            if " UNIQUE" in part: uq.add(c)
            cols.append((c,t,null,note if len(l.split(", "))==1 else ""))
    tables[name]=(cols,fks,pk,uq,uqk)

# ---------- DBML ----------
out=["// AgriConseil — schéma V3 (généré depuis agriconseil_schema.sql)","// À coller sur https://dbdiagram.io pour l'éditer visuellement",""]
for n,(cols,fks,pk,uq,uqk) in tables.items():
    out.append(f"Table {n} {{")
    for c,t,null,note in cols:
        tl=t.lower().replace("'",'"')
        if tl.startswith("enum"): tl="varchar"
        attrs=[]
        if c in pk: attrs.append("pk")
        if c in uq and c not in pk: attrs.append("unique")
        if not null and c not in pk: attrs.append("not null")
        if note: attrs.append("note: '"+note.replace("'","’")+"'")
        a=(" ["+", ".join(attrs)+"]") if attrs else ""
        out.append(f"  {c} {tl.split('(')[0] if tl.startswith(('bigint','int','smallint','tinyint')) else tl}{a}")
    if uqk:
        out.append("  indexes {")
        for k in uqk: out.append(f"    ({', '.join(k)}) [unique]")
        out.append("  }")
    if comments[n]: out.append(f"  Note: '{comments[n]}'")
    out.append("}\n")
for n,(cols,fks,pk,uq,uqk) in tables.items():
    for c,ref in fks: out.append(f"Ref: {n}.{c} > {ref}.id" if ref!="users" or True else "")
open(os.path.join(H,"../../base-de-donnees/agriconseil.dbml"),"w").write("\n".join(out)+"\n")

# ---------- MLD textuel ----------
lines=[]
for n,(cols,fks,pk,uq,uqk) in tables.items():
    fkc={c for c,_ in fks}
    parts=[]
    for c,t,null,note in cols:
        s=f"**{c}**" if c in pk else c
        if c in fkc: s="#"+s
        parts.append(s)
    lines.append(f"- {n} ({', '.join(parts)})")
open(os.path.join(H,"../../base-de-donnees/mld_textuel.md"),"w").write("\n".join(lines)+"\n")

# ---------- MLD mermaid ----------
INIT="%%{init: {'theme':'base','themeVariables':{'primaryColor':'#EAF5EC','primaryBorderColor':'#2E7D32','lineColor':'#455A64','fontFamily':'DejaVu Sans, Arial','fontSize':'13px'}}}%%"
def er(names):
    o=[INIT,"erDiagram"]
    for n in names:
        cols,fks,pk,uq,uqk=tables[n]; fkc={c for c,_ in fks}
        o.append(f"  {n} {{")
        for c,t,null,note in cols:
            k=[]
            if c in pk: k.append("PK")
            if c in fkc: k.append("FK")
            if c in uq and c not in pk: k.append("UK")
            o.append(f"    {t.split('(')[0].lower()} {c}"+((" "+",".join(k)) if k else ""))
        o.append("  }")
    for n in names:
        cols,fks,pk,uq,uqk=tables[n]
        for c,ref in fks:
            if ref not in names: continue
            null=[x for x in cols if x[0]==c][0][2]
            o.append(f'  {ref} {"|o" if null else "||"}--{"o|" if c in uq else "o{"} {n} : "{c}"')
    return "\n".join(o)+"\n"
views={
 "MLD1_territoire_producteurs":["zones_agroecologiques","regions","departements","arrondissements","villages","users","agent_village","appareils","organisations","producteurs","affectations","pieces_producteur","parcelles","cultures","campagnes_agricoles","cultures_parcelles"],
 "MLD2_conseil_sms_signalements":["cultures","zones_agroecologiques","users","arrondissements","producteurs","parcelles","cultures_parcelles","calendriers_culturaux","modeles_sms","campagnes_sms","sms_logs","maladies","signalements_maladies","photos_signalement","diagnostics"],
 "MLD3_intrants_paiements_sync":["arrondissements","campagnes_agricoles","producteurs","users","appareils","intrants","dotations","distributions","distributions_intrants","paiements","operations_sync","journal_activites"],
}
for v,names in views.items():
    open(os.path.join(H,f"{v}.mmd"),"w").write(er(names))
print(len(tables),"tables")
