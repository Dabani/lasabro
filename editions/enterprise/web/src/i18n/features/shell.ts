// Texts of the application shell. fr / rw / sw: first pass, need native review.
type D = Record<string, string>;

const en: D = {
  'shell.no_plugins.title': 'No plugin is active',
  'shell.no_plugins.body': 'This installation has no active plugin, so there is nothing to show. An administrator must activate the installed plugins on the server:',
};
const fr: D = {
  'shell.no_plugins.title': 'Aucun plugin n’est actif',
  'shell.no_plugins.body': 'Cette installation n’a aucun plugin actif, il n’y a donc rien à afficher. Un administrateur doit activer les plugins installés sur le serveur :',
};
const rw: D = {
  'shell.no_plugins.title': 'Nta plugin ikora',
  'shell.no_plugins.body': 'Iyi sisitemu nta plugin ifite ikora, bityo nta cyo kwerekana. Umuyobozi agomba gukoresha plugin zashyizweho kuri seriveri:',
};
const sw: D = {
  'shell.no_plugins.title': 'Hakuna plugin inayofanya kazi',
  'shell.no_plugins.body': 'Usakinishaji huu hauna plugin inayofanya kazi, kwa hivyo hakuna cha kuonyesha. Msimamizi lazima awashe plugin zilizosakinishwa kwenye seva:',
};

export default { en, fr, rw, sw };
