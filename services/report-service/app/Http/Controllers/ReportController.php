<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Repositories\ReportRepository;
use App\Services\ReportService;
use Illuminate\Http\Request;

final class ReportController extends Controller
{
    public function __construct(
        private ReportRequest $input,
        private ReportService $service,
        private ReportRepository $reports
    ) {}

    public function storeOrder(Request $request)
    {
        [$report, $created] = $this->service->record($this->input->sale($request), false);
        return response()->json($report, $created ? 201 : 200);
    }

    public function storeProducts(Request $request)
    {
        [$report, $created] = $this->service->record($this->input->sale($request), true);
        return response()->json($report->items, $created ? 201 : 200);
    }

    public function orders(Request $request)
    {
        return response()->json($this->reports->orders($this->input->range($request)));
    }

    public function products(Request $request)
    {
        return response()->json($this->reports->products($this->input->range($request)));
    }

    public function order(Request $request, $id)
    {
        return response()->json($this->reports->order($id, $this->input->range($request)));
    }

    public function product(Request $request, $id)
    {
        return response()->json($this->reports->product($id, $this->input->range($request)));
    }
}
