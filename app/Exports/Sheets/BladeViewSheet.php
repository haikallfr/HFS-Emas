<?php

namespace App\Exports\Sheets;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

class BladeViewSheet implements FromView, ShouldAutoSize, WithTitle
{
    public function __construct(
        protected string $sheetTitle,
        protected string $viewName,
        protected array $data,
    ) {
    }

    public function view(): View
    {
        return view($this->viewName, $this->data);
    }

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }
}
