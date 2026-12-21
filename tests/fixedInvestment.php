<?php

namespace Test\FixedInvestment;
use \Exception;
use \DateTime;
use StarkBank\FixedInvestment;
use StarkCore\Error\InputErrors;
use Test\Utils\FixedInvestmentFixture;

require_once(__DIR__ . "/utils/fixedInvestment.php");


class TestFixedInvestment
{
    public function create()
    {
        $investments = FixedInvestment::create(FixedInvestmentFixture::generateExampleFixedInvestments(1, 100000));

        try {
            if (count($investments) != 1) {
                throw new Exception("failed");
            }
            foreach ($investments as $investment) {
                if (is_null($investment->id) or !($investment instanceof FixedInvestment)) {
                    throw new Exception("failed");
                }
                if ($investment->nominalAmount != 100000 or !in_array($investment->status, ["processing", "active"])) {
                    throw new Exception("failed");
                }
                if (!($investment->due instanceof DateTime) or !($investment->created instanceof DateTime)) {
                    throw new Exception("failed");
                }
                if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $investment->startDate)) {
                    throw new Exception("failed");
                }
            }
        } finally {
            foreach ($investments as $investment) {
                FixedInvestmentFixture::withdrawAll($investment->id);
            }
        }
    }

    public function createBelowMinimum()
    {
        $this->assertInputErrors(function () {
            FixedInvestment::create(FixedInvestmentFixture::generateExampleFixedInvestments(1, 99999));
        });
    }

    public function queryAfterBefore()
    {
        $after = (new DateTime("now"))->modify("-30 days");
        $before = new DateTime("now");
        $limit = (clone $before)->modify("+3 hours");

        $investments = FixedInvestment::query(["after" => $after, "before" => $before, "limit" => 10]);

        foreach ($investments as $investment) {
            $created = $investment->created->format("Y-m-d");
            if (!($investment instanceof FixedInvestment) or $created < $after->format("Y-m-d") or $created > $limit->format("Y-m-d")) {
                throw new Exception("failed");
            }
        }
    }

    public function queryStatusList()
    {
        $status = ["active", "voided"];

        foreach (FixedInvestment::query(["status" => $status, "limit" => 10]) as $investment) {
            if (!in_array($investment->status, $status)) {
                throw new Exception("failed");
            }
        }
    }

    public function getPage()
    {
        $ids = [];
        $cursor = null;
        for ($i = 0; $i < 2; $i++) {
            list($page, $cursor) = FixedInvestment::page(["limit" => 2, "cursor" => $cursor]);
            foreach ($page as $investment) {
                if (in_array($investment->id, $ids)) {
                    throw new Exception("failed");
                }
                array_push($ids, $investment->id);
            }
            if ($cursor == null) {
                break;
            }
        }
        if (count($ids) == 0) {
            throw new Exception("failed");
        }
    }

    public function get()
    {
        $count = 0;
        foreach (FixedInvestment::query(["limit" => 1]) as $listed) {
            $investment = FixedInvestment::get($listed->id);
            if ($investment->id != $listed->id or !($investment->updated instanceof DateTime)) {
                throw new Exception("failed");
            }
            if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $investment->startDate)) {
                throw new Exception("failed");
            }
            $count++;
        }
        if ($count == 0) {
            throw new Exception("failed");
        }
    }

    public function getInvalidId()
    {
        $this->assertInputErrors(function () {
            FixedInvestment::get("123");
        });
    }

    public function patchPartial()
    {
        $investment = FixedInvestmentFixture::createActiveInvestment(200000);

        try {
            $investments = FixedInvestment::patch([["id" => $investment->id, "amount" => 100000]]);

            if (count($investments) != 1) {
                throw new Exception("failed");
            }
            foreach ($investments as $patched) {
                if (!($patched instanceof FixedInvestment) or $patched->id != $investment->id) {
                    throw new Exception("failed");
                }
                if ($patched->amount != 100000 or $patched->status != "active") {
                    throw new Exception("failed");
                }
            }
        } finally {
            FixedInvestmentFixture::withdrawAll($investment->id);
        }
    }

    public function patchFull()
    {
        $investment = FixedInvestmentFixture::createActiveInvestment(100000);

        $investments = FixedInvestment::patch([["id" => $investment->id, "amount" => 0]]);

        if ($investments[0]->id != $investment->id) {
            throw new Exception("failed");
        }
        FixedInvestmentFixture::waitForStatus($investment->id, "voided");
    }

    public function patchFullMultiple()
    {
        $created = FixedInvestment::create(FixedInvestmentFixture::generateExampleFixedInvestments(2, 100000));
        $ids = array_map(function ($investment) {
            return $investment->id;
        }, $created);
        foreach ($ids as $id) {
            FixedInvestmentFixture::waitForStatus($id, "active");
        }

        $investments = FixedInvestment::patch(array_map(function ($id) {
            return ["id" => $id, "amount" => 0];
        }, $ids));

        $patchedIds = array_map(function ($investment) {
            return $investment->id;
        }, $investments);
        sort($ids);
        sort($patchedIds);
        if ($patchedIds != $ids) {
            throw new Exception("failed");
        }
        foreach ($ids as $id) {
            FixedInvestmentFixture::waitForStatus($id, "voided");
        }
    }

    public function patchRemainingBelowMinimum()
    {
        $investment = FixedInvestmentFixture::createActiveInvestment(100000);

        try {
            $this->assertInputErrors(function () use ($investment) {
                FixedInvestment::patch([["id" => $investment->id, "amount" => 50000]]);
            });

            if (FixedInvestment::get($investment->id)->amount != $investment->amount) {
                throw new Exception("failed");
            }
        } finally {
            FixedInvestmentFixture::withdrawAll($investment->id);
        }
    }

    public function patchWithdrawnBelowMinimum()
    {
        $investment = FixedInvestmentFixture::createActiveInvestment(200000);

        try {
            $this->assertInputErrors(function () use ($investment) {
                FixedInvestment::patch([["id" => $investment->id, "amount" => $investment->amount - 50000]]);
            });

            if (FixedInvestment::get($investment->id)->amount != $investment->amount) {
                throw new Exception("failed");
            }
        } finally {
            FixedInvestmentFixture::withdrawAll($investment->id);
        }
    }

    public function patchInvalidId()
    {
        $this->assertInputErrors(function () {
            FixedInvestment::patch([["id" => "123", "amount" => 0]]);
        });
    }

    private function assertInputErrors($call)
    {
        try {
            $call();
        } catch (InputErrors $e) {
            return;
        }
        throw new Exception("failed");
    }
}

echo "\n\nFixedInvestment:";

$test = new TestFixedInvestment();

echo "\n\t- create";
$test->create();
echo " - OK";

echo "\n\t- create below minimum";
$test->createBelowMinimum();
echo " - OK";

echo "\n\t- query after and before";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->queryAfterBefore();
});
echo " - OK";

echo "\n\t- query status list";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->queryStatusList();
});
echo " - OK";

echo "\n\t- get page";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->getPage();
});
echo " - OK";

echo "\n\t- get";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->get();
});
echo " - OK";

echo "\n\t- get invalid id";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->getInvalidId();
});
echo " - OK";

echo "\n\t- patch partial";
$test->patchPartial();
echo " - OK";

echo "\n\t- patch full";
$test->patchFull();
echo " - OK";

echo "\n\t- patch full multiple";
$test->patchFullMultiple();
echo " - OK";

echo "\n\t- patch remaining below minimum";
$test->patchRemainingBelowMinimum();
echo " - OK";

echo "\n\t- patch withdrawn below minimum";
$test->patchWithdrawnBelowMinimum();
echo " - OK";

echo "\n\t- patch invalid id";
$test->patchInvalidId();
echo " - OK";
