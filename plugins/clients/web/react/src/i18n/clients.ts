// Texts of the clients screens. fr / rw / sw: first pass, they need native review.
type D = Record<string, string>;

const en: D = {
  'menu.clients': 'Clients',
  'clients.title': 'Clients',
  'clients.new': 'New client',
  'clients.edit': 'Edit client',
  'clients.portal': 'Portal access',
  'clients.portal_note': 'Allows this client\'s contacts to sign in to the client portal.',
  'clients.tax': 'Tax number',
};

const fr: D = {
  'menu.clients': 'Clients',
  'clients.title': 'Clients',
  'clients.new': 'Nouveau client',
  'clients.edit': 'Modifier le client',
  'clients.portal': 'Accès au portail',
  'clients.portal_note': 'Autorise les contacts de ce client à se connecter au portail.',
  'clients.tax': 'Numéro fiscal',
};

const rw: D = {
  'menu.clients': 'Abakiriya',
  'clients.title': 'Abakiriya',
  'clients.new': 'Umukiriya mushya',
  'clients.edit': 'Hindura umukiriya',
  'clients.portal': 'Uburenganzira ku rubuga',
  'clients.portal_note': 'Yemerera abahagarariye uyu mukiriya kwinjira ku rubuga.',
  'clients.tax': 'Nimero y\'umusoro',
};

const sw: D = {
  'menu.clients': 'Wateja',
  'clients.title': 'Wateja',
  'clients.new': 'Mteja mpya',
  'clients.edit': 'Hariri mteja',
  'clients.portal': 'Ufikiaji wa lango',
  'clients.portal_note': 'Huruhusu watu wa mteja huyu kuingia kwenye lango.',
  'clients.tax': 'Namba ya kodi',
};

export default { en, fr, rw, sw };
