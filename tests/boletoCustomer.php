<?php

namespace Test\BoletoCustomer;
use \Exception;
use StarkBank\BoletoCustomer;
use StarkCore\Error\InputErrors;


class TestBoletoCustomer
{
    public function query()
    {
        $first = iterator_to_array(BoletoCustomer::query(["limit" => 3]), false)[0];

        $customers = iterator_to_array(BoletoCustomer::query(["taxId" => $first->taxId, "limit" => 10]), false);

        $ids = [];
        foreach ($customers as $customer) {
            if ($customer->taxId != $first->taxId) {
                throw new Exception("failed");
            }
            $ids[] = $customer->id;
        }
        if (!in_array($first->id, $ids)) {
            throw new Exception("failed");
        }
    }

    public function page()
    {
        $first = iterator_to_array(BoletoCustomer::query(["limit" => 3]), false)[0];

        [$customers, $cursor] = BoletoCustomer::page(["taxId" => $first->taxId, "limit" => 10]);

        $ids = [];
        foreach ($customers as $customer) {
            if ($customer->taxId != $first->taxId) {
                throw new Exception("failed");
            }
            $ids[] = $customer->id;
        }
        if (!in_array($first->id, $ids)) {
            throw new Exception("failed");
        }

        [$firstPage, $cursor] = BoletoCustomer::page(["limit" => 2]);
        if (empty($cursor)) {
            return;
        }
        [$secondPage, $cursor] = BoletoCustomer::page(["limit" => 2, "cursor" => $cursor]);

        $firstIds = array_map(fn($customer) => $customer->id, $firstPage);
        foreach ($secondPage as $customer) {
            if (in_array($customer->id, $firstIds)) {
                throw new Exception("failed");
            }
        }
    }

    public function get()
    {
        $customer = iterator_to_array(BoletoCustomer::query(["limit" => 1]), false)[0];

        $fetched = BoletoCustomer::get($customer->id);

        if ($fetched->id != $customer->id || $fetched->name != $customer->name || $fetched->taxId != $customer->taxId || $fetched->chargeCount === null) {
            throw new Exception("failed");
        }
    }

    public function getInvalid()
    {
        try {
            BoletoCustomer::get("0");
        } catch (InputErrors $e) {
            if (count($e->errors) != 1 || $e->errors[0]->errorCode != "invalidCustomer") {
                throw new Exception("failed");
            }
            return;
        }
        throw new Exception("failed");
    }
}

echo "\n\nBoletoCustomer:";

$test = new TestBoletoCustomer();

echo "\n\t- query";
$test->query();
echo " - OK";

echo "\n\t- page";
$test->page();
echo " - OK";

echo "\n\t- get";
$test->get();
echo " - OK";

echo "\n\t- get invalid";
$test->getInvalid();
echo " - OK";
