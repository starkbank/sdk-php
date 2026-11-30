<?php

namespace Test\CostCenter;

use \Exception;
use StarkBank\CostCenter;
use StarkBank\CostCenter\Eligible;
use StarkBank\CostCenter\Policy;
use StarkBank\CostCenter\Rule;
use StarkBank\CostCenter\User;
use StarkCore\Error\InputErrors;


class TestCostCenter
{
    private $createdIds = [];

    public function createGetAndDelete()
    {
        $center = $this->createExample();
        if (is_null($center->id) | $center->policy->allowedTaxIds != ["20.018.183/0001-80"] | $center->rules[0]->eligibles[0]->id != $_SERVER["SANDBOX_ID"]) {
            throw new Exception("failed");
        }

        $fetched = CostCenter::get($center->id, ["expand" => ["emailBoxes"]]);
        if ($fetched->id != $center->id || $fetched->name != $center->name || !($fetched->users[0] instanceof User) || is_null($fetched->emailBoxes)) {
            throw new Exception("failed");
        }

        $deleted = CostCenter::delete($center->id);
        if ($deleted->id != $center->id) {
            throw new Exception("failed");
        }

        $this->expectError("invalidCostCenter", function () use ($center) {
            CostCenter::get($center->id);
        });
    }

    public function createWithArrays()
    {
        $projectId = $_SERVER["SANDBOX_ID"];
        $center = CostCenter::create([
            "name" => self::uniqueName(),
            "selfApproval" => true,
            "users" => [["id" => $projectId, "type" => "project", "permissions" => ["view"]]],
            "rules" => [[
                "name" => "Default",
                "amountTrigger" => 1,
                "approvalsRequired" => 1,
                "eligibles" => [["id" => $projectId, "type" => "project"]],
            ]],
        ]);
        array_push($this->createdIds, $center->id);

        if (!is_null($center->policy) | $center->selfApproval !== true) {
            throw new Exception("failed");
        }
    }

    public function update()
    {
        $center = $this->createExample();
        $name = $center->name . "-updated";

        $updated = CostCenter::update($center->id, [
            "name" => $name,
            "policy" => new Policy(["paymentTypes" => ["transfer", "boleto-payment"]]),
        ]);
        if ($updated->name != $name | $updated->policy->paymentTypes != ["transfer", "boleto-payment"] | $updated->policy->allowedTaxIds != [] | count($updated->rules) != 1) {
            throw new Exception("failed");
        }

        $updated = CostCenter::update($center->id, [
            "policy" => new Policy(["paymentTypes" => [], "allowedTaxIds" => [], "allowedPixKeys" => [], "allowedAccounts" => []]),
        ]);
        if ($updated->policy->paymentTypes != []) {
            throw new Exception("failed");
        }

        $example = self::example();
        $updated = CostCenter::update($center->id, ["users" => $example->users, "rules" => $example->rules]);
        if ($updated->users[0]->id != $_SERVER["SANDBOX_ID"]) {
            throw new Exception("failed");
        }
    }

    public function emptyUpdate()
    {
        $center = $this->createExample();
        $this->expectError("invalidJson", function () use ($center) {
            CostCenter::update($center->id, []);
        });
    }

    public function invalidName()
    {
        $example = self::example();
        $this->expectError("invalidName", function () use ($example) {
            $created = CostCenter::create([
                "name" => "Invalid Name",
                "users" => $example->users,
                "rules" => $example->rules,
                "selfApproval" => $example->selfApproval,
            ]);
            array_push($this->createdIds, $created->id);
        });
    }

    public function duplicateName()
    {
        $center = $this->createExample();
        $example = self::example();
        $this->expectError("invalidCostCenter", function () use ($center, $example) {
            $created = CostCenter::create([
                "name" => $center->name,
                "users" => $example->users,
                "rules" => $example->rules,
                "selfApproval" => $example->selfApproval,
            ]);
            array_push($this->createdIds, $created->id);
        });
    }

    public function queryByIds()
    {
        $center = $this->createExample();
        $centers = iterator_to_array(CostCenter::query(["ids" => [$center->id]]));
        if (count($centers) != 1 | $centers[0]->id != $center->id) {
            throw new Exception("failed");
        }
    }

    public function queryLimit()
    {
        $this->createExample();
        $centers = iterator_to_array(CostCenter::query(["limit" => 5]));
        if (count($centers) == 0 | count($centers) > 5) {
            throw new Exception("failed");
        }
    }

    public function querySearch()
    {
        $center = $this->createExample();
        $ids = [];
        foreach (CostCenter::query(["search" => $center->name]) as $found) {
            array_push($ids, $found->id);
        }
        if (!in_array($center->id, $ids)) {
            throw new Exception("failed");
        }
    }

    public function getPage()
    {
        for ($i = 0; $i < 3; $i++) {
            $this->createExample();
        }

        $ids = [];
        list($page, $cursor) = CostCenter::page(["limit" => 2]);
        if (count($page) != 2 | is_null($cursor)) {
            throw new Exception("failed");
        }
        foreach ($page as $center) {
            array_push($ids, $center->id);
        }

        list($page, $cursor) = CostCenter::page(["limit" => 2, "cursor" => $cursor]);
        foreach ($page as $center) {
            if (in_array($center->id, $ids)) {
                throw new Exception("failed");
            }
            array_push($ids, $center->id);
        }
        if (count($ids) < 3) {
            throw new Exception("failed");
        }
    }

    public function cleanup()
    {
        foreach ($this->createdIds as $id) {
            // Sandbox deletes can time out; a leftover center must not hide the test result.
            try {
                CostCenter::delete($id);
            } catch (Exception $e) {
                continue;
            }
        }
        $this->createdIds = [];
    }

    private function createExample()
    {
        $example = self::example();
        $center = CostCenter::create([
            "name" => $example->name,
            "users" => $example->users,
            "rules" => $example->rules,
            "selfApproval" => $example->selfApproval,
            "policy" => $example->policy,
        ]);
        array_push($this->createdIds, $center->id);
        return $center;
    }

    private function expectError($code, $call)
    {
        try {
            $call();
        } catch (InputErrors $e) {
            $codes = [];
            foreach ($e->errors as $error) {
                if ($error->errorCode == $code) {
                    return;
                }
                array_push($codes, $error->errorCode);
            }
            throw new Exception("expected " . $code . ", got " . implode(", ", $codes));
        }
        throw new Exception("expected " . $code . ", got no error");
    }

    private static function uniqueName()
    {
        return "#sdk-test-" . bin2hex(random_bytes(6));
    }

    private static function example()
    {
        $projectId = $_SERVER["SANDBOX_ID"];

        return new CostCenter([
            "name" => self::uniqueName(),
            "selfApproval" => false,
            "users" => [
                new User(["id" => $projectId, "type" => "project", "permissions" => ["view", "request"]]),
            ],
            "rules" => [
                new Rule([
                    "name" => "Default",
                    "amountTrigger" => 1,
                    "approvalsRequired" => 1,
                    "eligibles" => [new Eligible(["id" => $projectId, "type" => "project"])],
                ]),
            ],
            "policy" => new Policy([
                "paymentTypes" => ["transfer", "brcode-payment"],
                "allowedTaxIds" => ["20018183000180"],
            ]),
        ]);
    }
}

echo "\n\nCostCenter:";

$test = new TestCostCenter();

try {
    echo "\n\t- create, get and delete";
    $test->createGetAndDelete();
    echo " - OK";

    echo "\n\t- create with arrays";
    $test->createWithArrays();
    echo " - OK";

    echo "\n\t- update";
    $test->update();
    echo " - OK";

    echo "\n\t- empty update";
    $test->emptyUpdate();
    echo " - OK";

    echo "\n\t- invalid name";
    $test->invalidName();
    echo " - OK";

    echo "\n\t- duplicate name";
    $test->duplicateName();
    echo " - OK";

    echo "\n\t- query by ids";
    $test->queryByIds();
    echo " - OK";

    echo "\n\t- query limit";
    $test->queryLimit();
    echo " - OK";

    echo "\n\t- query search";
    $test->querySearch();
    echo " - OK";

    echo "\n\t- get page";
    $test->getPage();
    echo " - OK";
} finally {
    $test->cleanup();
}
