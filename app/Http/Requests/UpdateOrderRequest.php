<?php

namespace App\Http\Requests;

class UpdateOrderRequest extends StoreOrderRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
