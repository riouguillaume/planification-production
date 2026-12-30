<?php

namespace App\Services\Planning;

use App\Enums\PlanningView;
use App\Support\HalfDay;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Mise en page PDF du planning des ressources humaines (spécification 002,
 * section 20 ; ADR 0017) : A4 portrait pour un jour, paysage pour une
 * semaine. Gabarit : resources/views/pdf/people-schedule.blade.php.
 *
 * @phpstan-import-type Row from PeopleScheduleQuery
 */
class PeopleSchedulePdf
{
    /**
     * @param  list<Row>  $rows
     */
    public function render(PlanningView $view, int $start, int $end, array $rows, bool $onlyCompleted): string
    {
        $pdf = new Dompdf($this->options());
        $pdf->setPaper('A4', $view === PlanningView::Week ? 'landscape' : 'portrait');
        $pdf->loadHtml(view('pdf.people-schedule', [
            'week' => $view === PlanningView::Week,
            'start' => $start,
            'end' => $end,
            'period' => $this->periodLabel($view, $start, $end),
            'rows' => $rows,
            'onlyCompleted' => $onlyCompleted,
            'generatedAt' => now(config('app.display_timezone')),
            'assets' => str_replace('\\', '/', resource_path('pdf')),
        ])->render(), 'UTF-8');
        $pdf->render();

        // Le nombre total de pages n'est connu qu'une fois le document composé.
        $canvas = $pdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 74,
            $canvas->get_height() - 24,
            'Page {PAGE_NUM} / {PAGE_COUNT}',
            $pdf->getFontMetrics()->getFont('Helvetica'),
            7.5,
            [0.2, 0.2, 0.2],
        );

        return (string) $pdf->output();
    }

    public function filename(PlanningView $view, int $start): string
    {
        $prefix = $view === PlanningView::Week ? 'semaine-du-' : '';

        return 'planning-ressources-humaines-'.$prefix.HalfDay::toDate($start)->format('Y-m-d').'.pdf';
    }

    private function periodLabel(PlanningView $view, int $start, int $end): string
    {
        $first = HalfDay::toDate($start)->locale('fr');

        if ($view === PlanningView::Day) {
            return ucfirst($first->isoFormat('dddd Do MMMM YYYY'));
        }

        return sprintf(
            'Semaine %d : du %s au %s',
            $first->isoWeek(),
            $first->isoFormat('dddd Do MMMM YYYY'),
            HalfDay::toDate($end - 1)->locale('fr')->isoFormat('dddd Do MMMM YYYY'),
        );
    }

    /**
     * Ni accès réseau, ni PHP, ni JavaScript dans le document ; lecture de
     * fichiers limitée au logo et à la police du dossier resources/pdf.
     */
    private function options(): Options
    {
        // dompdf y écrit les mesures de la police embarquée.
        $fontCache = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($fontCache);

        return new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'chroot' => [resource_path('pdf')],
            'fontDir' => $fontCache,
            'fontCache' => $fontCache,
            'tempDir' => $fontCache,
            'defaultFont' => 'Helvetica',
        ]);
    }
}
