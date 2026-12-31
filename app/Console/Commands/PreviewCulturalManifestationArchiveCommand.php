<?php

namespace App\Console\Commands;

use App\Services\CulturalManifestationDomain\ManifestationArchivePreview;
use Illuminate\Console\Command;

/**
 * CR-021 — READ-ONLY pregled prve naredne periodične obrade.
 */
class PreviewCulturalManifestationArchiveCommand extends Command
{
    protected $signature = 'cultural-calendar:preview-manifestation-archive';

    protected $description = 'Prikazuje šta bi naredna periodična obrada uradila sa manifestacijama, bez izmjene podataka.';

    public function handle(ManifestationArchivePreview $preview): int
    {
        $result = $preview->preview();

        $this->info('READ-ONLY pregled. Statusi, podaci i obavještenja se ne mijenjaju.');
        $this->line('Trenutak provjere: '.$result['now']);
        $this->line('Održavanja koja bi bila završena: '.$result['occurrences_to_finish']);
        $this->line('Događaji koji bi bili arhivirani: '.count($result['events_to_archive']));
        foreach ($result['events_to_archive'] as $event) {
            $this->line(sprintf('  događaj #%d [%s] %s', $event['id'], $event['status'], $event['title']));
        }
        $this->line('Manifestacije koje bi bile arhivirane: '.count($result['manifestations_to_archive']));
        foreach ($result['manifestations_to_archive'] as $manifestation) {
            $this->line(sprintf(
                '  manifestacija #%d [%s] %s (%s)',
                $manifestation['id'],
                $manifestation['status'],
                $manifestation['title'],
                $manifestation['reason']
            ));
        }
        $this->line('Manifestacije koje čekaju: '.count($result['manifestations_held']));
        foreach ($result['manifestations_held'] as $manifestation) {
            $this->line(sprintf(
                '  manifestacija #%d %s (%s)',
                $manifestation['id'],
                $manifestation['title'],
                $manifestation['hold']
            ));
        }

        return self::SUCCESS;
    }
}
