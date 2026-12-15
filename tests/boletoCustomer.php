<?php

namespace Test\BoletoCustomer;
use \Exception;
use StarkBank\Boleto;
use StarkBank\BoletoCustomer;
use StarkCore\Error\InputErrors;
use Test\Boleto\TestBoleto as BoletoTest;


class TestBoletoCustomer
{
    public function query()
    {
        $boleto = Boleto::create([BoletoTest::example()])[0];

        $customers = iterator_to_array(BoletoCustomer::query(["taxId" => $boleto->taxId, "limit" => 10]), false);

        if (count($customers) != 1 || $customers[0]->taxId != $boleto->taxId || empty($customers[0]->id)) {
            throw new Exception("failed");
        }
    }

    public function page()
    {
        [$first, $cursor] = BoletoCustomer::page(["limit" => 2]);
        if (empty($cursor)) {
            throw new Exception("failed");
        }
        [$second, $cursor] = BoletoCustomer::page(["limit" => 2, "cursor" => $cursor]);

        $firstIds = array_map(fn($customer) => $customer->id, $first);
        foreach ($second as $customer) {
            if (in_array($customer->id, $firstIds)) {
                throw new Exception("failed");
            }
        }
    }

    public function get()
    {
        $customer = iterator_to_array(BoletoCustomer::query(["limit" => 1]), false)[0];

        $fetched = BoletoCustomer::get($customer->id);

        if ($fetched->id != $customer->id || $fetched->name != $customer->name || $fetched->taxId != $customer->taxId) {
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
