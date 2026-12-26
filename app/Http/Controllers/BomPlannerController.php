<?php

namespace App\Http\Controllers;

use App\Services\BomCalculatorService;

class BomPlannerController extends Controller
{
    public function index(BomCalculatorService $bomCalculator)
    {
        $shoppingList = $bomCalculator->calculateActiveDemandDeficits();

        return view('bom-planner.index', compact('shoppingList'));
    }
}
