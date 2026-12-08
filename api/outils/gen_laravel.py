# -*- coding: utf-8 -*-
"""Génère, depuis database/agriconseil_schema.sql (MySQL 8), le squelette Laravel d'AgriConseil :
migrations (une par table, dans l'ordre des dépendances), modèles Eloquent (table, fillable, casts,
relations) et Enums du référentiel commun. Sortie : out/api/…"""
import re, os, sys, textwrap
from collections import OrderedDict

SQL = sys.argv[1] if len(sys.argv) > 1 else "../database/agriconseil_schema.sql"
OUT = sys.argv[2] if len(sys.argv) > 2 else "out/api"
STAMP = "2026_12_02"

# ------------------------------------------------------------------ parse
src = open(SQL, encoding="utf-8").read()
tables = OrderedDict()
cur = None
for raw in src.splitlines():
    line = raw.rstrip()
    m = re.match(r"^CREATE TABLE (\w+) \(\s*(?:--\s*(.*))?$", line)
    if m:
        cur = {"name": m.group(1), "comment": (m.group(2) or "").strip(), "cols": [], "uniques": [], "indexes": [],
               "fks": [], "pk": None, "ts": [], "soft": False}
        tables[cur["name"]] = cur
        continue
    if cur is None:
        continue
    if re.match(r"^\)\s*ENGINE", line):
        cur = None; continue
    code, _, com = line.partition("--")
    s = code.strip().rstrip(",").strip(); com = com.strip()
    if not s:
        continue
    if s.startswith("created_at") or s.startswith("updated_at") or s.startswith("deleted_at"):
        for part in s.split(","):
            n = part.strip().split()[0]
            if n == "deleted_at": cur["soft"] = True
            else: cur["ts"].append(n)
        continue
    m = re.match(r"^CONSTRAINT (\w+)\s+FOREIGN KEY \((\w+)\)\s+REFERENCES (\w+)\((\w+)\)(.*)$", s)
    if m:
        cur["fks"].append({"name": m.group(1), "col": m.group(2), "ref": m.group(3), "refcol": m.group(4)}); continue
    m = re.match(r"^UNIQUE KEY (\w+)\s*\(([^)]*)\)$", s)
    if m:
        cur["uniques"].append((m.group(1), [c.strip() for c in m.group(2).split(",")], com)); continue
    m = re.match(r"^KEY (\w+)\s*\(([^)]*)\)$", s)
    if m:
        cur["indexes"].append((m.group(1), [c.strip() for c in m.group(2).split(",")], com)); continue
    m = re.match(r"^PRIMARY KEY \(([^)]*)\)$", s)
    if m:
        cur["pk"] = [c.strip() for c in m.group(1).split(",")]; continue
    m = re.match(r"^(\w+)\s+(.*)$", s)
    col = {"name": m.group(1), "def": m.group(2), "comment": com}
    cur["cols"].append(col)

# ------------------------------------------------------------------ colonnes → Blueprint
def blueprint(col, table):
    n, d = col["name"], col["def"]
    D = d.upper()
    if "AUTO_INCREMENT" in D:
        return "$table->id();"
    m = re.match(r"ENUM\(([^)]*)\)", d, re.I)
    if m:
        vals = re.findall(r"'([^']*)'", m.group(1))
        expr = f"$table->enum('{n}', [" + ", ".join(f"'{v}'" for v in vals) + "])"
    elif re.match(r"CHAR\(36\)", D):
        expr = f"$table->uuid('{n}')"
    elif m := re.match(r"CHAR\((\d+)\)", D):
        expr = f"$table->char('{n}', {m.group(1)})"
    elif m := re.match(r"VARCHAR\((\d+)\)", D):
        expr = f"$table->string('{n}', {m.group(1)})"
    elif m := re.match(r"DECIMAL\((\d+),(\d+)\)", D):
        expr = f"$table->decimal('{n}', {m.group(1)}, {m.group(2)})"
    elif D.startswith("BIGINT UNSIGNED"):
        expr = f"$table->unsignedBigInteger('{n}')"
    elif D.startswith("INT UNSIGNED"):
        expr = f"$table->unsignedInteger('{n}')"
    elif D.startswith("INT"):
        expr = f"$table->integer('{n}')"
    elif D.startswith("SMALLINT UNSIGNED"):
        expr = f"$table->unsignedSmallInteger('{n}')"
    elif D.startswith("SMALLINT"):
        expr = f"$table->smallInteger('{n}')"
    elif D.startswith("TINYINT UNSIGNED"):
        expr = f"$table->unsignedTinyInteger('{n}')"
    elif D.startswith("TEXT"):
        expr = f"$table->text('{n}')"
    elif D.startswith("JSON"):
        expr = f"$table->json('{n}')"
    elif D.startswith("BOOLEAN"):
        expr = f"$table->boolean('{n}')"
    elif D.startswith("DATE"):
        expr = f"$table->date('{n}')"
    elif D.startswith("TIMESTAMP"):
        expr = f"$table->timestamp('{n}')"
    else:
        raise SystemExit(f"type inconnu {table}.{n}: {d}")
    D = re.sub(r"'[^']*'", "''", D)  # ignorer le contenu des chaînes (ex. ENUM(..., 'unique'))
    if "PRIMARY KEY" in D:
        expr += "->primary()"
    if re.search(r"(?<!NOT )\bNULL\b", D):
        expr += "->nullable()"
    m = re.search(r"DEFAULT\s+('([^']*)'|TRUE|FALSE|-?\d+(\.\d+)?)", d, re.I)
    if m:
        v = m.group(1)
        if v.upper() in ("TRUE", "FALSE"): v = v.lower()
        expr += f"->default({v})"
    if re.search(r"\bUNIQUE\b", D):
        expr += "->unique()"
    c = col["comment"]
    return expr + ";" + (f"  // {c}" if c else "")

def migration_body(t, defer):
    lines = []
    for c in t["cols"]:
        lines.append(blueprint(c, t["name"]))
    if t["pk"]:
        lines.append(f"$table->primary([" + ", ".join(f"'{c}'" for c in t["pk"]) + "]);")
    ts = t["ts"]
    if ts == ["created_at", "updated_at"]:
        lines.append("$table->timestamps();")
    else:
        for n in ts:
            lines.append(f"$table->timestamp('{n}')->nullable();")
    if t["soft"]:
        lines.append("$table->softDeletes();  // deleted_at = « masqué »")
    for name, cols, com in t["uniques"]:
        lines.append(f"$table->unique([" + ", ".join(f"'{c}'" for c in cols) + f"], '{name}');" + (f"  // {com}" if com else ""))
    for name, cols, com in t["indexes"]:
        lines.append(f"$table->index([" + ", ".join(f"'{c}'" for c in cols) + f"], '{name}');" + (f"  // {com}" if com else ""))
    for fk in t["fks"]:
        if fk in defer: continue
        lines.append(f"$table->foreign('{fk['col']}', '{fk['name']}')->references('{fk['refcol']}')->on('{fk['ref']}');")
    return lines

PHP_MIG = """<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

/*
 * {doc}
 * Généré depuis docs/04-conception/base-de-donnees/agriconseil_schema.sql (source de vérité).
 */
return new class extends Migration
{{
    public function up(): void
    {{
{up}
    }}

    public function down(): void
    {{
{down}
    }}
}};
"""
def ind(lines, n): return "\n".join((" " * n + l) if l else "" for l in lines)

os.makedirs(f"{OUT}/database/migrations", exist_ok=True)
created = set(); deferred = []
files = []
order = list(tables)
for i, tn in enumerate(order, start=1):
    t = tables[tn]
    defer = [fk for fk in t["fks"] if fk["ref"] not in created and fk["ref"] != tn]
    deferred += [(tn, fk) for fk in defer]
    body = migration_body(t, defer)
    up = ["Schema::create('%s', function (Blueprint $table) {" % tn] + ["    " + l for l in body] + ["});"]
    doc = f"Table {tn}" + (f" — {t['comment']}" if t["comment"] else "")
    fname = f"{STAMP}_{100000 + i:06d}_create_{tn}_table.php"
    open(f"{OUT}/database/migrations/{fname}", "w").write(
        PHP_MIG.format(doc=doc, up=ind(up, 8), down=ind([f"Schema::dropIfExists('{tn}');"], 8)))
    files.append(fname); created.add(tn)
if deferred:
    up, down = [], []
    by = OrderedDict()
    for tn, fk in deferred: by.setdefault(tn, []).append(fk)
    for tn, fks in by.items():
        up += [f"Schema::table('{tn}', function (Blueprint $table) {{"] + \
              [f"    $table->foreign('{fk['col']}', '{fk['name']}')->references('{fk['refcol']}')->on('{fk['ref']}');" for fk in fks] + ["});"]
        down += [f"Schema::table('{tn}', function (Blueprint $table) {{"] + \
                [f"    $table->dropForeign('{fk['name']}');" for fk in fks] + ["});"]
    fname = f"{STAMP}_{100000 + len(order) + 1:06d}_add_deferred_foreign_keys.php"
    open(f"{OUT}/database/migrations/{fname}", "w").write(
        PHP_MIG.format(doc="Clés étrangères vers des tables créées plus tard", up=ind(up, 8), down=ind(down, 8)))
    files.append(fname)

# la migration par défaut de Laravel crée aussi « users » : on la remplace (users est créée plus loin, après arrondissements)
open(f"{OUT}/database/migrations/0001_01_01_000000_create_users_table.php", "w").write("""<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

/*
 * Remplace la migration par défaut de Laravel : la table users d'AgriConseil est créée par
 * 2026_12_02_100009_create_users_table.php (après les arrondissements, pour sa clé étrangère).
 * On garde ici les deux autres tables de Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
""")

# ------------------------------------------------------------------ Enums (annexe « Référentiel commun »)
ENUMS = OrderedDict([
    ("Role", [("Admin", "admin", "Administrateur"), ("Delegue", "delegue", "Délégué"), ("Agent", "agent", "Agent"), ("Producteur", "producteur", "Producteur")]),
    ("Langue", [("Fr", "fr", "Français"), ("En", "en", "English")]),
    ("StatutFiche", [("Brouillon", "brouillon", "Brouillon"), ("Valide", "valide", "Validée")]),
    ("StatutSignalement", [("Nouveau", "nouveau", "Nouveau"), ("EnCours", "en_cours", "En cours"), ("Diagnostique", "diagnostique", "Diagnostiqué"), ("Clos", "clos", "Clos")]),
    ("Gravite", [("Faible", "faible", "Faible"), ("Moyenne", "moyenne", "Moyenne"), ("Forte", "forte", "Forte")]),
    ("StatutCampagneSms", [("Brouillon", "brouillon", "Brouillon"), ("EnAttenteValidation", "en_attente_validation", "En attente de validation"), ("Planifiee", "planifiee", "Planifiée"), ("EnCours", "en_cours", "En cours"), ("Terminee", "terminee", "Terminée"), ("Rejetee", "rejetee", "Rejetée"), ("Annulee", "annulee", "Annulée")]),
    ("TypeSms", [("Conseil", "conseil", "Conseil"), ("Meteo", "meteo", "Météo"), ("Phytosanitaire", "phytosanitaire", "Phytosanitaire"), ("Diagnostic", "diagnostic", "Diagnostic"), ("Systeme", "systeme", "Système")]),
    ("StatutSms", [("EnAttente", "en_attente", "En attente"), ("Envoye", "envoye", "Envoyé"), ("Delivre", "delivre", "Délivré"), ("Echec", "echec", "Échec")]),
    ("StatutDistribution", [("EnAttentePaiement", "en_attente_paiement", "En attente de paiement"), ("Payee", "payee", "Payée"), ("Remise", "remise", "Remise"), ("Annulee", "annulee", "Annulée")]),
    ("ModePaiement", [("OrangeMoney", "orange_money", "Orange Money"), ("Especes", "especes", "Espèces")]),
    ("StatutPaiement", [("Initie", "initie", "Initié"), ("EnAttente", "en_attente", "En attente"), ("Reussi", "reussi", "Réussi"), ("Echoue", "echoue", "Échoué"), ("Expire", "expire", "Expiré")]),
    ("StatutSync", [("Appliquee", "appliquee", "Appliquée"), ("Conflit", "conflit", "Conflit"), ("Refusee", "refusee", "Refusée")]),
    ("CodeErreur", [("VersionConflit", "VERSION_CONFLIT", "Version en conflit"), ("ProducteurReaffecte", "PRODUCTEUR_REAFFECTE", "Producteur réaffecté"), ("SessionRevoquee", "SESSION_REVOQUEE", "Session révoquée")]),
    ("TypeAction", [("Creation", "creation", "Création"), ("Modification", "modification", "Modification"), ("Masquage", "masquage", "Masquage"), ("Restauration", "restauration", "Restauration"), ("Reaffectation", "reaffectation", "Réaffectation"), ("Connexion", "connexion", "Connexion"), ("Deconnexion", "deconnexion", "Déconnexion"), ("Export", "export", "Export"), ("EnvoiSms", "envoi_sms", "Envoi de SMS"), ("Paiement", "paiement", "Paiement"), ("Revocation", "revocation", "Révocation")]),
    ("Agregateur", [("Notchpay", "notchpay", "NotchPay"), ("Cinetpay", "cinetpay", "CinetPay")]),
    ("Plateforme", [("Android", "android", "Android"), ("Ios", "ios", "iOS"), ("Web", "web", "Web")]),
])
os.makedirs(f"{OUT}/app/Enums", exist_ok=True)
for name, cases in ENUMS.items():
    body = "\n".join(f"    case {c} = '{v}';" for c, v, _ in cases)
    labels = "\n".join(f"            self::{c} => '{l}'," for c, _, l in cases)
    open(f"{OUT}/app/Enums/{name}.php", "w").write(f"""<?php

namespace App\\Enums;

/** Référentiel commun (annexe des documents d'architecture) : valeurs identiques en PHP, TypeScript et Dart. */
enum {name}: string
{{
{body}

    /** Libellé affiché en français. */
    public function libelle(): string
    {{
        return match ($this) {{
{labels}
        }};
    }}

    /** @return list<string> toutes les valeurs, pour les règles de validation et les filtres. */
    public static function valeurs(): array
    {{
        return array_column(self::cases(), 'value');
    }}
}}
""")

# colonne → Enum (seulement les énumérations du référentiel)
ENUM_COL = {("users", "role"): "Role", ("users", "langue"): "Langue", ("producteurs", "langue"): "Langue",
            ("sms_logs", "langue"): "Langue", ("producteurs", "statut"): "StatutFiche",
            ("signalements_maladies", "statut"): "StatutSignalement", ("diagnostics", "gravite"): "Gravite",
            ("campagnes_sms", "statut"): "StatutCampagneSms", ("campagnes_sms", "type"): "TypeSms",
            ("modeles_sms", "type"): "TypeSms", ("sms_logs", "statut"): "StatutSms",
            ("distributions", "statut"): "StatutDistribution", ("paiements", "mode"): "ModePaiement",
            ("paiements", "statut"): "StatutPaiement", ("paiements", "agregateur"): "Agregateur",
            ("operations_sync", "statut"): "StatutSync", ("journal_activites", "action"): "TypeAction",
            ("appareils", "plateforme"): "Plateforme"}
# vérifie que les valeurs SQL = valeurs de l'Enum
for (tn, cn), en in ENUM_COL.items():
    d = next(c["def"] for c in tables[tn]["cols"] if c["name"] == cn)
    sqlv = re.findall(r"'([^']*)'", re.match(r"ENUM\(([^)]*)\)", d).group(1))
    if sorted(sqlv) != sorted(v for _, v, _ in ENUMS[en]):
        raise SystemExit(f"Écart d'énumération {tn}.{cn}: SQL {sqlv} ≠ {en}")

# ------------------------------------------------------------------ modèles
CLASS = {}
for tn, t in tables.items():
    m = re.match(r"([A-Z]\w+)", t["comment"])
    if m: CLASS[tn] = m.group(1)
REL_NAME = {"cree_par": "createur", "valide_par": "validateur", "affecte_par": "affectePar", "releve_par": "relevePar",
            "saisi_par": "saisiPar", "encaisse_par": "encaissePar", "agent_id": "agent", "user_id": "user",
            "signalement_maladie_id": "signalement", "campagne_agricole_id": "campagneAgricole"}
def camel(s):
    p = s.split("_"); return p[0] + "".join(x.capitalize() for x in p[1:])
def rel_name(col):
    return REL_NAME.get(col, camel(re.sub(r"_id$", "", col)))

CUSTOM = {}  # code ajouté à la main par modèle (scopes, relations particulières)
CUSTOM["User"] = '''
    /** Villages couverts par un agent (son secteur). */
    public function villages(): BelongsToMany
    {
        return $this->belongsToMany(Village::class, 'agent_village', 'agent_id', 'village_id');
    }

    /** Producteurs actuellement affectés à cet agent. */
    public function producteursAffectes(): HasMany
    {
        return $this->hasMany(Producteur::class, 'agent_id');
    }

    /** Fiche producteur liée à ce compte (rôle producteur). */
    public function producteur(): HasOne
    {
        return $this->hasOne(Producteur::class, 'user_id');
    }

    public function appareils(): HasMany
    {
        return $this->hasMany(Appareil::class, 'user_id');
    }

    public function estAdmin(): bool { return $this->role === Role::Admin; }
    public function estDelegue(): bool { return $this->role === Role::Delegue; }
    public function estAgent(): bool { return $this->role === Role::Agent; }
    public function estProducteur(): bool { return $this->role === Role::Producteur; }
'''
CUSTOM["Village"] = '''
    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agent_village', 'village_id', 'agent_id');
    }
'''
SCOPE_PROD = '''
    /**
     * Périmètre de visibilité (utilisé par les contrôleurs et les Policies) :
     * admin → tout ; délégué → son arrondissement ; agent → ses producteurs ; producteur → sa fiche.
     */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Admin => $query,
            Role::Delegue => $query->whereHas('village', fn (Builder $q) => $q->where('arrondissement_id', $user->arrondissement_id)),
            Role::Agent => $query->where('agent_id', $user->id),
            Role::Producteur => $query->where('user_id', $user->id),
        };
    }

    /** Affectation en cours (date_fin vide). */
    public function affectationEnCours(): HasOne
    {
        return $this->hasOne(Affectation::class, 'producteur_id')->whereNull('date_fin')->latestOfMany('date_debut');
    }
'''
CUSTOM["Producteur"] = SCOPE_PROD
SCOPE_VIA_PROD = '''
    /** Même périmètre que le producteur concerné. */
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('producteur', fn (Builder $q) => $q->visiblePar($user));
    }
'''
for c in ("Parcelle", "Distribution", "SignalementMaladie", "PieceProducteur"):
    CUSTOM[c] = SCOPE_VIA_PROD
CUSTOM["CultureParcelle"] = '''
    public function scopeVisiblePar(Builder $query, User $user): Builder
    {
        return $user->estAdmin() ? $query : $query->whereHas('parcelle', fn (Builder $q) => $q->visiblePar($user));
    }
'''
CUSTOM["JournalActivite"] = '''
    /** Objet concerné par l'action (producteur, parcelle…) : sujet_type + sujet_id. */
    public function sujet(): MorphTo
    {
        return $this->morphTo('sujet', 'sujet_type', 'sujet_id');
    }
'''
CUSTOM["Parametre"] = '''
    /** Lit un paramètre système (ex. Parametre::valeur('escalade.delai_heures', 48)). */
    public static function valeur(string $cle, mixed $defaut = null): mixed
    {
        return static::query()->find($cle)?->valeur ?? $defaut;
    }
'''

INV = {"pieces_producteur": "pieces", "signalements_maladies": "signalements", "photos_signalement": "photos",
       "distributions_intrants": "lignes", "operations_sync": "operations", "sms_logs": "sms"}
# relations inverses (hasMany / hasOne) hors users (gérées à la main)
inverse = {}
for tn, t in tables.items():
    if tn not in CLASS: continue
    for fk in t["fks"]:
        if fk["ref"] == "users" or fk["ref"] not in CLASS: continue
        uniq = any(c["name"] == fk["col"] and re.search(r"\bUNIQUE\b", re.sub(r"'[^']*'", "", c["def"].upper())) for c in t["cols"])
        inverse.setdefault(fk["ref"], []).append((tn, fk["col"], uniq))

os.makedirs(f"{OUT}/app/Models", exist_ok=True)
for tn, t in tables.items():
    if tn not in CLASS: continue
    cls = CLASS[tn]
    colnames = [c["name"] for c in t["cols"]]
    has_uuid = "uuid" in colnames
    pk_str = any("PRIMARY KEY" in c["def"].upper() and "AUTO_INCREMENT" not in c["def"].upper() for c in t["cols"])
    uses, traits = set(), []
    uses.add("Illuminate\\Database\\Eloquent\\Model" if cls != "User" else "Illuminate\\Foundation\\Auth\\User as Authenticatable")
    if cls == "User":
        uses |= {"Illuminate\\Notifications\\Notifiable", "Laravel\\Sanctum\\HasApiTokens",
                 "Illuminate\\Database\\Eloquent\\Factories\\HasFactory"}
        traits += ["HasApiTokens", "HasFactory", "Notifiable"]
    if has_uuid:
        uses.add("Illuminate\\Database\\Eloquent\\Concerns\\HasUuids"); traits.append("HasUuids")
    if t["soft"]:
        uses.add("Illuminate\\Database\\Eloquent\\SoftDeletes"); traits.append("SoftDeletes")
    fillable = [c for c in colnames if c not in ("id", "remember_token")]
    casts = OrderedDict()
    for c in t["cols"]:
        n, D = c["name"], c["def"].upper()
        if (tn, n) in ENUM_COL:
            casts[n] = f"{ENUM_COL[(tn, n)]}::class"; uses.add(f"App\\Enums\\{ENUM_COL[(tn, n)]}")
        elif D.startswith("BOOLEAN"): casts[n] = "'boolean'"
        elif D.startswith("JSON"): casts[n] = "'array'"
        elif D.startswith("TIMESTAMP"): casts[n] = "'datetime'"
        elif D.startswith("DATE"): casts[n] = "'date'"
        elif m := re.match(r"DECIMAL\(\d+,(\d+)\)", D): casts[n] = f"'decimal:{m.group(1)}'"
        elif n == "password": casts[n] = "'hashed'"
    if cls == "User":
        casts["password"] = "'hashed'"
    rels = []
    for fk in t["fks"]:
        rn = rel_name(fk["col"]); rc = CLASS.get(fk["ref"], "User")
        uses.add("Illuminate\\Database\\Eloquent\\Relations\\BelongsTo")
        rels.append(f"""

    public function {rn}(): BelongsTo
    {{
        return $this->belongsTo({rc}::class, '{fk['col']}');
    }}""")
    for child, col, uniq in inverse.get(tn, []):
        cc = CLASS[child]
        if uniq:
            name = camel(re.sub(r"^.*?([A-Z])", lambda m: m.group(1).lower(), cc[0].lower() + cc[1:]))
            name = cc[0].lower() + cc[1:]
            uses.add("Illuminate\\Database\\Eloquent\\Relations\\HasOne")
            rels.append(f"""

    public function {name}(): HasOne
    {{
        return $this->hasOne({cc}::class, '{col}');
    }}""")
        else:
            uses.add("Illuminate\\Database\\Eloquent\\Relations\\HasMany")
            rels.append(f"""

    public function {INV.get(child, camel(child))}(): HasMany
    {{
        return $this->hasMany({cc}::class, '{col}');
    }}""")
    extra = CUSTOM.get(cls, "")
    if "BelongsToMany" in extra: uses.add("Illuminate\\Database\\Eloquent\\Relations\\BelongsToMany")
    if "HasMany" in extra: uses.add("Illuminate\\Database\\Eloquent\\Relations\\HasMany")
    if "HasOne" in extra: uses.add("Illuminate\\Database\\Eloquent\\Relations\\HasOne")
    if "MorphTo" in extra: uses.add("Illuminate\\Database\\Eloquent\\Relations\\MorphTo")
    if "Builder" in extra: uses.add("Illuminate\\Database\\Eloquent\\Builder")
    if "Role::" in extra: uses.add("App\\Enums\\Role")
    props = [f"    protected $table = '{tn}';"]
    if pk_str:
        pkc = next(c["name"] for c in t["cols"] if "PRIMARY KEY" in c["def"].upper())
        props += [f"    protected $primaryKey = '{pkc}';", "    protected $keyType = 'string';", "    public $incrementing = false;"]
    ts = t["ts"]
    if not ts: props.append("    public $timestamps = false;")
    elif ts == ["updated_at"]: props.append("    public const CREATED_AT = null;")
    elif ts == ["created_at"]: props.append("    public const UPDATED_AT = null;")
    if cls == "User":
        props.append("    protected $hidden = ['password', 'remember_token'];")
    fl = textwrap.fill(", ".join(f"'{c}'" for c in fillable), width=100, initial_indent=" " * 8, subsequent_indent=" " * 8)
    props.append("\n    protected $fillable = [\n" + fl + ",\n    ];")
    cast_lines = "\n".join(f"            '{k}' => {v}," for k, v in casts.items())
    cast_block = f"""
    protected function casts(): array
    {{
        return [
{cast_lines}
        ];
    }}""" if casts else ""
    uuid_block = """
    /** L'uuid (et non l'id) sert d'identifiant public et de clé dans les URL. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }""" if has_uuid else ""
    base = "Authenticatable" if cls == "User" else "Model"
    doc = t["comment"].replace("*/", "")
    code = f"""<?php

namespace App\\Models;

{chr(10).join('use ' + u + ';' for u in sorted(uses))}

/** {doc} — table `{tn}`. */
class {cls} extends {base}
{{
{('    use ' + ', '.join(traits) + ';' + chr(10) + chr(10)) if traits else ''}{chr(10).join(props)}
{cast_block}
{uuid_block}
{''.join(rels)}
{extra}}}
"""
    code = re.sub(r"\n{3,}", "\n\n", code).replace("{\n\n", "{\n").replace("\n\n}", "\n}")
    open(f"{OUT}/app/Models/{cls}.php", "w").write(code)

print(f"{len(files)} migrations, {len(CLASS)} modèles, {len(ENUMS)} enums ; FK différées : {[(t, f['name']) for t, f in deferred]}")
