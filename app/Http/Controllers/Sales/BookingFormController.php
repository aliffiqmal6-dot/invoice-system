<?php

namespace App\Http\Controllers\Sales;

use App\Domain\Sales\BookingFormParser;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reads a pasted booking form and returns draft values. Nothing is saved here:
 * the values fill the editor, and the person reviews them before saving the draft.
 */
class BookingFormController extends Controller
{
    public function parse(Request $request, BookingFormParser $parser): JsonResponse
    {
        $user = $request->user();
        abort_unless(
            $user->can(Permission::QuotationsDraft->value) || $user->can(Permission::InvoicesDraft->value),
            403,
        );

        $data = $request->validate(['text' => ['required', 'string', 'max:5000']]);

        return response()->json($parser->parse($data['text'], $user->company_id));
    }
}
