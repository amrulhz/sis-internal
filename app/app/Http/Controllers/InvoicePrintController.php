<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\PaymentConfirmation;
use Illuminate\View\View;

class InvoicePrintController extends Controller
{
    public function printInvoice(Invoice $invoice): View
    {
        $invoice->load([
            'activity:id,name,exam_at',
            'fieldOfTest:id,code,name',
            'certificationScheme:id,code,name',
            'tukLocation:id,name',
            'city:id,name',
            'institution:id,name,street,zip',
            'pic:id,name,email,street_invoice',
            'customer:id,name,nia,email',
            'items.certificationScheme:id,code,name',
            'participants',
        ]);

        return view('invoices.print', ['invoice' => $invoice]);
    }

    public function printConfirmation(PaymentConfirmation $confirmation): View
    {
        $confirmation->load([
            'invoice.institution:id,name',
            'invoice.customer:id,name,nia',
            'pic:id,name,email',
            'partner:id,name,nia',
        ]);

        return view('invoices.payment-confirmation-print', ['confirmation' => $confirmation]);
    }
}
