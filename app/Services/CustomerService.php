<?php

namespace App\Services;

use App\Models\Customer;

class CustomerService
{

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function restore(Customer $customer): void
    {
        $customer->restore();
    }
}
