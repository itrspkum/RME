<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterDataService;
use Illuminate\View\View;

class MasterHubController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(): View
    {
        $counts = $this->masterService->getSummaryCounts();

        return view('master.index', compact('counts'));
    }
}
