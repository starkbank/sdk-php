<?php

namespace Test\PublicKey;
use \Exception;
use StarkBank\PublicKey;
use StarkCore\Error\InputErrors;


class TestPublicKey
{
    public function queryAll()
    {
        $publicKeys = iterator_to_array(PublicKey::query(), false);
        if (count($publicKeys) < 1) {
            throw new Exception("failed");
        }
        $previous = null;
        foreach ($publicKeys as $publicKey) {
            if (strpos($publicKey->content, "BEGIN PUBLIC KEY") === false) {
                throw new Exception("failed");
            }
            if (!($publicKey->created instanceof \DateTime)) {
                throw new Exception("failed");
            }
            if (!is_null($previous) && $publicKey->created > $previous) {
                throw new Exception("failed");
            }
            $previous = $publicKey->created;
        }
    }

    public function queryWithLimit()
    {
        $all = iterator_to_array(PublicKey::query(), false);
        $limited = iterator_to_array(PublicKey::query(["limit" => 1]), false);
        if (count($limited) != 1) {
            throw new Exception("failed");
        }
        if ($limited[0]->content != $all[0]->content) {
            throw new Exception("failed");
        }
    }

    public function queryInvalidLimit()
    {
        try {
            iterator_to_array(PublicKey::query(["limit" => 150]));
        } catch (InputErrors $e) {
            if (count($e->errors) != 1 || $e->errors[0]->errorCode != "invalidLimit") {
                throw new Exception("failed");
            }
            return;
        }
        throw new Exception("failed");
    }

    public function page()
    {
        $cursor = null;
        $contents = [];
        for ($i = 0; $i < 2; $i++) {
            [$publicKeys, $cursor] = PublicKey::page(["limit" => 1, "cursor" => $cursor]);
            if (count($publicKeys) > 1) {
                throw new Exception("failed");
            }
            foreach ($publicKeys as $publicKey) {
                if (in_array($publicKey->content, $contents)) {
                    throw new Exception("failed");
                }
                $contents[] = $publicKey->content;
            }
            if (empty($cursor)) {
                break;
            }
        }
        if (count($contents) < 1) {
            throw new Exception("failed");
        }
    }
}

echo "\n\nPublicKey:";

$test = new TestPublicKey();

echo "\n\t- query all";
$test->queryAll();
echo " - OK";

echo "\n\t- query with limit";
$test->queryWithLimit();
echo " - OK";

echo "\n\t- query invalid limit";
$test->queryInvalidLimit();
echo " - OK";

echo "\n\t- page";
$test->page();
echo " - OK";
