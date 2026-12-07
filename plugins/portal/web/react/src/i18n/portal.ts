// Texts of the portal screens. fr / rw / sw: first pass, they need native review.
type D = Record<string, string>;

const en: D = {
  'menu.admin.client_portal': 'Client portal',
  'cportal.title': 'Client portal access',
  'cportal.intro': 'Invite client contacts, choose what each client may see, and reset two-factor if a device is lost. Everything is off until you enable it.',
  'cportal.enabled': 'Portal enabled',
  'cportal.no_email': 'no e-mail address',
  'cportal.invite': 'Invite',
  'cportal.resend': 'Resend invitation',
  'cportal.reset_mfa': 'Reset 2FA',
  'cportal.deactivate': 'Deactivate',
  'cportal.reactivate': 'Reactivate',
  'cportal.no_contacts': 'No contacts yet. Add contacts to the client first.',
  'cportal.mail_failed': 'Saved, but the e-mail could not be sent. Check the mail settings and resend.',
  'cportal.s.invited': 'Invited',
  'cportal.s.active': 'Active',
  'cportal.s.inactive': 'Deactivated',
};

const fr: D = {
  'menu.admin.client_portal': 'Portail client',
  'cportal.title': 'Accès au portail client',
  'cportal.intro': 'Invitez les contacts clients, choisissez ce que chaque client peut voir et réinitialisez la double authentification en cas de perte d\'appareil. Tout est désactivé tant que vous ne l\'activez pas.',
  'cportal.enabled': 'Portail activé',
  'cportal.no_email': 'pas d\'adresse e-mail',
  'cportal.invite': 'Inviter',
  'cportal.resend': 'Renvoyer l\'invitation',
  'cportal.reset_mfa': 'Réinitialiser la 2FA',
  'cportal.deactivate': 'Désactiver',
  'cportal.reactivate': 'Réactiver',
  'cportal.no_contacts': 'Aucun contact. Ajoutez d\'abord des contacts au client.',
  'cportal.mail_failed': 'Enregistré, mais l\'e-mail n\'a pas pu être envoyé. Vérifiez les paramètres de messagerie et renvoyez.',
  'cportal.s.invited': 'Invité',
  'cportal.s.active': 'Actif',
  'cportal.s.inactive': 'Désactivé',
};

const rw: D = {
  'menu.admin.client_portal': 'Urubuga rw\'abakiriya',
  'cportal.title': 'Uburenganzira ku rubuga rw\'abakiriya',
  'cportal.intro': 'Tumira abahagarariye abakiriya, uhitemo icyo buri mukiriya ashobora kubona, kandi usubize ikemurwa niba igikoresho cyabuze. Byose bifunze kugeza ubifunguye.',
  'cportal.enabled': 'Urubuga rufunguye',
  'cportal.no_email': 'nta imeri',
  'cportal.invite': 'Tumira ubutumire',
  'cportal.resend': 'Ongera wohereze ubutumire',
  'cportal.reset_mfa': 'Subiza ikemurwa',
  'cportal.deactivate': 'Hagarika',
  'cportal.reactivate': 'Ongera ufungure',
  'cportal.no_contacts': 'Nta bahagarariye bahari. Banza wongere abahagarariye umukiriya.',
  'cportal.mail_failed': 'Byabitswe, ariko imeri ntiyashoboye koherezwa. Genzura igenamiterere ry\'imeri wongere wohereze.',
  'cportal.s.invited': 'Yatumiwe',
  'cportal.s.active': 'Ukora',
  'cportal.s.inactive': 'Yahagaritswe',
};

const sw: D = {
  'menu.admin.client_portal': 'Lango la wateja',
  'cportal.title': 'Ufikiaji wa lango la wateja',
  'cportal.intro': 'Alika wawasiliani wa wateja, chagua kile kila mteja anachoweza kuona, na uweke upya uthibitishaji wa hatua mbili kifaa kikipotea. Kila kitu kimezimwa hadi uwashe.',
  'cportal.enabled': 'Lango limewashwa',
  'cportal.no_email': 'hakuna barua pepe',
  'cportal.invite': 'Alika',
  'cportal.resend': 'Tuma tena mwaliko',
  'cportal.reset_mfa': 'Weka upya 2FA',
  'cportal.deactivate': 'Zima',
  'cportal.reactivate': 'Washa tena',
  'cportal.no_contacts': 'Hakuna wawasiliani bado. Ongeza wawasiliani kwa mteja kwanza.',
  'cportal.mail_failed': 'Imehifadhiwa, lakini barua pepe haikuweza kutumwa. Angalia mipangilio ya barua pepe na utume tena.',
  'cportal.s.invited': 'Amealikwa',
  'cportal.s.active': 'Anatumika',
  'cportal.s.inactive': 'Amezimwa',
};

export default { en, fr, rw, sw };
