<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Services\ContractStatement;
use Illuminate\View\View;

/**
 * O comprovante que o cliente leva, para imprimir ou salvar em PDF.
 */
class ContractStatementController extends Controller
{
    public function __invoke(Contract $contract): View
    {
        return view('contracts.statement', [
            'contract' => $contract->load(['client', 'trip.vehicle', 'package', 'seller', 'payments', 'refund']),
            'statement' => new ContractStatement($contract),
        ]);
    }
}
