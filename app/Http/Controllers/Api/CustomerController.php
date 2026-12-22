<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    /** Used by the billing screen to fill in the name of a known customer. */
    public function show(Request $request): JsonResponse
    {
        $customer = $this->findByEmail($request);

        return response()->json(['data' => $customer->only('name', 'email')]);
    }

    public function orders(Request $request): AnonymousResourceCollection
    {
        $orders = $this->findByEmail($request)
            ->orders()
            ->with('customer', 'items')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    private function findByEmail(Request $request): Customer
    {
        $request->validate(['email' => ['required', 'email']]);

        $customer = Customer::where('email', mb_strtolower(trim($request->query('email'))))->first();

        abort_if($customer === null, 404, 'No customer found with this email.');

        return $customer;
    }
}
