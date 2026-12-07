// Texts of the files screens. fr / rw / sw: first pass, they need native review.
type D = Record<string, string>;

const en: D = {
  'menu.files': 'Files',
  'files.title': 'Files',
  'files.version': 'Version',
  'files.library': 'Library',
  'files.mine': 'My files',
  'files.all': 'All files',
  'files.deletion_requests': 'Deletion requests',
  'files.requested_by': 'Requested by',
  'files.reason': 'Reason',
  'files.pending_none': 'No requests',
  'files.pending': 'Pending',
  'files.approved': 'Approved',
  'files.rejected': 'Rejected',
};

const fr: D = {
  'menu.files': 'Fichiers',
  'files.title': 'Fichiers',
  'files.version': 'Version',
  'files.library': 'Bibliothèque',
  'files.mine': 'Mes fichiers',
  'files.all': 'Tous les fichiers',
  'files.deletion_requests': 'Demandes de suppression',
  'files.requested_by': 'Demandé par',
  'files.reason': 'Motif',
  'files.pending_none': 'Aucune demande',
  'files.pending': 'En attente',
  'files.approved': 'Approuvées',
  'files.rejected': 'Rejetées',
};

const rw: D = {
  'menu.files': 'Dosiye',
  'files.title': 'Dosiye',
  'files.version': 'Verisiyo',
  'files.library': 'Ububiko bw\'amadosiye',
  'files.mine': 'Dosiye zanjye',
  'files.all': 'Dosiye zose',
  'files.deletion_requests': 'Ubusabe bwo gusiba',
  'files.requested_by': 'Byasabwe na',
  'files.reason': 'Impamvu',
  'files.pending_none': 'Nta busabe',
  'files.pending': 'Bitegereje',
  'files.approved': 'Byemejwe',
  'files.rejected': 'Byanzwe',
};

const sw: D = {
  'menu.files': 'Faili',
  'files.title': 'Faili',
  'files.version': 'Toleo',
  'files.library': 'Maktaba',
  'files.mine': 'Faili zangu',
  'files.all': 'Faili zote',
  'files.deletion_requests': 'Maombi ya kufuta',
  'files.requested_by': 'Imeombwa na',
  'files.reason': 'Sababu',
  'files.pending_none': 'Hakuna maombi',
  'files.pending': 'Yanasubiri',
  'files.approved': 'Yaliyokubaliwa',
  'files.rejected': 'Yaliyokataliwa',
};

export default { en, fr, rw, sw };
