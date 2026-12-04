<?php

namespace Lasabro\ServiceDesk\Database\Seeders;

use Illuminate\Database\Seeder;
use Lasabro\Core\Models\Language;
use Lasabro\Core\Support\Lookup;
use Lasabro\ServiceDesk\Models\BotIntent;

/** Teaches the support bot how a file is deleted. Idempotent. rw/sw text is first-pass and needs native review. */
class ServiceDeskFilesBotSeeder extends Seeder
{
    public function run(): void
    {
        $langs = Language::pluck('id', 'code');
        $intent = BotIntent::updateOrCreate(['code' => 'delete_file'], ['action_id' => Lookup::id('bot_action', 'none'), 'sort_order' => 8, 'is_active' => true]);
        if ($intent->keywords()->count() === 0) {
            foreach (['delete file', 'remove file', 'delete document', 'delete my file', 'supprimer fichier', 'supprimer document', 'supprimer un fichier', 'gusiba dosiye', 'gusiba inyandiko', 'futa faili', 'futa hati'] as $kw) {
                $intent->keywords()->create(['language_id' => $langs['en'], 'keyword' => $kw]);
            }
        }
        $resp = [
            'en' => 'Files are deleted through a formal request: open the file in Files, choose "Request deletion" and give the reason. The file owner or an administrator then approves or rejects it. Files under legal hold cannot be deleted.',
            'fr' => 'La suppression d\'un fichier passe par une demande formelle : ouvrez le fichier dans Fichiers, choisissez « Demander la suppression » et indiquez le motif. Le propriétaire du fichier ou un administrateur approuve ou rejette ensuite. Un fichier sous conservation légale ne peut pas être supprimé.',
            'rw' => 'Gusiba dosiye bikorwa binyuze mu busabe bwemewe: fungura dosiye mu « Dosiye », hitamo « Gusaba gusiba » ushyiremo impamvu. Nyirayo cyangwa umuyobozi aremeza cyangwa akanga. Dosiye iri mu kubungabungwa n\'amategeko ntishobora gusibwa.',
            'sw' => 'Faili hufutwa kupitia ombi rasmi: fungua faili katika Faili, chagua « Omba kufuta » na utoe sababu. Mmiliki wa faili au msimamizi kisha hukubali au hukataa. Faili zilizo chini ya zuio la kisheria haziwezi kufutwa.',
        ];
        foreach ($resp as $lc => $text) {
            $intent->responses()->firstOrCreate(['language_id' => $langs[$lc]], ['response' => $text]);
        }
    }
}
