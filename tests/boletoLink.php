<?php

namespace Test\BoletoLink;
use \Exception;
use StarkBank\BoletoCustomer;
use StarkBank\BoletoLink;
use StarkCore\Error\InputErrors;


class TestBoletoLink
{
    public function create()
    {
        $link = BoletoLink::create(self::customerId());

        if (!preg_match("/^[0-9a-f]{32}$/", $link->id) || !str_ends_with($link->url, "/boletolink/" . $link->id)) {
            throw new Exception("failed");
        }
    }

    public function createTwice()
    {
        $customerId = self::customerId();

        $first = BoletoLink::create($customerId);
        $second = BoletoLink::create($customerId);

        if ($first->id != $second->id || $first->url != $second->url) {
            throw new Exception("failed");
        }
    }

    public function createInvalidCustomer()
    {
        self::assertCode("invalidCustomer", fn() => BoletoLink::create("0"));
    }

    public function createInvalidEmail()
    {
        self::assertCode("invalidEmail", fn() => BoletoLink::create(self::customerId(), ["not-an-email"]));
    }

    private static function customerId()
    {
        return iterator_to_array(BoletoCustomer::query(["limit" => 1]), false)[0]->id;
    }

    private static function assertCode($code, $call)
    {
        try {
            $call();
        } catch (InputErrors $e) {
            if (count($e->errors) != 1 || $e->errors[0]->errorCode != $code) {
                throw new Exception("failed");
            }
            return;
        }
        throw new Exception("failed");
    }
}

echo "\n\nBoletoLink:";

$test = new TestBoletoLink();

echo "\n\t- create";
$test->create();
echo " - OK";

echo "\n\t- create twice";
$test->createTwice();
echo " - OK";

echo "\n\t- create invalid customer";
$test->createInvalidCustomer();
echo " - OK";

echo "\n\t- create invalid email";
$test->createInvalidEmail();
echo " - OK";
