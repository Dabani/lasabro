#!/usr/bin/env python3
"""Generates plugins/core/web/react/src/i18n/activity.ts: python kit/tools/activity-labels.py [output-path]. Run from the repository root. Labels of audit actions for the dashboard."""
import json, sys
E = {  # entity: en | fr | rw | sw
'access':'Access|Accès|Uburenganzira|Ufikiaji','applicant':'Applicant|Candidat|Usaba akazi|Mwombaji','approval':'Approval|Validation|Kwemeza|Idhini',
'approval_flow':'Approval flow|Circuit de validation|Inzira yo kwemeza|Mtiririko wa idhini','archive':'Archive|Archive|Ububiko|Kumbukumbu','archive_access':'Archive access|Accès aux archives|Kugera ku bubiko|Ufikiaji wa kumbukumbu',
'asset':'Asset|Équipement|Igikoresho|Mali','attendance':'Attendance|Présence|Kwitaba|Mahudhurio','audit':'Audit|Audit|Igenzura|Ukaguzi','auth':'Sign-in|Connexion|Kwinjira|Kuingia',
'backup':'Backup|Sauvegarde|Kubika kopi|Hifadhi nakala','case':'Case|Dossier|Ikibazo|Kesi','client':'Client|Client|Umukiriya|Mteja','credit_note':'Credit note|Note de crédit|Inyemezabwishyu y\'inguzanyo|Hati ya mkopo',
'department':'Department|Département|Ishami|Idara','disposal':'Disposal|Destruction|Gusenya|Utupaji','employee':'Employee|Employé|Umukozi|Mfanyakazi','employment':'Employment|Emploi|Akazi|Ajira',
'event':'Event|Événement|Igikorwa|Tukio','file':'File|Fichier|Idosiye|Faili','goods_receipt':'Goods receipt|Réception de marchandises|Kwakira ibicuruzwa|Upokeaji wa bidhaa','hr':'HR|RH|Abakozi|Rasilimali watu',
'incident':'Incident|Incident|Impanuka|Tukio la dharura','interview':'Interview|Entretien|Ikiganiro|Usaili','inventory':'Inventory|Inventaire|Ibarura|Orodha ya mali','invoice':'Invoice|Facture|Inyemezabwishyu|Ankara',
'leave':'Leave|Congé|Ikiruhuko|Likizo','legal_parameter':'Legal parameter|Paramètre légal|Ihame ry\'amategeko|Kigezo cha kisheria','legal_reference':'Legal reference|Référence légale|Icyerekezo cy\'amategeko|Rejea ya kisheria',
'location':'Location|Lieu|Ahantu|Mahali','lookup':'Lookup table|Table de référence|Urutonde rw\'indangagaciro|Jedwali la marejeo','management_report':'Management report|Rapport de direction|Raporo y\'ubuyobozi|Ripoti ya usimamizi',
'meeting':'Meeting|Réunion|Inama|Mkutano','meeting_room':'Meeting room|Salle de réunion|Icyumba cy\'inama|Chumba cha mkutano','milestone':'Milestone|Jalon|Intambwe y\'ingenzi|Hatua muhimu','movement':'Movement|Mouvement|Kwimura|Uhamisho',
'navigation_item':'Navigation item|Élément de navigation|Ikintu cyo kuyobora|Kipengee cha urambazaji','navigation_profile':'Navigation profile|Profil de navigation|Umwirondoro wo kuyobora|Wasifu wa urambazaji','obligation':'Obligation|Obligation|Inshingano|Wajibu','offer':'Offer|Offre|Itangazo ry\'akazi|Ofa','onboarding':'Onboarding|Intégration|Kwakira umukozi mushya|Mapokezi ya mfanyakazi mpya','organization':'Organization|Organisation|Umuryango|Shirika',
'payroll':'Payroll|Paie|Umushahara|Mishahara','plugin':'Plugin|Extension|Inyongera|Programu-jalizi','portal':'Portal|Portail|Urubuga|Lango','profile':'Profile|Profil|Umwirondoro|Wasifu',
'project':'Project|Projet|Umushinga|Mradi','purchase_order':'Purchase order|Bon de commande|Itegeko ry\'ubugure|Agizo la ununuzi','rate_card':'Rate card|Grille tarifaire|Urutonde rw\'ibiciro|Orodha ya viwango',
'record':'Record|Dossier d\'archive|Inyandiko|Rekodi','reference':'Reference|Référence|Icyerekezo|Rejea','report':'Report|Rapport|Raporo|Ripoti','requisition':'Requisition|Demande d\'achat|Gusaba ibikoresho|Ombi la ununuzi',
'retention':'Retention|Conservation|Kubika|Uhifadhi','review':'Review|Évaluation|Isuzuma|Tathmini','rfq':'Request for quotation|Demande de prix|Gusaba ibiciro|Ombi la bei','role':'Role|Rôle|Uruhare|Jukumu',
'rule':'Rule|Règle|Itegeko|Kanuni','scope':'Scope|Périmètre|Ubugari|Wigo','scorecard':'Scorecard|Fiche d\'évaluation|Urupapuro rw\'amanota|Kadi ya alama','supplier':'Supplier|Fournisseur|Utanga ibicuruzwa|Msambazaji',
'supplier_invoice':'Supplier invoice|Facture fournisseur|Inyemezabwishyu y\'utanga ibicuruzwa|Ankara ya msambazaji','task':'Task|Tâche|Igikorwa|Kazi','tax_rate':'Tax rate|Taux de taxe|Igipimo cy\'umusoro|Kiwango cha kodi',
'time':'Time tracking|Suivi du temps|Gukurikirana igihe|Ufuatiliaji wa muda','timesheet':'Timesheet|Feuille de temps|Urupapuro rw\'amasaha|Karatasi ya saa','training':'Training|Formation|Amahugurwa|Mafunzo',
'trip':'Trip|Déplacement|Urugendo|Safari','user':'User|Utilisateur|Umukoresha|Mtumiaji','vacancy':'Vacancy|Poste vacant|Umwanya w\'akazi|Nafasi ya kazi',
}
V = {  # verb (full code after the first dot, or its last word): en | fr | rw | sw
'created':'created|création|kurema|kuundwa','updated':'updated|mise à jour|kuvugurura|kusasishwa','deleted':'deleted|suppression|gusiba|kufutwa','removed':'removed|retrait|gukuraho|kuondolewa',
'added':'added|ajout|kongeramo|kuongezwa','submitted':'submitted|soumission|kohereza|kuwasilishwa','cancelled':'cancelled|annulation|guhagarika|kughairiwa','requested':'requested|demande|gusaba|kuombwa',
'changed':'changed|modification|guhindura|kubadilishwa','viewed':'viewed|consultation|kureba|kutazamwa','set':'set|définition|gushyiraho|kuwekwa','set_default':'set as default|définition par défaut|gushyirwaho nk\'ibisanzwe|kuwekwa kuwa chaguo-msingi','roles_assigned':'roles assigned|rôles affectés|uruhare rwashinzwe|majukumu yamekabidhiwa','overrides_saved':'changes saved|modifications enregistrées|impinduka zabitswe|mabadiliko yamehifadhiwa','downloaded':'downloaded|téléchargement|gukuramo|kupakuliwa',
'verified':'verified|vérification|kugenzura|kuthibitishwa','recorded':'recorded|enregistrement|kwandika|kurekodiwa','ended':'ended|clôture|kurangiza|kukamilika','exported':'exported|export|kohereza hanze|kusafirishwa nje',
'rejected':'rejected|rejet|kwanga|kukataliwa','activated':'activated|activation|gukora|kuamilishwa','imported':'imported|import|kwinjiza|kuingizwa','issued':'issued|émission|gutanga|kutolewa',
'generated':'generated|génération|gukora|kuzalishwa','closed':'closed|fermeture|gufunga|kufungwa','revoked':'revoked|révocation|gukuraho uburenganzira|kubatilishwa','returned':'returned|retour|gusubiza|kurudishwa',
'locked':'locked|verrouillage|gufunga|kufungwa kwa kufuli','assigned':'assigned|affectation|gushinga|kukabidhiwa','completed':'completed|achèvement|kurangiza|kukamilishwa','commented':'commented|commentaire|gutanga igitekerezo|kutoa maoni',
'comment':'comment|commentaire|igitekerezo|maoni','proposed':'proposed|proposition|gutanga igitekerezo|kupendekezwa','status':'status changed|changement de statut|guhindura imiterere|mabadiliko ya hali','paid':'paid|paiement|kwishyura|kulipwa',
'reviewed':'reviewed|revue|gusuzuma|kukaguliwa','registered':'registered|inscription|kwiyandikisha|kusajiliwa','reopened':'reopened|réouverture|kongera gufungura|kufunguliwa tena','reported':'reported|signalement|gutanga raporo|kuripotiwa',
'started':'started|démarrage|gutangira|kuanzishwa','login':'signed in|connexion|kwinjira|kuingia','failed':'failed|échec|kunanirwa|kushindwa','rotated':'rotated|renouvellement|guhindura|kubadilishwa kwa msimbo',
'uploaded':'uploaded|téléversement|gupakira|kupakiwa','reverted':'reverted|annulation des modifications|gusubiza inyuma|kurudishwa nyuma','adjusted':'adjusted|ajustement|gukosora|kurekebishwa','approved':'approved|approbation|kwemeza|kuidhinishwa',
'acknowledged':'acknowledged|accusé de réception|kwemera|kukiriwa','invited':'invited|invitation|gutumira|kualikwa','enabled':'enabled|activation|gukora|kuwezeshwa','joined':'joined|participation|kwinjira|kujiunga',
'opened':'opened|ouverture|gufungura|kufunguliwa','saved':'saved|enregistrement|kubika|kuhifadhiwa','moved':'moved|déplacement|kwimura|kuhamishwa','granted':'granted|octroi|gutanga uburenganzira|kutolewa',
'anonymized':'anonymized|anonymisation|guhisha amazina|kufichwa utambulisho','converted':'converted|conversion|guhindura|kubadilishwa','extended':'extended|prolongation|kongera igihe|kuongezwa muda','blocked':'blocked|blocage|kubuza|kuzuiwa',
'escalated':'escalated|escalade|kugeza hejuru|kupandishwa','resubmitted':'resubmitted|nouvelle soumission|kongera kohereza|kuwasilishwa tena','validated':'validated|validation|kwemeza|kuthibitishwa','logout':'signed out|déconnexion|gusohoka|kutoka',
'executed':'executed|exécution|gukora|kutekelezwa','undone':'undone|annulation|gusubiza|kutenguliwa','promoted':'promoted|promotion|kuzamura|kupandishwa','archived':'archived|archivage|kubika mu bubiko|kuhifadhiwa kumbukumbu',
'previewed':'previewed|aperçu|kureba mbere|kuhakikiwa','replaced':'replaced|remplacement|gusimbuza|kubadilishwa','restored':'restored|restauration|gusubiza|kurejeshwa','scheduled':'scheduled|planification|gutegura|kupangwa',
'reversed':'reversed|annulation|gusubiza inyuma|kubatilishwa','circulated':'circulated|diffusion|gukwirakwiza|kusambazwa','reordered':'reordered|réorganisation|guhindura uko bikurikirana|kupangwa upya','distributed':'distributed|distribution|gusaranganya|kusambazwa',
'revised':'revised|révision|gusubiramo|kupitiwa upya','disabled':'disabled|désactivation|kuzimya|kuzimwa','rsvp':'RSVP|réponse à l\'invitation|gusubiza ubutumire|kujibu mwaliko','uninvited':'uninvited|invitation retirée|gukuraho ubutumire|mwaliko kuondolewa',
'done':'done|terminé|kurangira|kumekamilika','excluded':'excluded|exclusion|gukuramo|kutengwa','included':'included|inclusion|gushyiramo|kujumuishwa','calculated':'calculated|calcul|kubara|kuhesabiwa',
'declared':'declared|déclaration|gutangaza|kutangazwa','deactivated':'deactivated|désactivation|guhagarika|kuzimwa','installed':'installed|installation|gushyiraho|kusakinishwa','uninstalled':'uninstalled|désinstallation|gukuraho|kuondolewa',
'reset':'reset|réinitialisation|gusubiramo|kuwekwa upya','used':'used|utilisation|gukoresha|kutumika','delivered':'delivered|livraison|gutanga|kuwasilishwa','placed':'placed|mise en place|gushyiraho|kuwekwa',
'released':'released|libération|kurekura|kuachiliwa','transferred':'transferred|transfert|kwimura|kuhamishwa','awarded':'awarded|attribution|gutanga isoko|kutunukiwa','declined':'declined|refus|kwanga|kukataliwa',
'revealed':'revealed|révélation|kugaragaza|kufichuliwa','rematched':'rematched|nouveau rapprochement|guhuza bundi bushya|kulinganishwa upya','confirmed':'confirmed|confirmation|kwemeza|kuthibitishwa','held':'held|mise en attente|guhagarika by\'agateganyo|kushikiliwa',
'settled':'settled|règlement|kwishyura burundu|kulipwa kikamilifu','active':'active|actif|bikora|inatumika','inactive':'inactive|inactif|ntibikora|haitumiki','obligation':'converted to obligation|converti en obligation|byahinduwe inshingano|kubadilishwa kuwa wajibu',
'task':'converted to task|converti en tâche|byahinduwe igikorwa|kubadilishwa kuwa kazi','approval':'approval|validation|kwemeza|idhini','owner':'by owner|par le propriétaire|na nyirubwite|na mmiliki',
# whole codes with their own meaning
'checked_in':'checked in|arrivée enregistrée|kwinjira byanditswe|kuingia kumerekodiwa','checked_out':'checked out|départ enregistré|gusohoka byanditswe|kutoka kumerekodiwa','attendance_walk_in':'walk-in attendance|présence sans inscription|kwitaba nta kwiyandikisha|mahudhurio bila usajili','dry_run':'dry run|simulation|igerageza|jaribio la majaribio',
'bulk_suspend':'users suspended (bulk)|suspension groupée|guhagarika benshi icyarimwe|kusimamishwa kwa wengi','bulk_activate':'users activated (bulk)|activation groupée|gukora benshi icyarimwe|kuamilishwa kwa wengi',
'bulk_resend_invite':'invitations resent (bulk)|renvoi groupé des invitations|kongera kohereza ubutumire ku benshi|kutuma tena mialiko kwa wengi','bulk_cancel_invite':'invitations cancelled (bulk)|annulation groupée des invitations|guhagarika ubutumire bwa benshi|kughairi mialiko kwa wengi',
'run_approved_md':'approved by the managing director|approuvé par la direction générale|byemejwe n\'Umuyobozi Mukuru|imeidhinishwa na Mkurugenzi Mkuu','run_approved_finance':'approved by finance|approuvé par la finance|byemejwe n\'ishami ry\'imari|imeidhinishwa na idara ya fedha',
'accepted':'accepted|acceptation|kwemera|kukubaliwa',
'password_changed':'password changed|changement de mot de passe|guhindura ijambobanga|nenosiri kubadilishwa','avatar_changed':'photo changed|changement de photo|guhindura ifoto|picha kubadilishwa','logo_changed':'logo changed|changement de logo|guhindura ikirango|nembo kubadilishwa',
'mfa_enabled':'two-factor enabled|double authentification activée|kwemeza kabiri byafunguwe|uthibitishaji wa hatua mbili umewashwa','mfa_failed':'two-factor failed|échec de la double authentification|kwemeza kabiri byanze|uthibitishaji wa hatua mbili umeshindwa','mfa_reset':'two-factor reset|double authentification réinitialisée|kwemeza kabiri byasubiyemo|uthibitishaji wa hatua mbili umewekwa upya',
'recovery_code_used':'recovery code used|code de récupération utilisé|kode yo kugarura yakoreshejwe|msimbo wa kurejesha umetumika','login_failed':'sign-in failed|échec de connexion|kwinjira byanze|kuingia kumeshindwa','signed_off':'signed off|validation finale|byemejwe burundu|kusainiwa',
'setting_changed':'setting changed|paramètre modifié|igenamiterere ryahindutse|mpangilio umebadilishwa','settings_changed':'settings changed|paramètres modifiés|igenamiterere ryahindutse|mipangilio imebadilishwa','status_changed':'status changed|statut modifié|imiterere yahindutse|hali imebadilishwa',
'profile_viewed':'profile viewed|profil consulté|umwirondoro warebwe|wasifu umetazamwa','salary_viewed':'salary viewed|salaire consulté|umushahara warebwe|mshahara umetazamwa','sensitive_viewed':'sensitive data viewed|données sensibles consultées|amakuru y\'ibanga yarebwe|data nyeti imetazamwa','confidential_viewed':'confidential file viewed|dossier confidentiel consulté|inyandiko y\'ibanga yarebwe|faili ya siri imetazamwa',
}
def pair(s): return s.split('|')
EOUT = {'en':{},'fr':{},'rw':{},'sw':{}}
LANGS = ['en','fr','rw','sw']
for k,v in E.items():
    for i,l in enumerate(LANGS): EOUT[l]['activity.e.'+k] = pair(v)[i]
for k,v in V.items():
    p = pair(v); assert len(p)==4,(k,p)
    for i,l in enumerate(LANGS): EOUT[l]['activity.v.'+k] = p[i]
for l,pat in {'en':'{{entity}}: {{verb}}','fr':'{{entity}} : {{verb}}','rw':'{{entity}}: {{verb}}','sw':'{{entity}}: {{verb}}'}.items():
    EOUT[l]['activity.pattern'] = pat
    EOUT[l]['activity.system'] = {'en':'System','fr':'Système','rw':'Sisitemu','sw':'Mfumo'}[l]
def q(s): return "'" + s.replace("\\","\\\\").replace("'","\\'") + "'"
out = ["// Labels of the audit actions shown in the dashboard 'Recent activity' list (an action code like `profile.updated` = entity + verb).",
       "// Resolution order is in @lasabro/ui/lib/activity.ts. fr / rw / sw: first pass, they need native review.","type D = Record<string, string>;",""]
for l in LANGS:
    out.append(f"const {l}: D = {{")
    for k,v in EOUT[l].items(): out.append(f"  {q(k)}: {q(v)},")
    out.append("};"); out.append("")
out.append("export default { en, fr, rw, sw };"); out.append("")
open((sys.argv[1] if len(sys.argv)>1 else 'plugins/core/web/react/src/i18n/activity.ts'),'w',encoding='utf-8').write("\n".join(out))
print(len(EOUT['en']),'keys per language')
