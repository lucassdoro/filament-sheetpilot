<?php

namespace LucasDoro\SheetPilot\Concerns;

use Closure;
use Filament\Actions\Action;
use LucasDoro\SheetPilot\SampleExcelExport;
use Maatwebsite\Excel\Facades\Excel;

trait HasSampleExcelFile
{
    protected string $sampleFileName = 'sample.xlsx';

    protected $defaultExportClass = SampleExcelExport::class;

    protected string|array|null $sampleData = null;

    protected ?string $sampleButtonLabel = null;

    protected ?Closure $actionCustomisationClosure = null;

    public function sampleExcel(
        array $sampleData,
        ?string $fileName = null,
        ?string $exportClass = null,
        ?string $sampleButtonLabel = null,
        ?Closure $customiseActionUsing = null,
    ): static {
        $this->setSampleData($sampleData);
        $this->setSampleFileName($fileName ?: $this->sampleFileName);
        $this->setDefaultExportClass($exportClass ?: $this->defaultExportClass);
        $this->setSampleButtonLabel($sampleButtonLabel ?: $this->sampleButtonLabel);
        $this->setActionCustomisationClosure($customiseActionUsing);

        return $this;
    }

    public function sampleFileExcel(
        string $url,
        ?string $sampleButtonLabel = null,
        ?Closure $customiseActionUsing = null,
    ): static {
        $this->setSampleData($url);
        $this->setSampleButtonLabel($sampleButtonLabel ?: $this->sampleButtonLabel);
        $this->setActionCustomisationClosure($customiseActionUsing);

        return $this;
    }

    public function downloadSampleExcelFile()
    {
        return Excel::download(
            new $this->defaultExportClass($this->sampleData),
            $this->sampleFileName,
        );
    }

    public function setSampleFileName(string $name)
    {
        $this->sampleFileName = $name;
    }

    public function setDefaultExportClass(string $class)
    {
        $this->defaultExportClass = $class;
    }

    public function setSampleData(string|array $data)
    {
        $isListOfRows = isset($data[0]) && is_array($data[0]);

        $this->sampleData = is_string($data) || $isListOfRows ? $data : [$data];
    }

    public function setSampleButtonLabel(?string $label)
    {
        $this->sampleButtonLabel = $label;
    }

    public function setActionCustomisationClosure(?Closure $customiseActionUsing)
    {
        $this->actionCustomisationClosure = $customiseActionUsing;
    }

    protected function getSampleExcelButton(): Action
    {
        $action = Action::make('downloadSampleExcelFile')
            ->label($this->sampleButtonLabel ?: __('sheetpilot::sheetpilot.download_sample_excel_file'));

        $action = is_string($this->sampleData)
            ? $action->url($this->sampleData)
            : $action->action(fn () => $this->downloadSampleExcelFile());

        if ($this->actionCustomisationClosure) {
            return call_user_func($this->actionCustomisationClosure, $action);
        }

        return $action;
    }
}
